<?php

global $db;
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/db.php';
require_once __DIR__ . '/../utils/reservation_helpers.php';

$reservationId = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--reservation_id=')) {
        $reservationId = trim(substr($arg, strlen('--reservation_id=')));
        break;
    }
}

if (empty($reservationId) || !ctype_digit($reservationId)) {
    exit("Usage: php update_reservation.php --reservation_id=<id>\n");
}

$reservationId = (int)$reservationId;

$pkey = auth();

$response = hsApi('/api/reservation/data/reservation', [
    'key' => $pkey,
    'id_reservations' => $reservationId,
]);

if ($response['status'] !== 200) {
    $err = $response['error'] ?? $response['data']['message'] ?? 'Unknown error';
    exit("API error: $err\n");
}

$data = $response['data'] ?? null;
if (!$data || !is_array($data) || empty($data['id_reservations'])) {
    exit("Reservation not found or invalid response\n");
}

$reservation = $data;
$currency = $reservation['currency'] ?? 'EUR';

$resSql = "SELECT id, hs_reservation_id, payload_hash, status FROM reservations WHERE hs_reservation_id = ?";
$stmt = mysqli_prepare($db, $resSql);
mysqli_stmt_bind_param($stmt, 'i', $reservationId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$localRow = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$newHash = computePayloadHash($reservation);

$isCancelled = ($reservation['status'] ?? '') === 'cancelled' || !empty($reservation['is_deleted']);

if (!$localRow) {
    exit("Reservation $reservationId not found in local DB. Run sync_reservations first.\n");
}

$oldHash = $localRow['payload_hash'] ?? '';

if ($hashChanged = ($newHash !== $oldHash)) {
    try {
        batchInsertOrUpdateReservations($db, [$reservation], $currency);
    } catch (Exception $e) {
        echo 'Error with updating reservation' . $e->getMessage();
    }

    try {
        auditLog($db, $reservationId, 'updated', $oldHash, $newHash);
    } catch (Exception $e) {
        echo 'Error with creating log' . $e->getMessage();
    }
}

$wasCancelled = ($localRow['status'] ?? '') === 'cancelled';
if ($isCancelled && (!$wasCancelled || $hashChanged)) {
    try {
        auditLog($db, $reservationId, 'cancelled', $oldHash, $newHash);
    } catch (Exception $e) {
        echo 'Error with creating cancelled log' . $e->getMessage();
    }
}

if ($hashChanged || $isCancelled) {
    echo $hashChanged ? "Reservation $reservationId updated" : "Reservation $reservationId cancelled (logged)";
    echo PHP_EOL;
} else {
    echo "Reservation $reservationId unchanged (hash match)" . PHP_EOL;
}
