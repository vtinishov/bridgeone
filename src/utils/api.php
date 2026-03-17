<?php

function createApiClient($baseUrl, $token, $idProperty) {
    return function ($endpoint, $params = [], $headers = []) use ($baseUrl, $token, $idProperty) {
        $url = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

        $params = array_merge(['token' => $token, 'id_properties' => $idProperty], $params);
        $payload = json_encode($params);

        $ch = curl_init($url);

        $defaultHeaders = [
            "Accept: application/json",
            "Content-Type: application/json",
            "Content-Length: " . strlen($payload)
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true); // Всегда POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($defaultHeaders, $headers));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return ['status' => 500, 'error' => "Curl error: $error", 'data' => null];
        }

        curl_close($ch);

        $decodedData = null;

        if ($response) {
            $cleanResponse = trim(strip_tags($response));

            $decodedData = json_decode($cleanResponse, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                preg_match('/\{.*\}/s', $response, $matches);
                if (isset($matches[0])) {
                    $decodedData = json_decode($matches[0], true);
                }
            }

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'status' => $httpCode,
                    'error' => 'Failed to parse JSON even after cleaning HTML',
                    'raw_html' => $response,
                    'data' => null
                ];
            }
        }

        return [
            'status' => $httpCode,
            'data' => $decodedData,
            'raw' => $response
        ];
    };
}