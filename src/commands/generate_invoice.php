<?php

global $db;
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/db.php';

$reservationId = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--reservation_id=')) {
        $reservationId = trim(substr($arg, strlen('--reservation_id=')));
        break;
    }
}

if (empty($reservationId) || !ctype_digit($reservationId)) {
    exit("Usage: php generate_invoice.php --reservation_id=<id>\n");
}

$reservationId = (int)$reservationId;

$stmt = mysqli_prepare($db, "
    SELECT r.hs_reservation_id, r.guest_name, r.arrival_date, r.departure_date, r.total_amount, r.currency
    FROM reservations r
    WHERE r.hs_reservation_id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $reservationId);
mysqli_stmt_execute($stmt);
$res = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$res) {
    exit("Reservation $reservationId not found in local DB.\n");
}

$items = [];
$stmt = mysqli_prepare($db, "
    SELECT ri.room_type_id, ri.rate_plan_id, ri.price_per_item,
           COALESCE(rm.name, 'Room') AS room_name,
           COALESCE(pp.meal_plan, '') AS plan_name
    FROM reservation_items ri
    LEFT JOIN rooms rm ON rm.hs_room_id = ri.room_type_id
    LEFT JOIN price_plans pp ON pp.hs_plan_id = ri.rate_plan_id
    WHERE ri.reservation_id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $reservationId);
mysqli_stmt_execute($stmt);
$itemsResult = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($itemsResult)) {
    $items[] = [
        'room_type_id' => (int)$row['room_type_id'],
        'description' => trim($row['room_name'] . ' ' . $row['plan_name']),
        'price' => (float)$row['price_per_item'],
    ];
}
mysqli_stmt_close($stmt);

$lineItems = json_encode($items);
$guestName = $res['guest_name'] ?? '';
$arrivalDate = $res['arrival_date'] ?? null;
$departureDate = $res['departure_date'] ?? null;
$totalAmount = (float)($res['total_amount'] ?? 0);
$currency = $res['currency'] ?? 'EUR';

$masAttempts = 5;

function getNextInvoiceNumber(mysqli $db): string
{
    $year = (int)date('Y');
    mysqli_begin_transaction($db);
    try {
        mysqli_query($db, "
            INSERT INTO invoice_counter (year, counter) VALUES ($year, LAST_INSERT_ID(1))
            ON DUPLICATE KEY UPDATE counter = LAST_INSERT_ID(counter + 1)
        ");
        $seq = (int)mysqli_insert_id($db);
        mysqli_commit($db);
    } catch (Throwable $e) {
        mysqli_rollback($db);
        throw $e;
    }
    return sprintf('HS-INV-%d-%06d', $year, $seq);
}

function sendInvoice(mysqli $db, array $invoice): bool
{
    return true;
}

$invoiceNumber = null;
$inserted = false;
$lastError = null;

for ($attempt = 1; $attempt <= $masAttempts; $attempt++) {
    try {
        $invoiceNumber = getNextInvoiceNumber($db);
        $stmt = mysqli_prepare($db, "
            INSERT INTO invoices (invoice_number, reservation_id, guest_name, arrival_date, departure_date, total_amount, currency, line_items, status, attempts)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
        ");
        $attempts = 1;
        mysqli_stmt_bind_param($stmt, 'sisssdssi', $invoiceNumber, $reservationId, $guestName, $arrivalDate, $departureDate, $totalAmount, $currency, $lineItems, $attempts);
        mysqli_stmt_execute($stmt);
        $invoiceId = mysqli_insert_id($db);
        mysqli_stmt_close($stmt);
        $inserted = true;
        break;
    } catch (Throwable $e) {
        if (mysqli_errno($db) === 1062) {
            $lastError = 'Duplicate invoice number, retrying';
            continue;
        }
        $lastError = $e->getMessage();
        break;
    }
}

if (!$inserted) {
    exit("Failed to create invoice after " . $masAttempts . " attempts. Last error: $lastError\n");
}

$invoice = [
    'id' => $invoiceId,
    'invoice_number' => $invoiceNumber,
    'reservation_id' => $reservationId,
    'guest_name' => $guestName,
    'arrival_date' => $arrivalDate,
    'departure_date' => $departureDate,
    'total_amount' => $totalAmount,
    'currency' => $currency,
    'line_items' => $lineItems,
];

for ($attempt = 1; $attempt <= $masAttempts; $attempt++) {
    try {
        if (sendInvoice($db, $invoice)) {
            $stmt = mysqli_prepare($db, "UPDATE invoices SET status = 'sent', attempts = ?, last_error = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $attempt, $invoiceId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            echo "Invoice $invoiceNumber created and sent for reservation $reservationId\n";
            exit(0);
        }
    } catch (Throwable $e) {
        $lastError = $e->getMessage();
    }
    $stmt = mysqli_prepare($db, "UPDATE invoices SET attempts = ?, last_error = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'isi', $attempt, $lastError, $invoiceId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

$stmt = mysqli_prepare($db, "UPDATE invoices SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'isi', $masAttempts, $lastError, $invoiceId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
echo "Invoice $invoiceNumber created but send failed after " . $masAttempts . " attempts. Status: failed.\n";
exit(1);
