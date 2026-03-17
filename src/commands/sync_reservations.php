<?php

global $db;
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/db.php';
require_once __DIR__ . '/../utils/reservation_helpers.php';

$dfrom = null;
$dto = null;

foreach ($argv as $arg) {
    if (str_starts_with($arg, '--from=')) {
        $dfrom = trim(substr($arg, strlen('--from=')));
    } elseif (str_starts_with($arg, '--to=')) {
        $dto = trim(substr($arg, strlen('--to=')));
    }
}

$pkey = auth();

$response = hsApi('/api/reservation/data/reservations', [
    'key' => $pkey,
    'channels' => [],
    'countries' => [],
    'order_by' => 'date_received',
    'rooms' => [],
    'view_type' => 'reservations',
    'show_rooms' => 1,
    'dfrom' => $dfrom,
    'dto' => $dto,
]);

if ($response['status'] === 200 && !empty($response['data'])) {
    $reservations = array_filter($response['data'], function ($reservation) {
        return gettype($reservation) === 'array';
    });

    try {
        batchInsertOrUpdateReservations($db, $reservations, $response['data']['currency']);
        echo 'Reservation synced' . PHP_EOL;
    } catch (Exception $e) {
        echo 'Error with syncing reservations: ' . $e->getMessage() . PHP_EOL;
    }

}