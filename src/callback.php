<?php
require_once 'config.php';
session_start();

function display_error($message, $status_code = 400) {
    http_response_code($status_code);
    
    // 特殊文字をエスケープ、XSS対策
    $safe_message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    
    echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ログインエラー</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=LINE+Seed+JP:wght@400;700&display=swap" rel="stylesheet">
  <style>body{font-family:'LINE Seed JP',sans-serif}</style>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
  <div class="text-center p-8 max-w-sm w-full bg-gray-800 rounded-2xl shadow-2xl border border-gray-700">
    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-900/50 text-red-500 mb-4 border border-red-500/30">
      <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
      </svg>
    </div>
    <h1 class="text-2xl font-bold mb-2 text-red-400">ログインエラー</h1>
    <p class="text-gray-300 mb-6 text-sm leading-relaxed">$safe_message</p>
    <a href="./" class="block w-full bg-[#5865F2] hover:bg-[#4752C4] text-white font-bold py-3 px-4 rounded-xl transition-colors shadow-lg">ログインページに戻る</a>
  </div>
</body>
</html>
HTML;
    exit;
}

// キャンセル
if (isset($_GET['error'])) {
    $error = $_GET['error'];
    $error_description = isset($_GET['error_description']) ? $_GET['error_description'] : '';

    if ($error === 'access_denied') {
        display_error("Discord連携がキャンセルされました。ログインするにはアクセスを承認してください。", 200);
    } else {
        display_error("OAuth2 エラーが発生しました: {$error} ({$error_description})", 400);
    }
}

// CSRF対策・state検証
if (!isset($_GET['state']) || !isset($_SESSION['oauth2state']) || $_GET['state'] !== $_SESSION['oauth2state']) {
    unset($_SESSION['oauth2state']);
    display_error("セッションの有効期限が切れたか、不正なリクエストが検出されました。もう一度やり直してください。(state_mismatch)", 403);
}
unset($_SESSION['oauth2state']);


// 認可コード存在チェック
if (!isset($_GET['code'])) {
    display_error("アクセスコードが見つかりません。ログインページからやり直してください。", 400);
}
$code = $_GET['code'];

// 認可コードをアクセストークンと交換
$token_url = 'https://discord.com/api/oauth2/token';
$token_data = [
    'client_id' => CLIENT_ID,
    'client_secret' => CLIENT_SECRET,
    'grant_type' => 'authorization_code',
    'code' => $code,
    'redirect_uri' => REDIRECT_URI,
];

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$response = curl_exec($ch);
$curl_err = curl_errno($ch);
$curl_msg = curl_error($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// cURL自体のエラーハンドリング (タイムアウト・接続エラー等)
if ($curl_err !== 0) {
    display_error("Discordへの接続に失敗しました。時間をおいて再度お試しください。 (Network Error: $curl_msg)", 502);
}

$token_result = json_decode($response, true);

// HTTPステータスが200以外、またはトークン取得失敗
if ($http_code !== 200) {
    $error_msg = isset($token_result['error_description']) ? $token_result['error_description'] : 'Unknown Error';
    $error_code = isset($token_result['error']) ? $token_result['error'] : 'unknown_error';
    
    if ($error_code === 'invalid_grant') {
        display_error("ログイン情報の有効期限が切れています。もう一度ログインをやり直してください。(invalid_grant)", 401);
    }
    display_error("アクセストークンの取得に失敗しました。 (HTTP: $http_code - $error_msg)", $http_code);
}

if (!isset($token_result['access_token'])) {
    display_error("有効なトークンを受け取れませんでした。システム管理者に問い合わせてください。", 500);
}
$access_token = $token_result['access_token'];

// ユーザー情報を取得
$user_url = 'https://discord.com/api/users/@me';
$auth_header = "Authorization: Bearer $access_token";

$ch = curl_init($user_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [$auth_header]);

$user_response = curl_exec($ch);
$curl_err = curl_errno($ch);
$curl_msg = curl_error($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// cURL自体のエラーハンドリング
if ($curl_err !== 0) {
    display_error("ユーザー情報の取得に失敗しました。(Network Error: $curl_msg)", 502);
}

$user_data = json_decode($user_response, true);

// 認証情報エラーorリクエストエラー
if ($http_code !== 200) {
    $api_msg = isset($user_data['message']) ? $user_data['message'] : 'Failed to retrieve profile';
    $api_code = isset($user_data['code']) ? $user_data['code'] : 'none';
    
    if ($http_code === 401) {
        display_error("セッションの認証が拒否されました。再度ログインをやり直してください。(HTTP 401 - Code: $api_code)", 401);
    } elseif ($http_code === 429) {
        display_error("レートリミット。しばらく時間を置いてからアクセスしてください。(HTTP 429)", 429);
    }
    display_error("ユーザー情報の取得中にエラーが発生しました。 (HTTP: $http_code, API Code: $api_code - $api_msg)", $http_code);
}

if (!isset($user_data['id'])) {
    display_error("ユーザーデータの解析に失敗しました。", 500);
}
$user_id = $user_data['id'];

// ホワイトリスト検証
if (!isset($whitelisted_users) || !is_array($whitelisted_users)) {
    display_error("システムエラー: ホワイトリストの構成情報が見つかりません。管理者にお問い合わせください。", 500);
}

if (in_array($user_id, $whitelisted_users, true)) {
    // ログイン完了
    $_SESSION['user_id'] = $user_id;
    
    // セッション固定攻撃対策として、ログイン成功時にセッションIDを再生成する
    session_regenerate_id(true);
    
    header('Location: /');
    exit;
} else {
    // ホワイトリストにいない
    display_error("アクセスが許可されていません。指定された登録者のみログインが可能です。", 403);
}