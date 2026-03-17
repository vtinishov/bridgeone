<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';

function auth()
{
    $authResponse = hsApi(
        '/api/user/auth/login',
        [
            'token' => API_TOKEN,
            'username' => HS_USER_LOGIN,
            'password' => HS_USER_PASSWORD,
            'remember' => 0
        ]
    );

    $data = $authResponse['data'] ?? null;

    if (!$data) {
        exit('Error with auth');
    }

    return $data['pkey'];
}