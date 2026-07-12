<?php
// src/updater.php

define('GITHUB_REPO', 'YOUR_GITHUB_USER/YOUR_REPO_NAME'); // ★ここを変更してください
define('VERSION_FILE', __DIR__ . '/version.json');
define('LOCK_FILE', __DIR__ . '/update.lock');
define('CHECK_INTERVAL', 86400); // 24時間

session_start();
// 簡易的な認証チェック（index.phpと同様のCookieがあれば許可）
$is_logged_in = false;
$config_file = __DIR__ . '/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
    if (isset($_COOKIE['discord_auth_token'])) {
        $parts = explode(':', $_COOKIE['discord_auth_token'], 2);
        if (count($parts) === 2) {
            list($uid, $sig) = $parts;
            if (hash_equals(hash_hmac('sha256', $uid, SECRET_KEY), $sig) && in_array($uid, $whitelisted_users)) {
                $is_logged_in = true;
            }
        }
    }
}
if (!$is_logged_in) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'check') {
    $current_info = file_exists(VERSION_FILE) ? json_decode(file_get_contents(VERSION_FILE), true) : ['version' => '0.0.0', 'last_checked' => 0];
    
    // 前回チェックから一定時間経過していない場合はスキップ
    if (time() - $current_info['last_checked'] < CHECK_INTERVAL && !isset($_GET['force'])) {
        echo json_encode(['update_available' => false, 'reason' => 'interval']);
        exit;
    }

    $latest_release = fetchGitHubAPI('https://api.github.com/repos/' . GITHUB_REPO . '/releases/latest');
    if (!$latest_release || !isset($latest_release['tag_name'])) {
        echo json_encode(['update_available' => false, 'error' => 'API Fetch Failed']);
        exit;
    }

    $latest_version = ltrim($latest_release['tag_name'], 'v');
    $current_version = ltrim($current_info['version'], 'v');
    
    // チェック時刻を更新
    $current_info['last_checked'] = time();
    file_put_contents(VERSION_FILE, json_encode($current_info));

    if (version_compare($current_version, $latest_version, '<')) {
        echo json_encode(['update_available' => true, 'latest_version' => $latest_version]);
    } else {
        echo json_encode(['update_available' => false]);
    }
    exit;
}

if ($action === 'execute' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. update.lock作成
    file_put_contents(LOCK_FILE, time());

    try {
        // 2. 最新のリリース情報を取得
        $latest_release = fetchGitHubAPI('https://api.github.com/repos/' . GITHUB_REPO . '/releases/latest');
        $zip_url = '';
        $sha256_url = '';
        
        foreach ($latest_release['assets'] as $asset) {
            if (preg_match('/\.zip$/', $asset['name'])) $zip_url = $asset['browser_download_url'];
            if (preg_match('/SHA256\.txt$/', $asset['name'])) $sha256_url = $asset['browser_download_url'];
        }

        if (!$zip_url || !$sha256_url) throw new Exception("必要なファイル(zipまたはSHA256.txt)がリリースに見つかりません");

        $temp_dir = __DIR__ . '/temp_update';
        if (!is_dir($temp_dir)) mkdir($temp_dir);
        
        $temp_zip = $temp_dir . '/update.zip';
        $temp_sha256 = $temp_dir . '/SHA256.txt';

        // 3. ZIPとハッシュをダウンロード
        downloadFile($zip_url, $temp_zip);
        downloadFile($sha256_url, $temp_sha256);

        // 4. 整合性チェック
        $expected_hash = trim(explode(' ', file_get_contents($temp_sha256))[0]);
        $actual_hash = hash_file('sha256', $temp_zip);
        if ($expected_hash !== $actual_hash) throw new Exception("ファイルのハッシュが一致しません");

        // 5. ZIP展開
        $zip = new ZipArchive;
        if ($zip->open($temp_zip) === true) {
            $extract_path = $temp_dir . '/extracted';
            $zip->extractTo($extract_path);
            $zip->close();
        } else {
            throw new Exception("ZIPの展開に失敗しました");
        }

        // 6. config.php以外を上書きコピー
        recursiveCopy($extract_path, __DIR__);

        // 7. version.jsonの更新 (コピーされたversion.jsonのlast_checkedをリセット)
        $new_version_info = json_decode(file_get_contents($extract_path . '/version.json'), true);
        $new_version_info['last_checked'] = time();
        file_put_contents(VERSION_FILE, json_encode($new_version_info));

        // 8. temp削除
        recursiveDelete($temp_dir);

        // 9. update.lock削除
        unlink(LOCK_FILE);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        if (file_exists(LOCK_FILE)) unlink(LOCK_FILE);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// --- ヘルパー関数 ---
function fetchGitHubAPI($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: PHP-Updater-App', 'Accept: application/vnd.github.v3+json']);
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

function downloadFile($url, $destination) {
    $ch = curl_init($url);
    $fp = fopen($destination, 'w+');
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: PHP-Updater-App']);
    curl_exec($ch);
    curl_close($ch);
    fclose($fp);
}

function recursiveCopy($src, $dst) {
    $dir = opendir($src);
    @mkdir($dst);
    while (false !== ($file = readdir($dir))) {
        if (($file != '.') && ($file != '..')) {
            // config.php と updater の対象外ファイルはスキップ
            if ($file === 'config.php' || $file === 'update.lock') continue;
            if (is_dir($src . '/' . $file)) {
                recursiveCopy($src . '/' . $file, $dst . '/' . $file);
            } else {
                copy($src . '/' . $file, $dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

function recursiveDelete($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? recursiveDelete("$dir/$file") : unlink("$dir/$file");
    }
    rmdir($dir);
}