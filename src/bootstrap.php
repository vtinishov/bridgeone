<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utils/api.php';

$hotelSyncApi = createApiClient(
    API_BASE_URL,
    API_TOKEN,
    HS_PROPERTY_ID
);

function hsApi($method, $endpoint, $params = []) {
    global $hotelSyncApi;
    return $hotelSyncApi($method, $endpoint, $params);
}

$db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$db) {
    die("Connection error: " . mysqli_connect_error());
}

mysqli_set_charset($db, "utf8mb4");