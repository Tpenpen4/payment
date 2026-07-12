<?php
// tools/build.php

if (php_sapi_name() !== 'cli') die("CLIからのみ実行可能です。\n");

$version = $argv[1] ?? null;
if (!$version) die("エラー: バージョンを指定してください (例: php build.php 1.0.1)\n");

$srcDir = realpath(__DIR__ . '/../src');
$buildBaseDir = __DIR__ . '/../build';
$tempDir = $buildBaseDir . '/temp_' . time();
$zipName = "payment-v{$version}.zip";
$zipPath = $buildBaseDir . '/' . $zipName;
$sha256Path = $buildBaseDir . '/SHA256.txt';

if (!is_dir($buildBaseDir)) mkdir($buildBaseDir, 0777, true);
if (!is_dir($tempDir)) mkdir($tempDir, 0777, true);

echo "ビルドを開始します (Version: {$version})...\n";

// ファイルのコピーと圧縮処理
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($srcDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $item) {
    $subPath = $iterator->getSubPathname();
    $destPath = $tempDir . '/' . $subPath;

    if ($item->isDir()) {
        if (!is_dir($destPath)) mkdir($destPath);
    } else {
        // 除外ファイル
        if ($subPath === 'manifest.json' || $subPath === 'config.php' || $subPath === 'update.lock' || strpos($subPath, 'temp_') !== false) {
            continue;
        }

        // PHPファイルの圧縮（コメント・改行の削除）
        if (pathinfo($item, PATHINFO_EXTENSION) === 'php') {
            $minified = php_strip_whitespace($item->getPathname());
            file_put_contents($destPath, $minified);
        } else {
            copy($item->getPathname(), $destPath);
        }
    }
}

// version.jsonの更新
$versionData = ['version' => $version, 'last_checked' => 0];
file_put_contents($tempDir . '/version.json', json_encode($versionData, JSON_PRETTY_PRINT));

// ZIP作成
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $zipIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($zipIterator as $zipItem) {
        if (!$zipItem->isDir()) {
            $relativePath = substr($zipItem->getPathname(), strlen($tempDir) + 1);
            $zip->addFile($zipItem->getPathname(), $relativePath);
        }
    }
    $zip->close();
    echo "ZIPを作成しました: {$zipName}\n";
} else {
    die("エラー: ZIPファイルの作成に失敗しました\n");
}

// SHA256生成
$hash = hash_file('sha256', $zipPath);
file_put_contents($sha256Path, $hash . "  " . $zipName);
echo "SHA256ハッシュを生成しました: {$hash}\n";

// temp削除
$dirIt = new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS);
$files = new RecursiveIteratorIterator($dirIt, RecursiveIteratorIterator::CHILD_FIRST);
foreach($files as $file) {
    if ($file->isDir()){
        rmdir($file->getPathname());
    } else {
        unlink($file->getPathname());
    }
}
rmdir($tempDir);

echo "ビルドが完了しました！\n";