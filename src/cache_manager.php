<?php
require_once 'config.php';
session_start();

$cacheFile = 'current_month_cache.json';

function check_auth() {
    global $whitelisted_users; 

    if (isset($_COOKIE['discord_auth_token'])) {
        $parts = explode(':', $_COOKIE['discord_auth_token'], 2);
        if (count($parts) === 2) {
            list($user_id, $signature) = $parts;
            $expected_signature = hash_hmac('sha256', $user_id, SECRET_KEY);
            if (hash_equals($expected_signature, $signature) && in_array($user_id, $whitelisted_users)) {
                return true;
            }
        }
    }

    if (isset($_SESSION['user_id']) && in_array($_SESSION['user_id'], $whitelisted_users)) {
        return true;
    }

    return false;
}

function release_session() {
    session_write_close();
}

function update_cache_async($cacheFile) {
    $currentMonth = date('Y.m');

    if (!defined('GAS_API_URL_READ')) {
        return;
    }

    $url = GAS_API_URL_READ . '?sheet=' . urlencode($currentMonth);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        json_decode($response);
        if (json_last_error() === JSON_ERROR_NONE) {
            file_put_contents($cacheFile, $response);
        }
    }
}

$method = $_SERVER['REQUEST_METHOD'];

if (isset($_GET['update']) && $_GET['update'] === 'true') {
    update_cache_async($cacheFile);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'Cache updated']);
    exit;
}

if ($method === 'GET') {

    if (!check_auth()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }

    release_session();

    header('Content-Type: application/json');
    if (file_exists($cacheFile)) {
        readfile($cacheFile);
    } else {
        echo json_encode(['status' => 'empty']);
    }

    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        flush();
    }

    update_cache_async($cacheFile);
    exit;
}

http_response_code(405);
header('Content-Type: application/json');
echo json_encode(['error' => 'Method Not Allowed']);