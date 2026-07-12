<?php
require_once 'config.php';
session_start();

$is_logged_in = false;
if (isset($_COOKIE['discord_auth_token'])) {
    $parts = explode(':', $_COOKIE['discord_auth_token'], 2);
    if (count($parts) === 2) {
        list($user_id, $signature) = $parts;
        $expected_signature = hash_hmac('sha256', $user_id, SECRET_KEY);
        if (hash_equals($expected_signature, $signature) && in_array($user_id, $whitelisted_users)) {
            $is_logged_in = true;
        }
    }
}

if (!$is_logged_in && isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['user_id'], $whitelisted_users)) {
        $is_logged_in = true;
    }
}

if (!$is_logged_in) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$action = $_GET['action'] ?? null;
$sheet = $_GET['sheet'] ?? null;

if (!$sheet) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Bad Request: sheet parameter is required']);
    exit;
}

switch ($action) {
    case 'load':
        handle_load($sheet);
        break;
    case 'save':
        handle_save($sheet);
        break;
    default:
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Bad Request: Invalid action']);
        exit;
}

function handle_load($sheet) {
    $url = GAS_API_URL_READ . '?sheet=' . urlencode($sheet);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        http_response_code($http_code > 0 ? $http_code : 500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Failed to fetch data from Google Apps Script.']);
        return;
    }
    
    header('Content-Type: application/json');
    echo $response;
}

function handle_save($sheet) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Method Not Allowed']);
        return;
    }

    $url = GAS_API_URL_WRITE . '?sheet=' . urlencode($sheet);
    $post_data = file_get_contents('php://input');

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);


    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        http_response_code($http_code > 0 ? $http_code : 500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Failed to save data to Google Apps Script.']);
        return;
    }

    header('Content-Type: application/json');
    echo $response;
}
