<?php

define('GITHUB_REPO', 'tpenpen4/payment'); 
define('VERSION_FILE', __DIR__ . '/version.json');
define('LOCK_FILE', __DIR__ . '/update.lock');
define('CHECK_INTERVAL', 86400);

session_start();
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
    file_put_contents(LOCK_FILE, time());

    try {
        $latest_release = fetchGitHubAPI('https://api.github.com/repos/' . GITHUB_REPO . '/releases/latest');
        $zip_url = '';
        $sha256_url = '';
        
        if (!isset($latest_release['assets'])) {
            throw new Exception("リリースアセットが見つかりません。タグリリースが正しく作成されているか確認してください。");
        }

        foreach ($latest_release['assets'] as $asset) {
            if (preg_match('/\.zip$/', $asset['name'])) $zip_url = $asset['browser_download_url'];
            if (preg_match('/SHA256\.txt$/', $asset['name'])) $sha256_url = $asset['browser_download_url'];
        }

        if (!$zip_url || !$sha256_url) throw new Exception("必要なファイル(zipまたはSHA256.txt)がリリースに見つかりません");

        $temp_dir = __DIR__ . '/temp_update';
        if (!is_dir($temp_dir)) mkdir($temp_dir, 0755, true);
        
        $temp_zip = $temp_dir . '/update.zip';
        $temp_sha256 = $temp_dir . '/SHA256.txt';

        downloadFile($zip_url, $temp_zip);
        downloadFile($sha256_url, $temp_sha256);

        $expected_hash = trim(explode(' ', file_get_contents($temp_sha256))[0]);
        $actual_hash = hash_file('sha256', $temp_zip);
        if ($expected_hash !== $actual_hash) throw new Exception("ファイルのハッシュが一致しません");

        $extract_path = $temp_dir . '/extracted';
        if (!is_dir($extract_path)) mkdir($extract_path, 0755, true);

        $zip = new ZipArchive;
        if ($zip->open($temp_zip) === true) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                
                // バックスラッシュをスラッシュに統一して、パスのトラバーサル対策を施しつつ正規化
                $normalized_name = str_replace('\\', '/', $filename);
                // セキュリティ対策（親ディレクトリへの遡りを防止）
                if (strpos($normalized_name, '../') !== false || strpos($normalized_name, '..\\') !== false) {
                    continue;
                }

                $target_path = $extract_path . '/' . $normalized_name;

                // ディレクトリかどうかを判定（末尾が / の場合、またはZIPのエントリ情報がディレクトリの場合）
                if (substr($normalized_name, -1) === '/') {
                    if (!is_dir($target_path)) {
                        mkdir($target_path, 0755, true);
                    }
                } else {
                    // ファイルの場合、親ディレクトリが存在することを確認・作成
                    $dir_name = dirname($target_path);
                    if (!is_dir($dir_name)) {
                        mkdir($dir_name, 0755, true);
                    }
                    
                    // ファイルを展開
                    copy("zip://{$temp_zip}#{$filename}", $target_path);
                }
            }
            $zip->close();
        } else {
            throw new Exception("ZIPの展開に失敗しました");
        }

        // コピー元のディレクトリを決定する（GitHubが自動で作成する一段深いフォルダがあれば、その中身を対象にする）
        $copy_source = $extract_path;
        $subfiles = array_diff(scandir($extract_path), ['.', '..']);
        if (count($subfiles) === 1) {
            $single_item = reset($subfiles);
            $potential_dir = $extract_path . '/' . $single_item;
            if (is_dir($potential_dir)) {
                $copy_source = $potential_dir;
            }
        }

        // 6. config.php以外を上書きコピー
        recursiveCopy($copy_source, __DIR__);

        // 7. version.jsonの更新 (コピーされたversion.jsonのlast_checkedをリセット)
        $new_version_file = $copy_source . '/version.json';
        if (file_exists($new_version_file)) {
            $new_version_info = json_decode(file_get_contents($new_version_file), true);
            $new_version_info['last_checked'] = time();
            file_put_contents(VERSION_FILE, json_encode($new_version_info));
        }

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
    if (!is_dir($src)) return;
    $dir = opendir($src);
    if (!is_dir($dst)) {
        @mkdir($dst, 0755, true);
    }
    while (false !== ($file = readdir($dir))) {
        if (($file != '.') && ($file != '..')) {
            // config.php と updater の対象外ファイルはスキップ
            if ($file === 'config.php' || $file === 'update.lock') continue;
            
            $src_file = $src . '/' . $file;
            $dst_file = $dst . '/' . $file;
            
            if (is_dir($src_file)) {
                recursiveCopy($src_file, $dst_file);
            } else {
                copy($src_file, $dst_file);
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