<?php
global $db;

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../utils/db.php';
require_once __DIR__ . '/../utils/reservation_helpers.php';

function jsonResponse(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

function detectEventType(array $reservation, bool $existsInDb): string
{
    $status = $reservation['status'] ?? '';
    $dateCanceled = $reservation['date_canceled'] ?? null;
    $isDeleted = (int)($reservation['is_deleted'] ?? 0);

    if ($status === 'cancelled' || $dateCanceled !== null || $isDeleted === 1) {
        return 'cancelled';
    }
    return $existsInDb ? 'updated' : 'created';
}

$rawInput = file_get_contents('php://input');
if ($rawInput === false || $rawInput === '') {
    jsonResponse(400, ['ok' => false, 'error' => 'Empty body']);
    exit;
}

$payload = json_decode($rawInput, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    jsonResponse(400, ['ok' => false, 'error' => 'Invalid JSON']);
    exit;
}

$reservation = null;

$reservation = $payload;

if (!$reservation || empty($reservation['id_reservations'])) {
    jsonResponse(400, ['ok' => false, 'error' => 'Invalid payload: missing id_reservations or reservation data']);
    exit;
}

$reservationId = (int)$reservation['id_reservations'];

if (!isset($reservation['rooms']) || !is_array($reservation['rooms'])) {
    jsonResponse(400, ['ok' => false, 'error' => 'Invalid payload: missing rooms array']);
    exit;
}

$payloadHash = computePayloadHash($reservation);

$stmt = mysqli_prepare($db, "SELECT id, payload_hash, status FROM reservations WHERE hs_reservation_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $reservationId);
mysqli_stmt_execute($stmt);
$localRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$existsInDb = (bool)$localRow;
$eventType = detectEventType($reservation, $existsInDb);

$et = strtolower($eventType);
$createdTypes = ['reservation.created', 'created', 'new'];
$updatedTypes = ['reservation.updated', 'updated', 'change', 'modified'];
$cancelledTypes = ['reservation.cancelled', 'cancelled', 'cancel', 'deleted'];

$normalizedType = match (true) {
    in_array($et, $createdTypes, true) => 'created',
    in_array($et, $updatedTypes, true) => 'updated',
    in_array($et, $cancelledTypes, true) => 'cancelled',
    default => $existsInDb ? 'updated' : 'created',
};

mysqli_begin_transaction($db);
try {
    $stmt = mysqli_prepare($db, "
        INSERT INTO webhook_events (payload_hash, reservation_id, event_type, payload, processed_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $payloadJson = json_encode($reservation, JSON_UNESCAPED_UNICODE);
    mysqli_stmt_bind_param($stmt, 'siss', $payloadHash, $reservationId, $normalizedType, $payloadJson);
    $inserted = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$inserted && mysqli_errno($db) === 1062) {
        mysqli_rollback($db);
        jsonResponse(200, ['ok' => true, 'skipped' => true, 'reason' => 'duplicate']);
        exit;
    }
    if (!$inserted) {
        throw new RuntimeException('Failed to save webhook event');
    }

    $currency = $reservation['currency'] ?? 'EUR';
    batchInsertOrUpdateReservations($db, [$reservation], $currency);

    $oldHash = $localRow['payload_hash'] ?? null;
    auditLog($db, $reservationId, $normalizedType, $oldHash, $payloadHash);

    mysqli_commit($db);
} catch (Throwable $e) {
    mysqli_rollback($db);
    error_log("Webhook otasync error: " . $e->getMessage());
    jsonResponse(500, ['ok' => false, 'error' => 'Processing failed']);
    exit;
}

jsonResponse(200, [
    'ok' => true,
    'event_type' => $normalizedType,
    'reservation_id' => $reservationId,
]);
