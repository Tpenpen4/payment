<?php
if (file_exists(__DIR__ . '/update.lock')) {
    require_once __DIR__ . '/maintenance.html';
    exit;
}

$manifest_file = 'manifest.json';
if (!file_exists($manifest_file)) {
    $default_manifest = [
        "name" => "支出情報管理",
        "short_name" => "支出情報管理",
        "start_url" => "./",
        "display" => "standalone",
        "background_color" => "#ffffff",
        "theme_color" => "#0e6efd",
        "icons" => [
            [
                "src" => "icon-192.png",
                "sizes" => "192x192",
                "type" => "image/png"
            ],
            [
                "src" => "icon-512.png",
                "sizes" => "512x512",
                "type" => "image/png"
            ]
        ]
    ];
    @file_put_contents($manifest_file, json_encode($default_manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

$config_file = 'config.php';
$missing_configs = [];
$config_error_message = '';

if (!file_exists($config_file)) {
    $default_config = <<<EOT
<?php
// Discord developer portalから取得して設定
define('CLIENT_ID', ''); // [OAuth2]->[Client ID]->Copy
define('CLIENT_SECRET', ''); // [OAuth2]->[Client Secret]->[Reset Secret]->Copy

// リダイレクトURLを指定
define('REDIRECT_URI', ''); // 例：https://example.com/callback.php

// GoogleAppsScriptのWebアプリURLを設定
define('GAS_API_URL_READ', ''); // 読み取り用URL
define('GAS_API_URL_WRITE', ''); // 書き込み用URL

// ホワイトリスト-許可するDiscordユーザーID
\$whitelisted_users = [
    // '123456789012345678',
];

// カテゴリー一覧
\$expense_categories = [
    '雑費', '食費', '交通費', '生活用品', '学校', '通信費', '立替'
];

// カテゴリーアイコンの設定
\$category_icons = [
    '食' => 'restaurant',
    '交通' => 'train',
    '日用' => 'soap',
    '生活' => 'soap',
    '通信' => 'wifi',
    '学' => 'school',
    '雑' => 'receipt',
    '立替' => 'currency_exchange',
];

// SECRET_KEY (空の場合は自動生成されます)
define('SECRET_KEY', '');
EOT;
    if (@file_put_contents($config_file, $default_config) !== false) {
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    } else {
        $config_error_message = "<code>config.php</code> が存在しません。自動作成にも失敗したため、手動でファイルを作成してください。";
    }
} else {
    require_once $config_file;

    if (!defined('SECRET_KEY') || trim(SECRET_KEY) === '') {
        $secret_key = bin2hex(random_bytes(32));
        $config_content = @file_get_contents($config_file);
        if ($config_content !== false) {
            $config_content = preg_replace("/define\(\s*['\"]SECRET_KEY['\"]\s*,\s*['\"].*?['\"]\s*\);/", "define('SECRET_KEY', '$secret_key');", $config_content);
            if (strpos($config_content, "define('SECRET_KEY'") === false && strpos($config_content, 'define("SECRET_KEY"') === false) {
                $config_content .= "\ndefine('SECRET_KEY', '$secret_key');\n";
            }
            if (@file_put_contents($config_file, $config_content) !== false) {
                header("Location: " . $_SERVER['REQUEST_URI']);
                exit;
            }
        }
    }

    if (!defined('CLIENT_ID') || trim(CLIENT_ID) === '') $missing_configs[] = 'CLIENT_ID';
    if (!defined('CLIENT_SECRET') || trim(CLIENT_SECRET) === '') $missing_configs[] = 'CLIENT_SECRET';
    if (!defined('REDIRECT_URI') || trim(REDIRECT_URI) === '') $missing_configs[] = 'REDIRECT_URI';
    if (!defined('GAS_API_URL_READ') || trim(GAS_API_URL_READ) === '') $missing_configs[] = 'GAS_API_URL_READ';
    if (!defined('GAS_API_URL_WRITE') || trim(GAS_API_URL_WRITE) === '') $missing_configs[] = 'GAS_API_URL_WRITE';
    if (!isset($whitelisted_users) || empty($whitelisted_users)) $missing_configs[] = '$whitelisted_users';
    if (!isset($expense_categories) || empty($expense_categories)) $missing_configs[] = '$expense_categories';
    if (!isset($category_icons) || empty($category_icons)) $missing_configs[] = '$category_icons';
}

if ($config_error_message !== '' || !empty($missing_configs)) {
    ?>
    <!DOCTYPE html>
    <html lang="ja">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>初期設定が必要です</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=LINE+Seed+JP:wght@400;700&display=swap" rel="stylesheet">
        <style>body{font-family:'LINE Seed JP',sans-serif}</style>
    </head>
    <body class="bg-gray-900 text-white flex flex-col items-center justify-center min-h-screen p-4">
        <div class="bg-gray-800 p-8 rounded-2xl shadow-2xl border border-red-500/50 max-w-md w-full">
            <div class="flex items-center justify-center w-16 h-16 bg-red-500/10 text-red-500 rounded-full mb-4 border border-red-500/20 mx-auto">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <h1 class="text-xl font-bold mb-4 text-center">設定ファイル (config.php) の編集が必要です</h1>
            <?php if ($config_error_message !== ''): ?>
                <p class="text-sm text-red-400 mb-6"><?= $config_error_message ?></p>
            <?php else: ?>
                <p class="text-sm text-gray-300 mb-4">以下の項目の値が設定されていません：</p>
                <ul class="list-disc pl-5 mb-6 text-sm text-red-400 font-mono">
                    <?php foreach($missing_configs as $item): ?>
                        <li><?= htmlspecialchars($item) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="text-sm text-gray-400 mb-6"><code>config.php</code> をテキストエディタで開き、必要な情報を入力して保存してください。</p>
            <?php endif; ?>
            <button onclick="location.reload()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl transition-colors shadow-lg shadow-blue-500/20">設定を確認して再読み込み</button>
        </div>
    </body>
    </html>
    <?php
    exit;
}

session_start();
$is_logged_in = false;
if (isset($_COOKIE['discord_auth_token'])) {
    $parts = explode(':', $_COOKIE['discord_auth_token'], 2);
    if (count($parts) === 2) {
        list($uid, $sig) = $parts;
        if (hash_equals(hash_hmac('sha256', $uid, SECRET_KEY), $sig) && in_array($uid, $whitelisted_users)) {
            $is_logged_in = true;
            $_SESSION['user_id'] = $uid;
            setcookie('discord_auth_token', $_COOKIE['discord_auth_token'], time() + (315360000), "/", "", true, true);
        }
    }
    if (!$is_logged_in) setcookie('discord_auth_token', '', time() - 3600, "/");
}
if (!$is_logged_in && isset($_SESSION['user_id']) && in_array($_SESSION['user_id'], $whitelisted_users)) {
    $is_logged_in = true;
    setcookie('discord_auth_token', $_SESSION['user_id'] . ':' . hash_hmac('sha256', $_SESSION['user_id'], SECRET_KEY), time() + (315360000), "/", "", true, true);
}

if (!$is_logged_in) {
    if (empty($_SESSION['oauth2state'])) {
        try {
            $_SESSION['oauth2state'] = bin2hex(random_bytes(16));
        } catch (Exception $e) {
            $_SESSION['oauth2state'] = md5(uniqid(mt_rand(), true));
        }
    }
}

session_write_close();
if ($is_logged_in): ?>
<!DOCTYPE html>
<html lang="ja" class="antialiased">
<head>
<meta charset="UTF-8">
<meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#1e40af">
<title>支出情報管理</title>
<link class="icon" href="icon-192.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=LINE+Seed+JP:wght@400;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=LINE+Seed+JP:wght@400;700&display=swap" rel="stylesheet"></noscript>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config={darkMode:'media',theme:{extend:{fontFamily:{sans:['LINE Seed JP','sans-serif']},colors:{primary:{50:'#eff6ff',100:'#dbeafe',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a'}},animation:{'slide-up':'slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards','fade-in':'fadeIn 0.3s ease-out forwards','scale-in':'scaleIn 0.2s ease-out forwards','bounce-subtle':'bounceSubtle 0.3s ease-in-out','spin-slow':'spin 1.5s linear infinite'},keyframes:{slideUp:{'0%':{opacity:'0',transform:'translateY(15px)'},'100%':{opacity:'1',transform:'translateY(0)'}},fadeIn:{'0%':{opacity:'0'},'100%':{opacity:'1'}},scaleIn:{'0%':{opacity:'0',transform:'scale(0.95)'},'100%':{opacity:'1',transform:'scale(1)'}},bounceSubtle:{'0%, 100%':{transform:'scale(1)'},'50%':{transform:'scale(1.1)'}}}}}}
</script>
<style>
.material-symbols-rounded{
  font-display:block;
  opacity:0;
  transition:opacity 0.15s ease;
  font-size: 1.5rem; /* remで制御することでルートフォントサイズ追従を防止 */
}
.fonts-loaded .material-symbols-rounded{opacity:1}
.material-symbols-rounded:not(.fonts-loaded *){
  display:inline-block;
  min-width:1em;
  min-height:1em;
}
.no-scrollbar::-webkit-scrollbar{display:none}.no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}.page-section{transition:opacity 0.2s ease-in-out}body{padding-bottom:env(safe-area-inset-bottom); transition: font-size 0.3s ease;}.snap-x-mandatory{scroll-snap-type:x mandatory}.snap-center{scroll-snap-align:center}.modal-overlay{background-color:rgba(0,0,0,0.4);backdrop-filter:blur(8px);transition:opacity 0.3s ease-in-out}.modal-content{transition:all 0.3s cubic-bezier(0.16,1,0.3,1)}.cursor-grab{cursor:grab}.cursor-grabbing{cursor:grabbing}#ptr-indicator{position:fixed;top:60px;left:0;right:0;height:40px;display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:40;opacity:0;transform:translateY(-20px);transition:transform 0.2s ease-out,opacity 0.2s}
</style>
</head>
<body class="bg-gray-50 text-gray-800 dark:bg-gray-900 dark:text-gray-100 flex flex-col h-[100dvh] overflow-hidden">
<div id="notificationArea" class="fixed top-4 left-4 right-4 z-[110] flex flex-col gap-2 pointer-events-none"></div>
<div id="offline-indicator" class="hidden bg-amber-500 text-white text-xs font-bold text-center py-1 absolute top-0 w-full z-[120]">オフラインモード</div>
<div id="sw-install-banner" class="hidden fixed inset-0 z-[200] bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-6">
  <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl p-8 w-full max-w-xs text-center">
    <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-primary-50 dark:bg-primary-900/30 flex items-center justify-center shadow-inner">
      <div class="w-8 h-8 border-4 border-primary-200 border-t-primary-600 rounded-full animate-spin"></div>
    </div>
    <h2 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-2">アプリを準備しています</h2>
    <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">初回のみ少々お時間をいただきます。<br>次回からは高速に起動します。</p>
  </div>
</div>
<div id="ptr-indicator"><div class="bg-white dark:bg-gray-800 rounded-full p-2 shadow-md border border-gray-100 dark:border-gray-700 flex items-center justify-center"><span class="material-symbols-rounded text-primary-500 animate-spin-slow icon" style="font-size: 1.5rem;">refresh</span></div></div>
<div id="loading" class="fixed top-14 bottom-16 inset-x-0 pb-[env(safe-area-inset-bottom)] bg-gray-50/80 dark:bg-gray-900/80 backdrop-blur-sm z-[40] flex items-center justify-center flex-col transition-opacity duration-300 opacity-0 pointer-events-none" style="display: none;"><div id="loading-spinner" class="w-10 h-10 border-4 border-primary-200 border-t-primary-600 rounded-full animate-spin mb-2 shadow-sm"></div><div class="text-primary-600 dark:text-primary-400 font-bold text-xs animate-pulse">Loading...</div></div>

<div id="confirmModal" class="fixed inset-0 z-[160] modal-overlay opacity-0 hidden flex items-center justify-center p-4"><div id="confirmModalContent" class="modal-content bg-white dark:bg-gray-800 w-full max-w-xs rounded-2xl shadow-2xl p-5 transform scale-95 opacity-0"><h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2" id="confirmTitle">確認</h3><p class="text-sm text-gray-600 dark:text-gray-300 mb-5" id="confirmMessage">実行しますか？</p><div class="flex gap-3"><button id="confirmCancelBtn" class="flex-1 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold py-2.5 rounded-xl transition-all text-sm">いいえ</button><button id="confirmOkBtn" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-bold py-2.5 rounded-xl transition-all text-sm">はい</button></div></div></div>

<div id="settingsModal" class="fixed inset-0 z-[160] modal-overlay opacity-0 hidden flex items-center justify-center p-4"><div id="settingsModalContent" class="modal-content bg-white dark:bg-gray-800 w-full max-w-sm rounded-3xl shadow-2xl overflow-hidden transform scale-95 opacity-0"><div class="p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 flex justify-between items-center"><h3 class="font-bold text-gray-700 dark:text-gray-200 text-base">設定</h3><button onclick="closeSettingsModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors flex items-center"><span class="material-symbols-rounded" style="font-size: 1.5rem;">close</span></button></div><div class="p-6 space-y-6"><div><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-3 uppercase tracking-wider">アプリの文字サイズ</label><div class="grid grid-cols-3 gap-3"><button onclick="saveSetting('fontSize', 'small')" class="setting-font-btn px-4 py-3 rounded-xl border-2 font-medium text-xs transition-all border-gray-200 dark:border-gray-600" data-value="small">小</button><button onclick="saveSetting('fontSize', 'normal')" class="setting-font-btn px-4 py-3 rounded-xl border-2 font-medium text-sm transition-all border-gray-200 dark:border-gray-600" data-value="normal">中</button><button onclick="saveSetting('fontSize', 'large')" class="setting-font-btn px-4 py-3 rounded-xl border-2 font-medium text-base transition-all border-gray-200 dark:border-gray-600" data-value="large">大</button></div></div><div><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-3 uppercase tracking-wider">履歴のデフォルト並び順</label><select id="defaultSortSelect" onchange="saveSetting('defaultSort', this.value)" class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 outline-none"><option value="date_desc">日付: 新しい順</option><option value="date_asc">日付: 古い順</option><option value="amount_desc">金額: 高い順</option><option value="amount_asc">金額: 安い順</option></select></div><div><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-3 uppercase tracking-wider">サマリー内訳の並び順</label><select id="summarySortSelect" onchange="saveSetting('summarySort', this.value)" class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 outline-none"><option value="date_desc">日付: 新しい順</option><option value="date_asc">日付: 古い順</option><option value="amount_desc">金額: 高い順</option><option value="amount_asc">金額: 安い順</option></select></div><div><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-3 uppercase tracking-wider">アプリの更新</label><button onclick="checkUpdate(true)" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-xl shadow-sm active:scale-[0.98] transition-all text-sm flex items-center justify-center gap-1"><span class="material-symbols-rounded text-lg" style="font-size: 1.2rem;">update</span>アップデートを確認</button></div><div class="pt-4 text-center border-t border-gray-100 dark:border-gray-700"><p class="text-[10px] text-gray-500 font-sans"><a href="/change-log">Copyright © 2026 Natsuki Matsunaga All rights reserved.<br>(v2.2.0b5)</a></p></div></div></div></div>

<div id="globalModal" class="fixed inset-0 z-[100] modal-overlay opacity-0 hidden flex items-center justify-center p-4"><div id="globalModalContent" class="modal-content bg-white dark:bg-gray-800 w-full max-w-sm md:max-w-2xl rounded-3xl shadow-2xl overflow-hidden transform scale-95 opacity-0 flex flex-col max-h-[85vh]"><div id="globalModalBody" class="p-6 overflow-y-auto custom-scrollbar flex-1 flex flex-col min-h-0"></div><div class="p-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 flex-shrink-0"><button onclick="closeGlobalModal()" class="w-full bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 font-bold py-3 rounded-xl transition-all active:scale-95 text-sm">閉じる</button></div></div></div>

<div id="editModal" class="fixed inset-0 z-[150] modal-overlay opacity-0 hidden flex items-end sm:items-center justify-center sm:p-4">
    <div id="editModalContent" class="modal-content bg-white dark:bg-gray-800 w-full sm:max-w-lg sm:rounded-3xl rounded-t-3xl shadow-2xl overflow-hidden transform translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 flex flex-col max-h-[90vh]">
        <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center bg-gray-50 dark:bg-gray-800/50">
            <h3 class="font-bold text-gray-700 dark:text-gray-200">記録を編集</h3>
            <button onclick="closeEditModal()" class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-500 dark:text-gray-400 hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <span class="material-symbols-rounded" style="font-size: 1.2rem;">close</span>
            </button>
        </div>
        <div class="overflow-y-auto p-4 sm:p-6 custom-scrollbar">
            <form id="editForm" class="grid grid-cols-1 gap-4">
                <input type="hidden" name="id">
                <input type="hidden" name="original_date">
                
                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">日付 <span class="text-red-500 font-normal ml-1">※月またぎの変更不可</span></label>
                    <input type="date" name="date" required class="w-full appearance-none bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-base focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                </div>
                
                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">金額</label>
                    <div class="relative group">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold">¥</span>
                        <input type="text" name="amount" required placeholder="0" inputmode="numeric" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl pl-9 pr-4 py-3.5 text-xl font-bold tracking-wide focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                    </div>
                </div>

                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">支払い先</label>
                    <input type="text" name="payee" required list="payee-suggestions" placeholder="店名など" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                </div>

                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">カテゴリー</label>
                    <div class="relative">
                        <select name="category" id="editCategorySelect" required class="w-full appearance-none bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                            <?php foreach($expense_categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                            <option value="カスタム">カスタム</option>
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400 flex items-center"><span class="material-symbols-rounded" style="font-size: 1.2rem;">expand_more</span></span>
                    </div>
                    <input type="text" name="customCategory" id="editCustomCategory" placeholder="カテゴリー名を入力" class="mt-3 w-full hidden bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 outline-none animate-fade-in shadow-sm">
                </div>

                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">備考</label>
                    <input type="text" name="note" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                </div>

                <div class="col-span-1 pt-4">
                    <button id="editSubmitBtn" type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-4 px-4 rounded-xl shadow-lg shadow-primary-500/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2 text-lg">
                        <span class="material-symbols-rounded" style="font-size: 1.5rem;">save</span>保存する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="monthPickerModal" class="fixed inset-0 z-[80] modal-overlay opacity-0 hidden flex flex-col items-center justify-center"><div class="bg-white dark:bg-gray-800 w-11/12 max-w-sm rounded-3xl shadow-2xl overflow-hidden transform transition-all scale-95 duration-300 border border-gray-100 dark:border-gray-700" id="monthPickerContent"><div class="p-4 text-center border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50"><h3 class="font-bold text-gray-700 dark:text-gray-200 text-sm">月を選択</h3></div><div class="relative h-32 w-full group bg-white dark:bg-gray-800"><div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-24 h-16 bg-primary-50 dark:bg-primary-900/20 rounded-xl border-2 border-primary-500 pointer-events-none z-0 shadow-[0_0_15px_rgba(59,130,246,0.2)]"></div><div class="absolute left-0 top-0 bottom-0 w-12 bg-gradient-to-r from-white dark:from-gray-800 to-transparent z-10 pointer-events-none"></div><div class="absolute right-0 top-0 bottom-0 w-12 bg-gradient-to-l from-white dark:from-gray-800 to-transparent z-10 pointer-events-none"></div><div id="monthPickerList" class="absolute inset-0 flex items-center overflow-x-auto snap-x-mandatory no-scrollbar px-[calc(50%-3rem)] gap-0 z-20 cursor-grab active:cursor-grabbing select-none"></div></div><div class="p-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 grid grid-cols-2 gap-3"><button onclick="closeMonthPicker()" class="w-full bg-white dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold py-3 rounded-xl shadow-sm border border-gray-200 dark:border-gray-600 active:scale-[0.98] transition-all text-sm">キャンセル</button><button id="monthPickerSelectBtn" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-primary-500/30 active:scale-[0.98] transition-all text-sm flex items-center justify-center gap-1"><span class="material-symbols-rounded text-lg" style="font-size: 1.2rem;">check</span>決定</button></div></div></div>
<header id="main-header" class="bg-white dark:bg-gray-800 shadow-sm z-50 flex-none px-3 py-2 flex items-center justify-between border-b border-gray-100 dark:border-gray-700 h-14 relative transition-all duration-300">
<button onclick="openSettingsModal()" class="w-9 h-9 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center justify-center text-gray-500 dark:text-gray-400 flex-shrink-0 transition-colors"><span class="material-symbols-rounded text-2xl" style="font-size: 1.5rem;">menu</span></button>
<div class="flex items-center gap-2 bg-gray-100 dark:bg-gray-700 rounded-full pl-1 pr-1 py-1 shadow-inner"><button id="prevMonthBtn" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white dark:hover:bg-gray-600 text-gray-500 dark:text-gray-300 transition-all active:scale-90"><span class="material-symbols-rounded" style="font-size: 1.2rem;">chevron_left</span></button><button id="headerMonthDisplayBtn" class="px-3 py-1 rounded-md hover:bg-white/50 dark:hover:bg-gray-600/50 transition-colors group"><span id="currentMonthDisplay" class="font-bold text-base tabular-nums tracking-tight text-center text-gray-800 dark:text-gray-100 group-active:scale-95 inline-block transition-transform">Loading</span></button><button id="nextMonthBtn" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white dark:hover:bg-gray-600 text-gray-500 dark:text-gray-300 transition-all active:scale-90"><span class="material-symbols-rounded" style="font-size: 1.2rem;">chevron_right</span></button></div><div class="w-9"></div>
</header>
<main class="flex-1 overflow-y-auto relative no-scrollbar bg-gray-50 dark:bg-gray-900 pb-20 scroll-smooth overscroll-contain" id="main-container">
<section id="page-summary" class="page-section p-3 space-y-3">
    <div id="summarySkeleton" class="grid grid-cols-2 gap-2 hidden">
        <?php for($i=0; $i<6; $i++): ?>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col justify-between min-h-[104px] animate-pulse">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-8 h-8 rounded-lg bg-gray-200 dark:bg-gray-700"></div>
                <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-16"></div>
            </div>
            <div>
                <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-20 mb-2"></div>
                <div class="flex justify-between items-center mt-2 pt-2 border-t border-gray-50 dark:border-gray-700/50">
                    <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-8"></div>
                    <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-12"></div>
                </div>
            </div>
        </div>
        <?php endfor; ?>
    </div>
    
    <div id="summaryContainer" class="grid grid-cols-2 gap-2"></div>
    <div id="summaryEmpty" class="hidden flex-col items-center justify-center py-16 text-gray-400 animate-fade-in"><div class="bg-gray-100 dark:bg-gray-800 rounded-full p-6 mb-4 shadow-inner"><span class="material-symbols-rounded text-5xl text-gray-300 dark:text-gray-600" style="font-size: 3rem;">savings</span></div><p class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-2">今月の記録はありません</p><button onclick="handleRegisterTabClick()" class="text-primary-600 dark:text-primary-400 text-xs font-bold px-4 py-2 bg-primary-50 dark:bg-primary-900/20 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/30 transition-colors">支出を記録する</button></div>
</section>
<section id="page-details" class="page-section px-3 pb-3 hidden">
    <div id="search-header" class="sticky top-0 z-30 bg-gray-50/95 dark:bg-gray-900/95 backdrop-blur-md py-3 -mx-3 px-3 border-b border-gray-100 dark:border-gray-700/50 mb-2 shadow-sm transition-transform duration-300 ease-in-out transform translate-y-0"><div class="flex gap-2"><div class="relative flex-1"><span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none flex items-center"><span class="material-symbols-rounded text-lg" style="font-size: 1.2rem;">search</span></span><input type="text" id="searchInput" placeholder="検索" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg pl-9 pr-8 py-2 text-sm focus:ring-2 focus:ring-primary-500 outline-none transition-all text-gray-900 dark:text-gray-100 placeholder-gray-400 shadow-sm focus:shadow-md"><button id="searchClearBtn" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hidden transition-colors p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center"><span class="material-symbols-rounded text-base block" style="font-size: 1rem;">close</span></button></div><div class="relative"><select id="sortSelect" class="appearance-none h-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg pl-3 pr-8 py-2 text-xs font-bold focus:ring-2 focus:ring-primary-500 outline-none text-gray-600 dark:text-gray-300 shadow-sm transition-all focus:shadow-md"><option value="date_desc">日付: 新しい順</option><option value="date_asc">日付: 古い順</option><option value="amount_desc">金額: 高い順</option><option value="amount_asc">金額: 安い順</option></select><span class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400 flex items-center"><span class="material-symbols-rounded text-lg" style="font-size: 1.2rem;">sort</span></span></div></div></div>
    
    <div id="detailsSkeleton" class="hidden pb-safe">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <?php for($i=0; $i<8; $i++): ?>
            <div class="flex items-center p-2 <?php echo $i !== 7 ? 'border-b border-gray-50 dark:border-gray-700' : ''; ?> animate-pulse">
                <div class="w-10 flex-shrink-0 flex items-center justify-center border-r border-gray-50 dark:border-gray-700 py-2 self-stretch">
                    <div class="flex flex-col items-center justify-center gap-1.5 w-full">
                        <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-6"></div>
                        <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-4"></div>
                    </div>
                </div>
                <div class="flex-1 flex items-center gap-2 p-2 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex-shrink-0"></div>
                    <div class="min-w-0 flex-1 flex flex-col justify-center gap-2">
                        <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-24"></div>
                        <div class="flex gap-2">
                            <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-10"></div>
                            <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-16"></div>
                        </div>
                    </div>
                    <div class="text-right pl-2">
                        <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-16"></div>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <div id="detailsContainer" class="pb-safe transition-all hidden"></div>
    <div id="detailsEmpty" class="hidden flex-col items-center justify-center py-16 text-gray-400 animate-fade-in"><div class="bg-gray-100 dark:bg-gray-800 rounded-full p-6 mb-4 shadow-inner"><span class="material-symbols-rounded text-5xl text-gray-300 dark:text-gray-600" style="font-size: 3rem;">search_off</span></div><p class="text-sm font-bold text-gray-500 dark:text-gray-400">条件に一致する記録がありません</p></div>
</section>
<section id="page-register" class="page-section hidden h-full flex flex-col pt-4 px-4 pb-20 overflow-y-auto"><div class="w-full max-w-2xl mx-auto animate-scale-in"><div class="text-center mb-6 opacity-80 flex flex-col items-center"><div class="inline-flex items-center justify-center w-16 h-16 bg-primary-50 dark:bg-primary-900/30 text-primary-500 rounded-full mb-2 shadow-sm"><span class="material-symbols-rounded text-3xl" style="font-size: 2rem;">edit_note</span></div><h2 class="text-lg font-bold">支出を記録</h2></div><form id="expenseForm" class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 bg-white dark:bg-gray-800 p-4 md:p-8 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700"><div class="col-span-1"><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">日付</label><input type="date" name="date" required class="w-full appearance-none bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-base focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm"></div><div class="col-span-1"><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">金額</label><div class="relative group"><span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold group-focus-within:text-primary-500 transition-colors">¥</span><input type="text" name="amount" required placeholder="0" inputmode="numeric" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl pl-9 pr-4 py-3.5 text-2xl font-bold tracking-wide focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm"></div></div><div class="col-span-1"><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">支払い先</label><input type="text" name="payee" required list="payee-suggestions" placeholder="店名など" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm"><datalist id="payee-suggestions"></datalist></div><div class="col-span-1"><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">カテゴリー</label><div class="relative"><select name="category" id="categorySelect" required class="w-full appearance-none bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm">
                            <?php foreach($expense_categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                            <option value="カスタム">カスタム</option>
                        </select><span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400 flex items-center"><span class="material-symbols-rounded text-sm" style="font-size: 1.2rem;">expand_more</span></span></div><input type="text" name="customCategory" id="customCategory" placeholder="カテゴリー名を入力" class="mt-3 w-full hidden bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 outline-none animate-fade-in shadow-sm"></div><div class="col-span-1 md:col-span-2"><label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5 ml-1">備考 (任意)</label><input type="text" name="note" class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition-all shadow-sm"></div><div class="col-span-1 md:col-span-2 pt-4"><button id="submitBtn" type="submit" class="w-full bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white font-bold py-4 px-4 rounded-xl shadow-lg shadow-primary-500/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2 text-lg"><span class="material-symbols-rounded" style="font-size: 1.5rem;">check</span>記録する</button></div></form></div></section>
</main>
<nav class="fixed bottom-0 left-0 right-0 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700 pb-safe z-50 shadow-[0_-5px_10px_rgba(0,0,0,0.02)]"><div class="flex justify-around items-center h-16 relative px-2"><button onclick="switchTab('summary')" id="nav-summary" class="nav-item group flex flex-col items-center justify-center flex-1 h-full text-primary-600 dark:text-primary-400 transition-colors"><span class="material-symbols-rounded text-2xl mb-0.5 icon group-active:scale-90 transition-transform duration-200" style="font-size: 1.5rem;">donut_small</span><span class="text-[10px] font-medium label">サマリー</span></button><div class="relative -top-6 w-20 h-20 flex justify-center items-center pointer-events-none"><button onclick="handleRegisterTabClick()" id="nav-register" class="pointer-events-auto w-16 h-16 rounded-full bg-gradient-to-b from-primary-500 to-primary-700 text-white flex items-center justify-center shadow-xl shadow-primary-500/40 transition-all active:scale-90 active:shadow-sm hover:scale-105 hover:shadow-2xl hover:shadow-primary-600/50 border-[4px] border-white dark:border-gray-900 group z-10"><span class="material-symbols-rounded text-4xl block drop-shadow-md" style="font-size: 2rem;">add</span></button></div><button onclick="switchTab('details')" id="nav-details" class="nav-item group flex flex-col items-center justify-center flex-1 h-full text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"><span class="material-symbols-rounded text-2xl mb-0.5 icon group-active:scale-90 transition-transform duration-200" style="font-size: 1.5rem;">list</span><span class="text-[10px] font-medium label">履歴</span></button></div></nav>
<script>

const APP_CATEGORIES = <?php echo json_encode($expense_categories); ?>;
const CATEGORY_ICONS = <?php echo json_encode($category_icons); ?>;

const $ = id => document.getElementById(id),
	$$ = s => document.querySelectorAll(s);
    
function escapeHTML(str) {
    if (typeof str !== 'string') return str;
    return str.replace(/[&<>'"]/g, match => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
    }[match]));
}

function getSafeDate(dateStr) {
    if (!dateStr) return new Date();
    let d = new Date(dateStr);
    if (isNaN(d.getTime())) {
        d = new Date(String(dateStr).replace(/-/g, '/'));
    }
    return d;
}

const defaultSettings = {
	fontSize: 'normal',
	defaultSort: 'date_desc',
	summarySort: 'date_desc'
};
let userSettings = {
	...defaultSettings
};

function initSettings() {
	const s = localStorage.getItem('appSettings');
	if (s) userSettings = {
		...defaultSettings,
		...JSON.parse(s)
	};
	applySettings();
	$$('.setting-font-btn').forEach(b => {
		if (b.dataset.value === userSettings.fontSize) b.classList.add('bg-primary-50', 'dark:bg-primary-900/30', 'border-primary-500', 'text-primary-600', 'dark:text-primary-400')
	});
	$('defaultSortSelect').value = userSettings.defaultSort;
	$('summarySortSelect').value = userSettings.summarySort;
	sortKey = userSettings.defaultSort;
	$('sortSelect').value = sortKey
}

function saveSetting(k, v) {
	userSettings[k] = v;
	localStorage.setItem('appSettings', JSON.stringify(userSettings));
	if (k === 'fontSize') {
		$$('.setting-font-btn').forEach(b => {
			const a = b.dataset.value === v;
			b.className = `setting-font-btn px-4 py-3 rounded-xl border-2 font-medium ${a?'text-base':'text-sm'} transition-all ${a?'bg-primary-50 dark:bg-primary-900/30 border-primary-500 text-primary-600 dark:text-primary-400':'border-gray-200 dark:border-gray-600'}`
		});
		applySettings()
	} else if (k === 'defaultSort') {
		sortKey = v;
		$('sortSelect').value = v;
		applyFilterAndRender()
	}
}

function applySettings() {
    const html = document.documentElement;
    if (userSettings.fontSize === 'small') html.style.fontSize = '14px';
    else if (userSettings.fontSize === 'large') html.style.fontSize = '18px';
    else html.style.fontSize = '16px';
    
	if (currentRecords.length > 0) renderDetails(currentRecords)
}

const settingsModal = $('settingsModal'),
	settingsModalContent = $('settingsModalContent');

function openSettingsModal() {
	settingsModal.classList.remove('hidden');
	requestAnimationFrame(() => {
        settingsModal.classList.remove('opacity-0');
        settingsModal.classList.add('opacity-100');
		settingsModalContent.classList.remove('scale-95', 'opacity-0');
		settingsModalContent.classList.add('scale-100', 'opacity-100')
	})
}

function closeSettingsModal() {
    settingsModal.classList.remove('opacity-100');
    settingsModal.classList.add('opacity-0');
	settingsModalContent.classList.remove('scale-100', 'opacity-100');
	settingsModalContent.classList.add('scale-95', 'opacity-0');
	setTimeout(() => settingsModal.classList.add('hidden'), 300)
}
settingsModal.addEventListener('click', e => {
	if (e.target === settingsModal) closeSettingsModal()
});
const globalModal = $('globalModal'),
	globalModalContent = $('globalModalContent'),
	globalModalBody = $('globalModalBody');
const confirmModal = $('confirmModal'),
	confirmModalContent = $('confirmModalContent');

function attachSwipeDownToClose(modalContentEl, closeFn) {
    let startY = 0;
    let currentY = 0;
    
    modalContentEl.addEventListener('touchstart', e => {
        const scrollArea = e.target.closest('.overflow-y-auto, .custom-scrollbar');
        if (scrollArea && scrollArea.scrollTop > 0) return;
        
        startY = e.touches[0].clientY;
        modalContentEl.style.transition = 'none';
    }, {passive: true});

    modalContentEl.addEventListener('touchmove', e => {
        if (!startY) return;
        currentY = e.touches[0].clientY;
        const diff = currentY - startY;
        if (diff > 0) {
            modalContentEl.style.transform = `translateY(${diff}px)`;
        }
    }, {passive: true});

    modalContentEl.addEventListener('touchend', e => {
        if (!startY) return;
        const diff = currentY - startY;
        modalContentEl.style.transition = 'all 0.3s cubic-bezier(0.16,1,0.3,1)';
        
        if (diff > 100) {
            closeFn();
            setTimeout(() => { modalContentEl.style.transform = ''; }, 300);
        } else {
            modalContentEl.style.transform = '';
        }
        startY = 0;
        currentY = 0;
    });
}

function openGlobalModal(h) {
	globalModalBody.innerHTML = h;
	globalModal.classList.remove('hidden');
	requestAnimationFrame(() => {
        globalModal.classList.remove('opacity-0');
        globalModal.classList.add('opacity-100');
		globalModalContent.classList.remove('scale-95', 'opacity-0');
		globalModalContent.classList.add('scale-100', 'opacity-100')
	})
}

function closeGlobalModal() {
    globalModal.classList.remove('opacity-100');
    globalModal.classList.add('opacity-0');
	globalModalContent.classList.remove('scale-100', 'opacity-100');
	globalModalContent.classList.add('scale-95', 'opacity-0');
	setTimeout(() => globalModal.classList.add('hidden'), 300)
}
globalModal.addEventListener('click', e => {
	if (e.target === globalModal) closeGlobalModal()
});

let confirmCallback = null;
function openConfirmModal(title, message, callback) {
	$('confirmTitle').textContent = title || '確認';
	$('confirmMessage').textContent = message || '実行しますか？';
	confirmCallback = callback;
	confirmModal.classList.remove('hidden');
	requestAnimationFrame(() => {
        confirmModal.classList.remove('opacity-0');
        confirmModal.classList.add('opacity-100');
		confirmModalContent.classList.remove('scale-95', 'opacity-0');
		confirmModalContent.classList.add('scale-100', 'opacity-100')
	})
}

function closeConfirmModal(isOk) {
    confirmModal.classList.remove('opacity-100');
    confirmModal.classList.add('opacity-0');
	confirmModalContent.classList.remove('scale-100', 'opacity-100');
	confirmModalContent.classList.add('scale-95', 'opacity-0');
	setTimeout(() => {
		confirmModal.classList.add('hidden');
		if (isOk && confirmCallback) confirmCallback();
		confirmCallback = null
	}, 300)
}
$('confirmCancelBtn').addEventListener('click', () => closeConfirmModal(!1));
$('confirmOkBtn').addEventListener('click', () => closeConfirmModal(!0));
confirmModal.addEventListener('click', e => {
	if (e.target === confirmModal) closeConfirmModal(!1)
});

function resetRegisterForm() {
	const f = $('expenseForm');
	f.reset();
	const t = new Date();
	f.date.value = `${t.getFullYear()}-${String(t.getMonth()+1).padStart(2,'0')}-${String(t.getDate()).padStart(2,'0')}`;
	const ms = `${t.getFullYear()}.${String(t.getMonth()+1).padStart(2,'0')}`;
	updateCategoryOptions(ms);
	$('categorySelect').value = APP_CATEGORIES.length > 0 ? APP_CATEGORIES[0] : "カスタム";
	$('customCategory').classList.add("hidden");
	showNotification("リセットしました", "bg-gray-500")
}

function handleRegisterTabClick() {
	currentTab === 'register' ? openConfirmModal('確認', '入力をリセットしますか？', resetRegisterForm) : switchTab('register')
}

function getCategoryIcon(c) {
	if (!c) return 'category';
	if (c === '合計') return 'functions';
	for (const key in CATEGORY_ICONS) {
		if (c.includes(key)) {
			return CATEGORY_ICONS[key];
		}
	}
	return 'category';
}

window.handleRecordClick = j => {
	const i = JSON.parse(decodeURIComponent(j));
	const c = getCategoryIcon(i.category);
	const dateObj = getSafeDate(i.date);
	const d = new Intl.DateTimeFormat('ja-JP', {
		year: 'numeric',
		month: '2-digit',
		day: '2-digit',
		timeZone: 'Asia/Tokyo'
	}).format(dateObj);
	const encodedItem = encodeURIComponent(JSON.stringify(i));
	const canEdit = i.id ? '' : 'hidden';
    
    const safePayee = escapeHTML(i.payee || '使途不明');
    const safeCategory = escapeHTML(i.category);
    const safeNote = escapeHTML(i.note || '');
    const noteHtml = safeNote ? safeNote : '<span class="text-gray-300 dark:text-gray-600">記載なし</span>';

	openGlobalModal(` <div class="flex flex-col items-center text-center"> <div class="w-16 h-16 bg-primary-50 dark:bg-primary-900/30 rounded-full flex items-center justify-center text-primary-600 dark:text-primary-400 mb-4 shadow-inner"> <span class="material-symbols-rounded text-4xl" style="font-size: 2.5rem;">${c}</span> </div> <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-1">${safePayee}</h2> <div class="text-3xl font-black text-primary-600 dark:text-primary-400 mb-6">¥${Number(i.amount).toLocaleString()}</div> <div class="w-full space-y-3 text-left mb-6"> <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700"> <span class="text-xs text-gray-400 font-medium">カテゴリー</span> <span class="text-sm text-gray-700 dark:text-gray-200 font-bold">${safeCategory}</span> </div> <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700"> <span class="text-xs text-gray-400 font-medium">日付</span> <span class="text-sm text-gray-700 dark:text-gray-200 font-bold">${d}</span> </div> <div class="py-2"> <span class="text-xs text-gray-400 font-medium block mb-1">備考</span> <p class="text-sm text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-3 rounded-lg min-h-[3rem] italic">${noteHtml}</p> </div> </div> <div class="flex w-full gap-3 ${canEdit}"> <button onclick="deleteRecord('${encodedItem}')" class="flex-1 bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 font-bold py-3 rounded-xl transition-all text-sm flex items-center justify-center gap-1"> <span class="material-symbols-rounded text-base" style="font-size: 1.2rem;">delete</span>削除 </button> <button onclick="openEditModal('${encodedItem}')" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-primary-500/20 active:scale-[0.95] transition-all text-sm flex items-center justify-center gap-1"> <span class="material-symbols-rounded text-base" style="font-size: 1.2rem;">edit</span>編集 </button> </div> ${!i.id ? '<p class="text-[10px] text-red-500 mt-2 bg-red-50 p-2 rounded">現在、編集機能はご利用いただけません</p>' : ''} </div> `)
};

window.handleCategoryClick = j => {
	const s = JSON.parse(decodeURIComponent(j)),
		i = getCategoryIcon(s.category),
		o = Number(s.difference) < 0,
		b = Number(s.total) + Number(s.difference),
		isT = s.category === '合計';
        
    const safeCatTitle = escapeHTML(s.category);
    
    const sortLabelMap = {
        'date_desc': '日付: 新しい順',
        'date_asc': '日付: 古い順',
        'amount_desc': '金額: 高い順',
        'amount_asc': '金額: 安い順'
    };
    const currentSortLabel = isT ? '金額: 高い順' : sortLabelMap[userSettings.summarySort] || '標準';
    
	let cr, h;
	if (isT) {
		cr = currentSummary.filter(c => c.category !== '合計').sort((a, b) => Number(b.total) - Number(a.total));
		h = cr.map(r => `<div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700 last:border-0"><div class="min-w-0 pr-2"><div class="text-sm font-bold text-gray-800 dark:text-gray-200 truncate">${escapeHTML(r.category)}</div></div><div class="text-sm font-bold text-gray-900 dark:text-white whitespace-nowrap">¥${Number(r.total).toLocaleString()}</div></div>`).join('')
	} else {
		cr = currentRecords.filter(r => r.category === s.category).sort((a, b) => {
			const st = userSettings.summarySort;
			if (st === 'date_desc') return getSafeDate(b.date) - getSafeDate(a.date);
			if (st === 'date_asc') return getSafeDate(a.date) - getSafeDate(b.date);
			if (st === 'amount_desc') return Number(b.amount) - Number(a.amount);
			if (st === 'amount_asc') return Number(a.amount) - Number(b.amount);
			return 0
		});
		h = cr.map(r => {
			const dObj = getSafeDate(r.date);
			const dStr = new Intl.DateTimeFormat('en-US', {
				month: 'numeric',
				day: 'numeric',
				timeZone: 'Asia/Tokyo'
			}).format(dObj);
			return `<div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700 last:border-0"><div class="min-w-0 pr-2"><div class="text-sm font-bold text-gray-800 dark:text-gray-200 truncate">${escapeHTML(r.payee||'不明')}</div><div class="text-[10px] text-gray-400">${dStr}</div></div><div class="text-sm font-bold text-gray-900 dark:text-white whitespace-nowrap">¥${Number(r.amount).toLocaleString()}</div></div>`
		}).join('')
	}
	if (cr.length === 0) h = '<div class="text-center py-6 bg-gray-50 dark:bg-gray-700/30 rounded-xl text-gray-400 text-xs">データがありません</div>';
	openGlobalModal(`<div class="flex flex-col md:flex-row md:gap-8 flex-1 min-h-0"><div class="md:w-1/2 flex-shrink-0"><div class="flex items-center gap-3 mb-6"><div class="w-12 h-12 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex items-center justify-center text-primary-600 dark:text-primary-400"><span class="material-symbols-rounded text-2xl" style="font-size: 1.5rem;">${i}</span></div><div><h2 class="text-lg font-bold text-gray-900 dark:text-white leading-none mb-1">${safeCatTitle}</h2><p class="text-xs text-gray-400 leading-none">月間合計支出</p></div></div><div class="grid grid-cols-2 gap-3 mb-6"><div class="bg-gray-50 dark:bg-gray-700/50 p-3 rounded-2xl col-span-2 flex justify-between items-center"><span class="text-xs text-gray-500 font-bold">予算</span><span class="text-base font-black text-gray-800 dark:text-gray-100">¥${b.toLocaleString()}</span></div><div class="bg-gray-50 dark:bg-gray-700/50 p-3 rounded-2xl"><span class="text-[10px] text-gray-400 block mb-0.5">支出合計</span><span class="text-xl font-bold text-gray-800 dark:text-gray-100">¥${Number(s.total).toLocaleString()}</span></div><div class="bg-gray-50 dark:bg-gray-700/50 p-3 rounded-2xl"><span class="text-[10px] text-gray-400 block mb-0.5">予算状況</span><span class="text-xl font-black ${o?'text-red-500':'text-green-500'}">${o?'-':'+'}¥${Math.abs(s.difference).toLocaleString()}</span></div></div></div><div class="md:w-1/2 flex flex-col min-h-[40vh] md:min-h-0 flex-1"><div class="flex items-center justify-between mb-2 mt-2 md:mt-0 flex-shrink-0"><h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5">内訳 <span class="text-[9px] font-normal lowercase tracking-normal text-gray-400/80">(${currentSortLabel})</span></h3><span class="text-[10px] text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">${cr.length}件</span></div><div class="flex-1 overflow-y-auto custom-scrollbar border border-gray-100 dark:border-gray-700 rounded-2xl p-2 bg-white dark:bg-gray-900/30 shadow-inner">${h}</div></div></div>`)
};
const pickerModal = $('monthPickerModal'),
	pickerList = $('monthPickerList'),
	headerMonthBtn = $('headerMonthDisplayBtn'),
	pickerSelectBtn = $('monthPickerSelectBtn');
let isPickerOpen = !1,
	isDown = !1,
	startX, scrollLeft;
pickerList.addEventListener('mousedown', e => {
	isDown = !0;
	pickerList.classList.add('cursor-grabbing');
	pickerList.classList.remove('snap-x-mandatory');
	startX = e.pageX - pickerList.offsetLeft;
	scrollLeft = pickerList.scrollLeft
});
pickerList.addEventListener('mouseleave', () => {
	isDown = !1;
	pickerList.classList.remove('cursor-grabbing');
	pickerList.classList.add('snap-x-mandatory')
});
pickerList.addEventListener('mouseup', () => {
	isDown = !1;
	pickerList.classList.remove('cursor-grabbing');
	pickerList.classList.add('snap-x-mandatory');
	snapToClosest()
});
pickerList.addEventListener('mousemove', e => {
	if (!isDown) return;
	e.preventDefault();
	const x = e.pageX - pickerList.offsetLeft;
	const w = (x - startX) * 2;
	pickerList.scrollLeft = scrollLeft - w
});

function snapToClosest() {
	setTimeout(() => {
		const c = pickerList.scrollLeft + pickerList.offsetWidth / 2;
		let cl = null,
			md = Infinity;
		$$('.picker-item').forEach(e => {
			const d = Math.abs((e.offsetLeft + e.offsetWidth / 2) - c);
			if (d < md) {
				md = d;
				cl = e
			}
		});
		if (cl) {
			const t = cl.offsetLeft - (pickerList.offsetWidth / 2) + (cl.offsetWidth / 2);
			pickerList.scrollTo({
				left: t,
				behavior: 'smooth'
			})
		}
	}, 10)
}
headerMonthBtn.addEventListener('click', () => {
	if (isPickerOpen) return;
	isPickerOpen = !0;
	pickerModal.classList.remove('hidden');
    requestAnimationFrame(() => {
        pickerModal.classList.remove('opacity-0');
        pickerModal.classList.add('opacity-100');
        $('monthPickerContent').classList.remove('scale-95');
        $('monthPickerContent').classList.add('scale-100');
    });
	initPicker(currentYear, currentMonthVal)
});
window.closeMonthPicker = function() {
    pickerModal.classList.remove('opacity-100');
    pickerModal.classList.add('opacity-0');
	$('monthPickerContent').classList.remove('scale-100');
	$('monthPickerContent').classList.add('scale-95');
	setTimeout(() => {
		pickerModal.classList.add('hidden');
		isPickerOpen = !1
	}, 300)
};

pickerModal.addEventListener('click', e => {
	if (e.target === pickerModal) closeMonthPicker();
});

pickerSelectBtn.addEventListener('click', () => {
	const c = pickerList.scrollLeft + pickerList.offsetWidth / 2;
	let cl = null,
		md = Infinity;
	$$('.picker-item').forEach(e => {
		const d = Math.abs(e.offsetLeft + e.offsetWidth / 2 - c);
		if (d < md) {
			md = d;
			cl = e
		}
	});
	if (cl) {
		currentYear = parseInt(cl.dataset.year);
		currentMonthVal = parseInt(cl.dataset.month);
		updateMonthDisplay();
		closeMonthPicker()
	}
});

function initPicker(cy, cm) {
	pickerList.innerHTML = '';
	let te = null;
	for (let y = cy - 2; y <= cy + 2; y++) {
		for (let m = 1; m <= 12; m++) {
			const e = createPickerItem(y, m);
			pickerList.appendChild(e);
			if (y === cy && m === cm) te = e
		}
	}
	if (te) {
		requestAnimationFrame(() => {
			pickerList.scrollLeft = te.offsetLeft - (pickerList.offsetWidth / 2) + (te.offsetWidth / 2)
		})
	}
	pickerList.addEventListener('scroll', handlePickerScroll)
}

function createPickerItem(y, m) {
	const d = document.createElement('div');
	d.className = 'picker-item snap-center flex-shrink-0 w-24 h-12 flex items-center justify-center transition-all duration-200 opacity-50 scale-90 cursor-pointer select-none';
	d.dataset.year = y;
	d.dataset.month = m;
	const n = new Date(),
		isC = (y === n.getFullYear() && m === (n.getMonth() + 1));
	d.innerHTML = `<div class="relative text-center pointer-events-none flex flex-col items-center">${isC?'<div class="absolute -top-1 w-1.5 h-1.5 bg-primary-500 rounded-full shadow-sm"></div>':''}<div class="text-[10px] font-medium text-gray-400 leading-none mt-1">${y}</div><div class="text-xl font-bold text-gray-700 dark:text-gray-200 leading-none font-sans">${m}<span class="text-xs ml-0.5">月</span></div></div>`;
	d.addEventListener('click', () => {
		pickerList.scrollTo({
			left: d.offsetLeft - (pickerList.offsetWidth / 2) + (d.offsetWidth / 2),
			behavior: 'smooth'
		})
	});
	return d
}

function handlePickerScroll() {
	const c = pickerList.scrollLeft + pickerList.offsetWidth / 2;
	$$('.picker-item').forEach(i => {
		const d = Math.abs(c - (i.offsetLeft + i.offsetWidth / 2));
		if (d < 80) {
			const r = 1 - (d / 80);
			i.style.transform = `scale(${0.9+0.3*r})`;
			i.style.opacity = 0.5 + 0.5 * r
		} else {
			i.style.transform = 'scale(0.9)';
			i.style.opacity = '0.5'
		}
	});
	if (pickerList.scrollLeft < 200) prependMonths();
	else if (pickerList.scrollLeft + pickerList.offsetWidth > pickerList.scrollWidth - 200) appendMonths()
}

function prependMonths() {
	if (pickerList.dataset.prepending === 'true') return;
	pickerList.dataset.prepending = 'true';
	const f = pickerList.firstElementChild;
	let y = parseInt(f.dataset.year),
		m = parseInt(f.dataset.month),
		fr = document.createDocumentFragment();
	for (let i = 0; i < 6; i++) {
		m--;
		if (m < 1) {
			m = 12;
			y--
		}
		fr.prepend(createPickerItem(y, m))
	}
	const o = pickerList.scrollWidth;
	pickerList.prepend(fr);
	pickerList.scrollLeft += (pickerList.scrollWidth - o);
	setTimeout(() => pickerList.dataset.prepending = 'false', 100)
}

function appendMonths() {
	if (pickerList.dataset.appending === 'true') return;
	pickerList.dataset.appending = 'true';
	const l = pickerList.lastElementChild;
	let y = parseInt(l.dataset.year),
		m = parseInt(l.dataset.month),
		fr = document.createDocumentFragment();
	for (let i = 0; i < 6; i++) {
		m++;
		if (m > 12) {
			m = 1;
			y++
		}
		fr.appendChild(createPickerItem(y, m))
	}
	pickerList.appendChild(fr);
	setTimeout(() => pickerList.dataset.appending = 'false', 100)
}
const mainContainer = $('main-container'),
	searchHeader = $('search-header'),
	ptrIndicator = $('ptr-indicator');
let lastScrollY = 0,
	ptrStart = 0,
	ptrPull = 0;
mainContainer.addEventListener('touchstart', e => {
	if (currentTab === 'register' || mainContainer.scrollTop > 0) {
		ptrStart = 0;
		return
	}
	ptrStart = e.touches[0].clientY
}, {
	passive: !0
});
mainContainer.addEventListener('touchmove', e => {
	if (ptrStart === 0) return;
	const y = e.touches[0].clientY,
		d = y - ptrStart;
	if (d > 0 && mainContainer.scrollTop <= 0) {
		ptrPull = d;
		const m = Math.min(d * 0.5, 120);
		ptrIndicator.style.transform = `translateY(${m}px)`;
		ptrIndicator.style.opacity = Math.min(m / 80, 1);
		const i = ptrIndicator.querySelector('.icon');
		if (i) i.style.transform = `rotate(${m*2}deg)`
	} else {
		ptrPull = 0;
		ptrIndicator.style.transform = '';
		ptrIndicator.style.opacity = '0'
	}
}, {
	passive: !1
});
mainContainer.addEventListener('touchend', () => {
	if (ptrStart === 0 || ptrPull === 0) return;
	if (ptrPull > 80) {
		if (navigator.vibrate) navigator.vibrate(20);
		loadData(currentTab, getSelectedMonthStr(), !0, !0)
	}
	ptrIndicator.style.transform = '';
	ptrIndicator.style.opacity = '0';
	ptrStart = 0;
	ptrPull = 0
});
mainContainer.addEventListener('scroll', () => {
	if ($('page-details').classList.contains('hidden')) return;
	const c = mainContainer.scrollTop;
	if (c < 0) return;
	if (c > 60) {
		if (c > lastScrollY) searchHeader.classList.add('-translate-y-[120%]');
		else searchHeader.classList.remove('-translate-y-[120%]')
	} else searchHeader.classList.remove('-translate-y-[120%]');
	lastScrollY = c
}, {
	passive: !0
});
const idb = {
	db: null,
	dbName: 'nazune-requests',
	storeName: 'pending-requests',
	async openDb() {
		return new Promise((r, _) => {
			if (this.db) return r(this.db);
			const q = indexedDB.open(this.dbName, 1);
			q.onsuccess = e => {
				this.db = e.target.result;
				r(this.db)
			};
			q.onupgradeneeded = e => e.target.result.createObjectStore(this.storeName, {
				keyPath: 'id',
				autoIncrement: !0
			})
		})
	},
	async saveRequest(q) {
		const d = await this.openDb();
		d.transaction([this.storeName], 'readwrite').objectStore(this.storeName).add(q)
	},
	async getPendingRequests() {
		const d = await this.openDb();
		return new Promise(r => {
			const q = d.transaction([this.storeName], 'readonly').objectStore(this.storeName).getAll();
			q.onsuccess = () => r(q.result)
		})
	},
	async deleteRequest(i) {
		const d = await this.openDb();
		d.transaction([this.storeName], 'readwrite').objectStore(this.storeName).delete(i)
	}
};
async function syncPendingRequests() {
	const p = await idb.getPendingRequests();
	if (p.length === 0) return;
	for (const r of p) {
		try {
			const res = await fetch(r.url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded'
				},
				body: r.body
			});
			if (res.ok) await idb.deleteRequest(r.id)
		} catch (e) {}
	}
}
if ('serviceWorker' in navigator) {
	navigator.serviceWorker.register('/sw.js').then(reg => {
		reg.addEventListener('updatefound', () => {
			const newWorker = reg.installing;
			newWorker.addEventListener('statechange', () => {
				if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
					newWorker.postMessage({ type: 'SKIP_WAITING' });
					navigator.serviceWorker.addEventListener('controllerchange', () => location.reload());
				}
			});
		});
	}).catch(e => console.warn('[SW] Registration failed:', e));
}

(function() {
	const banner = $('sw-install-banner');
	if (!banner) return;
	const needsBanner = !navigator.serviceWorker?.controller;
	if (needsBanner) banner.classList.remove('hidden');
	const hideBanner = () => {
		banner.style.transition = 'opacity 0.3s ease';
		banner.style.opacity = '0';
		setTimeout(() => banner.classList.add('hidden'), 300);
		document.documentElement.classList.add('fonts-loaded');
	};
	if (document.fonts && document.fonts.ready) {
		document.fonts.ready.then(hideBanner);
	} else {
		setTimeout(hideBanner, 3000);
	}
})();
window.addEventListener('online', syncPendingRequests);
let currentYear = new Date().getFullYear(),
	currentMonthVal = new Date().getMonth() + 1,
	ongoingRequests = {},
	payeeToCategoryMap = new Map(),
	currentTab = 'summary',
	currentRecords = [],
	currentSummary = [],
	loadedMonth = null,
	filterText = '',
	sortKey = 'date_desc';

window.addEventListener('DOMContentLoaded', () => {
	initSettings();
	updateMonthDisplay(!1);
	switchTab('summary');
    
    const setupCurrencyFormat = (inputEl) => {
        if(!inputEl) return;
        inputEl.addEventListener('input', function(e) {
            let val = e.target.value.replace(/,/g, '').replace(/[^\d]/g, '');
            if (val === '') { e.target.value = ''; return; }
            e.target.value = Number(val).toLocaleString('ja-JP');
        });
    };
    setupCurrencyFormat(document.querySelector('#expenseForm input[name="amount"]'));
    setupCurrencyFormat(document.querySelector('#editForm input[name="amount"]'));

    attachSwipeDownToClose($('editModalContent'), closeEditModal);
    attachSwipeDownToClose($('globalModalContent'), closeGlobalModal);

	const si = $('searchInput'),
		sc = $('searchClearBtn'),
		ss = $('sortSelect');
	si.addEventListener('input', e => {
		filterText = e.target.value;
		sc.classList.toggle('hidden', !filterText);
		applyFilterAndRender()
	});
	sc.addEventListener('click', () => {
		filterText = '';
		si.value = '';
		sc.classList.add('hidden');
		applyFilterAndRender();
		si.focus()
	});
	ss.addEventListener('change', e => {
		sortKey = e.target.value;
		applyFilterAndRender()
	});
	loadData('summary', getSelectedMonthStr(), !0)
});

function updateMonthDisplay(l = !0) {
	const d = $('currentMonthDisplay');
	d.textContent = `${currentYear}.${String(currentMonthVal).padStart(2,'0')}`;
	d.classList.remove('animate-bounce-subtle');
	void d.offsetWidth;
	d.classList.add('animate-bounce-subtle');
	$('main-container').scrollTop = 0;
	if (l && currentTab !== 'register') loadData(currentTab, getSelectedMonthStr(), !0)
}

function getSelectedMonthStr() {
	return `${currentYear}.${String(currentMonthVal).padStart(2,'0')}`
}
$('prevMonthBtn').addEventListener('click', () => {
	currentMonthVal--;
	if (currentMonthVal < 1) {
		currentMonthVal = 12;
		currentYear--
	}
	updateMonthDisplay()
});
$('nextMonthBtn').addEventListener('click', () => {
	currentMonthVal++;
	if (currentMonthVal > 12) {
		currentMonthVal = 1;
		currentYear++
	}
	updateMonthDisplay()
});

function switchTab(t) {
	currentTab = t;
	const h = $('main-header');
	t === 'register' ? h.classList.add('hidden') : h.classList.remove('hidden');
	$$('.nav-item').forEach(b => {
		const a = b.id === `nav-${t}`;
		if (b.id === 'nav-register') return;
		b.classList.toggle('text-primary-600', a);
		b.classList.toggle('dark:text-primary-400', a);
		b.classList.toggle('text-gray-400', !a)
	});
	$$('.page-section').forEach(s => s.classList.add('hidden'));
	$('page-' + t).classList.remove('hidden');
	if (t === 'register') {
		showLoading(!1);
		const d = document.querySelector('#expenseForm input[name="date"]');
		let ms;
		const now = new Date();
		d.value = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;
		ms = `${now.getFullYear()}.${String(now.getMonth()+1).padStart(2,'0')}`;
		updateCategoryOptions(ms)
	} else {
		if (loadedMonth === getSelectedMonthStr()) {
			if (t === 'summary') renderSummary(currentSummary);
			if (t === 'details') applyFilterAndRender()
		} else loadData(t, getSelectedMonthStr(), !0)
	}
}

function triggerBackgroundFetch(by, bm) {
	let m = bm,
		y = by;
	for (let i = 0; i < 3; i++) {
		m--;
		if (m < 1) {
			m = 12;
			y--
		}
		loadData('background', `${y}.${String(m).padStart(2,'0')}`, !1)
	}
}

function loadData(v, m, sl = !0, fr = !1) {
	const k = `data_${m}`,
		cd = sessionStorage.getItem(k);

	if (!fr && cd) {
		const d = JSON.parse(cd);
		const hasLegacyData = d.records && d.records.length > 0 && !d.records[0].hasOwnProperty('id');
		if (hasLegacyData) {
			sessionStorage.removeItem(k)
		} else {
			if (!d.month) d.month = m;
			processData(d);
			if (sl) showLoading(!1);
			if (v !== 'background') _backgroundRefresh(m);
			return
		}
	}

	if (v !== 'background' && m === getSelectedMonthStr()) {
		const now = new Date();
		const realMonth = `${now.getFullYear()}.${String(now.getMonth()+1).padStart(2,'0')}`;
		if (m === realMonth) {
			if (sl) showLoading(!0);
			fetch('cache_manager.php')
				.then(r => r.json())
				.then(d => {
					if (d && d.status !== 'empty' && d.status !== 'error' && !d.error) {
						if (!d.month) d.month = m;
						if (d.month === getSelectedMonthStr()) {
							processData(d, !1);
							if (sl) showLoading(!1);
							sessionStorage.setItem(k, JSON.stringify(d));
							_backgroundRefresh(m);
							return
						}
					}
					performGasFetch(v, m, sl, fr)
				})
				.catch(() => performGasFetch(v, m, sl, fr));
			return
		}
	}

	performGasFetch(v, m, sl, fr)
}

function _backgroundRefresh(m) {
	const k = `data_${m}`;
	fetch(`api.php?action=load&sheet=${m}&t=${Date.now()}`)
		.then(r => r.json())
		.then(d => {
			if (d && !d.error && d.status !== 'error') {
				if (!d.month) d.month = m;
				sessionStorage.setItem(k, JSON.stringify(d));
				if (d.month === getSelectedMonthStr()) processData(d, !1)
			}
		})
		.catch(() => {})
}

function performGasFetch(v, m, sl, fr) {
	const k = `data_${m}`,
		cd = sessionStorage.getItem(k);
	const pd = d => {
		if (v !== 'background' && d.month === getSelectedMonthStr()) processData(d);
		if (v !== 'background' && !d.error && d.status !== 'error') {
			const [y, mm] = m.split('.').map(Number);
			if (window.requestIdleCallback) requestIdleCallback(() => triggerBackgroundFetch(y, mm));
			else setTimeout(() => triggerBackgroundFetch(y, mm), 1000)
		}
	};
	if (!fr && cd) {
		const d = JSON.parse(cd);
		if (!d.month) d.month = m;
		pd(d);
		if (sl) showLoading(!1);
		return
	}
	if (sl) showLoading(!0);
	if (fr && ongoingRequests[m]) delete ongoingRequests[m];
	if (ongoingRequests[m]) {
		ongoingRequests[m].then(pd).finally(() => {
			if (sl && m === getSelectedMonthStr()) showLoading(!1)
		});
		return
	}
	const fp = fetch(`api.php?action=load&sheet=${m}&t=${Date.now()}`).then(r => r.json()).then(d => {
		if (d && typeof d === 'object' && !d.month) d.month = m;
		if (d.status !== 'error') sessionStorage.setItem(k, JSON.stringify(d));
		pd(d);
		return d
	}).catch(e => {
		if (m === getSelectedMonthStr() && sl) showNotification("通信エラー", "bg-red-500")
	}).finally(() => {
		delete ongoingRequests[m];
		if (sl && m === getSelectedMonthStr()) showLoading(!1)
	});
	ongoingRequests[m] = fp
}

function processData(d, tf = !0) {
	if (d.month && d.month !== getSelectedMonthStr()) return;
	if (d.status === 'error') return;
	currentRecords = (d.records || []).map((r, i) => ({
		...r,
		_index: i
	}));
	
	currentSummary = d.summary || [];
	loadedMonth = d.month;
	buildSuggestionMap(currentRecords);
	renderSummary(currentSummary);
	applyFilterAndRender()
}

function updateCategoryOptions(ms) {
	const sel = $('categorySelect');
	const editSel = $('editCategorySelect');
	const def = [...APP_CATEGORIES, 'カスタム'];
    
	const updateSelect = (selectEl) => {
		const cv = selectEl.value;
		selectEl.innerHTML = '';
		def.forEach(c => {
			const o = document.createElement('option');
			o.value = c;
			o.textContent = c;
			selectEl.appendChild(o)
		});
        
        const customCategoriesFound = new Set();
        for (let i = 0; i < sessionStorage.length; i++) {
            const key = sessionStorage.key(i);
            if (key.startsWith('data_')) {
                try {
                    const d = JSON.parse(sessionStorage.getItem(key));
                    const s = d.summary || [];
                    s.forEach(item => {
                        const c = item.category;
                        if (c !== '合計' && !def.includes(c)) {
                            customCategoriesFound.add(c);
                        }
                    });
                } catch (e) {}
            }
        }
        
        customCategoriesFound.forEach(c => {
            const o = document.createElement('option');
            o.value = c;
            o.textContent = c;
            selectEl.insertBefore(o, selectEl.lastElementChild);
        });
        
		if ([...selectEl.options].some(o => o.value === cv)) selectEl.value = cv;
		else selectEl.value = APP_CATEGORIES.length > 0 ? APP_CATEGORIES[0] : 'カスタム';
	};
    
	updateSelect(sel);
	if (editSel) updateSelect(editSel);
	$('customCategory').classList.toggle('hidden', sel.value !== 'カスタム');
	if (editSel) $('editCustomCategory').classList.toggle('hidden', editSel.value !== 'カスタム');
}

function applyFilterAndRender() {
	let f = [...currentRecords];
	if (filterText) {
		const l = filterText.toLowerCase();
		f = f.filter(i => (i.payee || '').toLowerCase().includes(l) || (i.category || '').toLowerCase().includes(l) || (i.amount || '').toString().includes(l))
	}
	f.sort((a, b) => {
		const da = getSafeDate(a.date),
			db = getSafeDate(b.date);
		if (sortKey === 'date_desc') {
			const diff = db - da;
			return diff === 0 ? b._index - a._index : diff
		}
		if (sortKey === 'date_asc') {
			const diff = da - db;
			return diff === 0 ? a._index - b._index : diff
		}
		if (sortKey === 'amount_desc') return Number(b.amount) - Number(a.amount);
		if (sortKey === 'amount_asc') return Number(a.amount) - Number(b.amount);
		return 0
	});
	renderDetails(f)
}

function renderSummary(d) {
	const c = $('summaryContainer'),
		e = $('summaryEmpty');
	c.innerHTML = '';
	if (!d || d.length === 0) {
		c.classList.add('hidden');
		e.classList.remove('hidden');
		return
	}
	c.classList.remove('hidden');
	e.classList.add('hidden');
	d.forEach((i, x) => {
		const diff = Number(i.difference),
			o = diff < 0,
			ic = getCategoryIcon(i.category),
			j = encodeURIComponent(JSON.stringify(i)),
			el = document.createElement('div');
		el.style.animationDelay = `${x*50}ms`;
		el.className = "bg-white dark:bg-gray-800 rounded-2xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col justify-between h-full animate-slide-up opacity-0 hover:shadow-md active:scale-95 transition-all cursor-pointer";
		el.setAttribute('onclick', `handleCategoryClick('${j}')`);
		el.innerHTML = `<div class="flex items-center gap-2 mb-3"><div class="w-8 h-8 rounded-lg bg-gray-50 dark:bg-gray-700 flex items-center justify-center text-gray-500 dark:text-gray-300 flex-shrink-0"><span class="material-symbols-rounded text-xl" style="font-size: 1.25rem;">${ic}</span></div><h3 class="font-bold text-xs text-gray-800 dark:text-gray-100 truncate">${escapeHTML(i.category)}</h3></div><div><div class="text-sm font-bold text-gray-600 dark:text-gray-400 leading-none">¥${Number(i.total).toLocaleString()}</div><div class="flex justify-between items-center mt-2 pt-2 border-t border-gray-50 dark:border-gray-700/50"><span class="text-[9px] text-gray-400 font-medium">予算差</span><span class="text-lg font-black ${o?'text-red-500':'text-green-500'}">${o?'':'+'}${diff.toLocaleString()}</span></div></div>`;
		c.appendChild(el)
	})
}

function renderDetails(d) {
	const c = $('detailsContainer'),
		e = $('detailsEmpty');
	c.innerHTML = '';
    c.classList.remove('hidden');
    
	if (d.length === 0) {
		e.classList.remove('hidden');
        c.classList.add('hidden');
		return
	}
	e.classList.add('hidden');
    
	const lw = document.createElement('div');
	lw.className = "bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden animate-slide-up";
	c.appendChild(lw);
	let ld = null;
	d.forEach((i, x) => {
		const doj = getSafeDate(i.date);
		const jstDateFormatter = new Intl.DateTimeFormat('ja-JP', {
			month: 'numeric',
			day: 'numeric',
			weekday: 'short',
			timeZone: 'Asia/Tokyo'
		});
		const ds = jstDateFormatter.format(doj);
		const ind = ds !== ld;
		ld = ds;
		const j = encodeURIComponent(JSON.stringify(i));

		const w = new Intl.DateTimeFormat('en-US', { weekday: 'short', timeZone: 'Asia/Tokyo' }).format(doj).toUpperCase();

		const dayNum = new Intl.DateTimeFormat('en-US', { day: 'numeric', timeZone: 'Asia/Tokyo' }).format(doj);
		const recordMonth = parseInt(new Intl.DateTimeFormat('en-US', { month: 'numeric', timeZone: 'Asia/Tokyo' }).format(doj));

		let displayDayStr = dayNum;
		let displayDayClass = 'text-sm';

		if (recordMonth !== currentMonthVal) {
			displayDayStr = `${recordMonth}/${dayNum}`;
			displayDayClass = 'text-[10px] tracking-tighter';
		}
		
		let wc = "text-gray-400";
		if (w === "SUN") wc = "text-red-500";
		else if (w === "SAT") wc = "text-blue-500";
        
        const safePayee = escapeHTML(i.payee || '使途不明');
        const safeCategory = escapeHTML(i.category);
        const safeNote = escapeHTML(i.note || '');

		const el = document.createElement('div');
		el.className = `flex group ${x!==d.length-1?'border-b border-gray-50 dark:border-gray-700':''} hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors cursor-pointer active:bg-gray-100 items-center`;
		el.setAttribute('onclick', `handleRecordClick('${j}')`);
		el.innerHTML = `<div class="w-10 flex-shrink-0 flex items-center justify-center bg-gray-50/30 dark:bg-gray-800/20 border-r border-gray-50 dark:border-gray-700 py-2 self-stretch">${ind?`<div class="flex flex-col items-center justify-center leading-none"><span class="text-[9px] font-bold ${wc} opacity-80 uppercase mb-0.5">${w}</span><span class="${displayDayClass} font-black text-gray-700 dark:text-gray-200">${displayDayStr}</span></div>`:''}</div><div class="flex-1 flex items-center gap-2 p-2 min-w-0"><div class="w-8 h-8 rounded-full bg-gray-50 dark:bg-gray-700 flex items-center justify-center text-gray-400 flex-shrink-0"><span class="material-symbols-rounded text-lg" style="font-size: 1.15rem;">${getCategoryIcon(i.category)}</span></div><div class="min-w-0 flex-1 flex flex-col justify-center gap-0.5"><span class="truncate text-xs font-bold text-gray-800 dark:text-gray-100 leading-tight">${safePayee}</span><div class="flex items-center gap-1.5"><span class="text-[9px] text-gray-500 font-bold tracking-tight bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">${safeCategory}</span>${i.note?`<span class="truncate text-[9px] text-gray-300 dark:text-gray-500 max-w-[60px]">• ${safeNote}</span>`:''}</div></div><div class="text-right pl-2"><span class="text-base font-black text-gray-900 dark:text-white block">¥${Number(i.amount).toLocaleString()}</span></div></div>`;
		lw.appendChild(el)
	})
}

function showLoading(s) {
	if (currentTab === 'register') {
		const e = $('loading');
		if (s) {
			const sp = $('loading-spinner'),
				n = sp.cloneNode(!0);
			sp.parentNode.replaceChild(n, sp);
			e.style.display = 'flex';
			requestAnimationFrame(() => e.classList.remove('opacity-0'));
		} else {
			e.classList.add('opacity-0');
			setTimeout(() => e.style.display = 'none', 300);
		}
		return;
	}

	const summarySkeleton = $('summarySkeleton');
	const detailsSkeleton = $('detailsSkeleton');

	if (s) {
		if (currentTab === 'summary') {
			$('summaryContainer').classList.add('hidden');
			$('summaryEmpty').classList.add('hidden');
			summarySkeleton.classList.remove('hidden');
		} else if (currentTab === 'details') {
			$('detailsContainer').classList.add('hidden');
			$('detailsEmpty').classList.add('hidden');
			detailsSkeleton.classList.remove('hidden');
		}
	} else {
		summarySkeleton.classList.add('hidden');
		detailsSkeleton.classList.add('hidden');
	}
}

function buildSuggestionMap(r) {
	payeeToCategoryMap.clear();
	r.forEach(i => {
		if (i.payee && i.category) payeeToCategoryMap.set(i.payee, i.category)
	});
	const dl = $('payee-suggestions');
	dl.innerHTML = '';
	[...new Set(r.map(i => i.payee))].forEach(p => {
		const o = document.createElement('option');
		o.value = p;
		dl.appendChild(o)
	})
}
const form = $('expenseForm'),
	categorySelect = $('categorySelect'),
	customCategoryInput = $('customCategory'),
	payeeInput = document.querySelector('#expenseForm input[name="payee"]');
const dateInput = document.querySelector('#expenseForm input[name="date"]');
dateInput.addEventListener('change', e => {
	if (e.target.value) {
		const p = e.target.value.split('-');
		updateCategoryOptions(`${p[0]}.${p[1]}`)
	}
});
payeeInput.addEventListener('input', e => {
	const c = payeeToCategoryMap.get(e.target.value);
	if (c) {
		if ([...categorySelect.options].some(o => o.value === c)) categorySelect.value = c;
		else {
			categorySelect.value = 'カスタム';
			customCategoryInput.value = c;
			customCategoryInput.classList.remove('hidden')
		}
	}
});
categorySelect.addEventListener("change", () => {
	customCategoryInput.classList.toggle('hidden', categorySelect.value !== "カスタム")
});
async function syncCache(action, data) {
	if (!action) return;
	try {
		await fetch('cache_manager.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json'
			},
			body: JSON.stringify({
				action: action,
				...data
			})
		})
	} catch (e) {
		console.log('Cache sync error', e)
	}
}
form.addEventListener("submit", async function(e) {
	e.preventDefault();
	const b = $('submitBtn'),
		o = b.innerHTML;
	b.disabled = !0;
	b.innerHTML = '<div class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>';
	const fd = new FormData(form),
        amountStr = fd.get("amount").replace(/,/g, ''),
		d = {
			date: fd.get("date"),
			payee: fd.get("payee"),
			category: fd.get("category") === "カスタム" ? fd.get("customCategory") : fd.get("category"),
			amount: Number(amountStr),
			note: fd.get("note")
		},
		s = d.date.split('-').slice(0, 2).join('.');
	try {
		const res = await fetch(`api.php?action=save&sheet=${s}`, {
				method: "POST",
				body: JSON.stringify(d)
			}),
			r = await res.json();
		if (r.status === 'error') {
			showNotification(r.message || 'エラーが発生しました', 'bg-red-500')
		} else {
			showNotification("記録しました", "bg-green-500");
			if (s === getSelectedMonthStr()) {
				fetch(`cache_manager.php?update=true`).catch(() => {})
			}
			form.reset();
			const t = new Date();
			form.date.value = `${t.getFullYear()}-${String(t.getMonth()+1).padStart(2,'0')}-${String(t.getDate()).padStart(2,'0')}`;
			const ms = `${t.getFullYear()}.${String(t.getMonth()+1).padStart(2,'0')}`;
			updateCategoryOptions(ms);
			if (s === getSelectedMonthStr()) loadData(currentTab, s, !1, !0)
		}
	} catch (err) {
		showNotification("エラーが発生しました", "bg-red-500")
	} finally {
		b.disabled = !1;
		b.innerHTML = o
	}
});
const editModal = $('editModal'),
	editModalContent = $('editModalContent');
const editForm = $('editForm'),
	editCategorySelect = $('editCategorySelect'),
	editCustomCategory = $('editCustomCategory');
editCategorySelect.addEventListener("change", () => {
	editCustomCategory.classList.toggle('hidden', editCategorySelect.value !== "カスタム")
});

function openEditModal(j) {
	closeGlobalModal();
	const i = JSON.parse(decodeURIComponent(j));
	editForm.id.value = i.id;

	const dateObj = getSafeDate(i.date);
	const jstShiftedDate = new Date(dateObj.getTime() + 9 * 60 * 60 * 1000);
	const localDateStr = jstShiftedDate.toISOString().split('T')[0];

	editForm.date.value = localDateStr;
	editForm.original_date.value = localDateStr;
    const [yStr, mStr] = localDateStr.split('-');
    const lastDay = new Date(yStr, mStr, 0).getDate();
    editForm.date.min = `${yStr}-${mStr}-01`;
    editForm.date.max = `${yStr}-${mStr}-${String(lastDay).padStart(2, '0')}`;
	editForm.amount.value = Number(i.amount).toLocaleString('ja-JP');
	editForm.payee.value = i.payee;
	editForm.note.value = i.note || '';
	const def = [...APP_CATEGORIES, 'カスタム'];
	if (def.includes(i.category)) {
		editCategorySelect.value = i.category;
		editCustomCategory.classList.add('hidden')
	} else {
		if (![...editCategorySelect.options].some(o => o.value === i.category)) {
			const o = document.createElement('option');
			o.value = i.category;
			o.textContent = i.category;
			editCategorySelect.insertBefore(o, editCategorySelect.lastElementChild)
		}
		editCategorySelect.value = i.category;
		if (editCategorySelect.value !== i.category) {
			editCategorySelect.value = 'カスタム';
			editCustomCategory.value = i.category;
			editCustomCategory.classList.remove('hidden')
		}
	}
	editModal.classList.remove('hidden');
	requestAnimationFrame(() => {
        editModal.classList.remove('opacity-0');
        editModal.classList.add('opacity-100');
		editModalContent.classList.remove('translate-y-full', 'opacity-0');
		editModalContent.classList.add('translate-y-0', 'opacity-100')
	})
}

function closeEditModal() {
    editModal.classList.remove('opacity-100');
    editModal.classList.add('opacity-0');
	editModalContent.classList.remove('translate-y-0', 'opacity-100');
	editModalContent.classList.add('translate-y-full', 'opacity-0');
	setTimeout(() => editModal.classList.add('hidden'), 300)
}
editForm.addEventListener("submit", async function(e) {
	e.preventDefault();
	const btn = $('editSubmitBtn');
	const originalBtnContent = btn.innerHTML;
	btn.disabled = !0;
	btn.innerHTML = '<div class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>';
	const fd = new FormData(editForm);
	const originalDateStr = fd.get("original_date");
	const newDateStr = fd.get("date");
	const originalMonth = originalDateStr.substring(0, 7);
	const newMonth = newDateStr.substring(0, 7);
	if (originalMonth !== newMonth) {
		showNotification("月をまたぐ変更はできません", "bg-red-500");
		btn.disabled = !1;
		btn.innerHTML = originalBtnContent;
		return
	}
	const categoryVal = fd.get("category") === "カスタム" ? fd.get("customCategory") : fd.get("category");
    const amountStr = fd.get("amount").replace(/,/g, '');
	const data = {
		action: 'update',
		id: fd.get("id"),
		date: newDateStr,
		payee: fd.get("payee"),
		category: categoryVal,
		amount: Number(amountStr),
		note: fd.get("note")
	};
	const updateRecord = {
		id: data.id,
		date: data.date,
		payee: data.payee,
		category: data.category,
		amount: data.amount,
		note: data.note
	};
	const sheetName = originalMonth.replace('-', '.');
	try {
		const res = await fetch(`api.php?action=save&sheet=${sheetName}`, {
			method: "POST",
			body: JSON.stringify(data)
		});
		const r = await res.json();
		if (r.status === 'error') {
			showNotification(r.message || '更新エラーが発生しました', 'bg-red-500')
		} else {
			showNotification("更新しました", "bg-green-500");
			if (sheetName === getSelectedMonthStr()) {
				syncCache('update', {
					record: updateRecord
				})
			}
			closeEditModal();
			if (sheetName === getSelectedMonthStr()) {
				loadData(currentTab, sheetName, !1, !0)
			}
		}
	} catch (err) {
		showNotification("通信エラーが発生しました", "bg-red-500")
	} finally {
		btn.disabled = !1;
		btn.innerHTML = originalBtnContent
	}
});
window.deleteRecord = function(jsonStr) {
	const item = JSON.parse(decodeURIComponent(jsonStr));
	openConfirmModal('削除の確認', 'この記録を削除しますか？', async function() {
		const dateStr = item.date.substring(0, 10);
		const sheetName = dateStr.substring(0, 7).replace('-', '.');
		const data = {
			action: 'delete',
			id: item.id
		};
		try {
			const res = await fetch(`api.php?action=save&sheet=${sheetName}`, {
				method: "POST",
				body: JSON.stringify(data)
			});
			const r = await res.json();
			if (r.status === 'error') {
				showNotification(r.message || '削除エラーが発生しました', 'bg-red-500')
			} else {
				showNotification("削除しました", "bg-gray-500");
				if (sheetName === getSelectedMonthStr()) {
					syncCache('delete', {
						id: item.id
					})
				}
				closeGlobalModal();
				if (sheetName === getSelectedMonthStr()) {
					loadData(currentTab, sheetName, !1, !0)
				}
			}
		} catch (err) {
			showNotification("通信エラーが発生しました", "bg-red-500")
		}
	})
};
function showNotification(m, c) {
	const a = $('notificationArea'),
		n = document.createElement("div");
	n.className = `${c} text-white px-4 py-3 rounded-2xl shadow-xl flex items-center justify-between text-sm font-bold pointer-events-auto transform transition-all duration-300 translate-y-[-100%] opacity-0`;
	n.innerHTML = `<span>${m}</span><button class="ml-3 opacity-70"><span class="material-symbols-rounded text-sm" style="font-size: 1rem;">close</span></button>`;
	a.appendChild(n);
	requestAnimationFrame(() => n.classList.remove('translate-y-[-100%]', 'opacity-0'));
	setTimeout(() => {
		n.classList.add('opacity-0', 'translate-y-[-10px]');
		setTimeout(() => n.remove(), 300)
	}, 3000)
}

async function checkUpdate(isManual = false) {
    if (isManual) {
        const btn = document.querySelector('button[onclick="checkUpdate(true)"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<div class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>';
        }
        closeSettingsModal();
    }
    
    try {
        const url = isManual ? 'updater.php?action=check&force=1' : 'updater.php?action=check';
        const res = await fetch(url);
        const data = await res.json();
        
        if (data.update_available) {
            openConfirmModal(
                'アップデート通知',
                `最新バージョン (${data.latest_version}) が利用可能です。\n更新しますか？\n※更新中はメンテナンス画面に切り替わります。`,
                async () => {
                    showLoading(true);
                    try {
                        const upRes = await fetch('updater.php?action=execute', { method: 'POST' });
                        const upData = await upRes.json();
                        if (upData.success) {
                            showNotification("アップデート完了しました。再読み込みします。", "bg-green-500");
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification("アップデート失敗: " + upData.error, "bg-red-500");
                            showLoading(false);
                        }
                    } catch (e) {
                        showNotification("通信エラーが発生しました", "bg-red-500");
                        showLoading(false);
                    }
                }
            );
        } else {
            if (isManual) {
                showNotification("現在最新バージョンです", "bg-gray-500");
            }
        }
    } catch (e) {
        console.log('Update check skipped or failed.');
        if (isManual) {
            showNotification("アップデートの確認に失敗しました", "bg-red-500");
        }
    } finally {
        if (isManual) {
            const btn = document.querySelector('button[onclick="checkUpdate(true)"]');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<span class="material-symbols-rounded text-lg" style="font-size: 1.2rem;">update</span>アップデートを確認';
            }
        }
    }
}

if (navigator.onLine) {
    setTimeout(() => checkUpdate(false), 3000);
}

</script>
</body>
</html>
<?php 
else: 
    $p = [
        'client_id' => CLIENT_ID,
        'redirect_uri' => REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'identify',
        'state' => $_SESSION['oauth2state']
    ];
    $u = 'https://discord.com/api/oauth2/authorize?' . http_build_query($p);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ログイン</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=LINE+Seed+JP:wght@400;700&display=swap" rel="stylesheet">
  <style>body{font-family:'LINE Seed JP',sans-serif}</style>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
  <div class="text-center p-8 max-w-sm w-full bg-gray-800 rounded-2xl shadow-2xl border border-gray-700">
    <div class="inline-flex items-center justify-center w-16 h-16 bg-[#5865F2]/10 text-[#5865F2] rounded-full mb-4 border border-[#5865F2]/20">
      <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 127.14 96.36">
        <path d="M107.7,8.07A105.15,105.15,0,0,0,77.26,0a77.19,77.19,0,0,0-3.3,6.83A96.67,96.67,0,0,0,53.22,6.83,77.19,77.19,0,0,0,49.88,0,105.15,105.15,0,0,0,19.44,8.07C3.66,31.58-1.86,54.65,1,77.53A105.73,105.73,0,0,0,32,96.36a77.7,77.7,0,0,0,6.63-10.85,68.43,68.43,0,0,1-10.45-5c.87-.64,1.72-1.31,2.53-2a75.42,75.42,0,0,0,72.76,0c.81.71,1.66,1.38,2.53,2a68.51,68.51,0,0,1-10.45,5,78.27,78.27,0,0,0,6.63,10.85,105.73,105.73,0,0,0,31-18.83C129,54.65,123.48,31.58,107.7,8.07ZM42.45,65.69C36.18,65.69,31,60,31,53S36.18,40.36,42.45,40.36,53.86,46,53.86,53,48.72,65.69,42.45,65.69Zm42.24,0C78.41,65.69,73.24,60,73.24,53S78.41,40.36,84.69,40.36,96.1,46,96.1,53,91,65.69,84.69,65.69Z"/>
      </svg>
    </div>
    <h1 class="text-2xl font-bold mb-2">認証が必要です</h1>
    <p class="text-sm text-gray-400 mb-6 leading-relaxed">このアプリは許可されたユーザーのみ利用ができます</p>
    <a href="<?php echo htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>" class="block w-full bg-[#5865F2] hover:bg-[#4752C4] text-white font-bold py-3 px-4 rounded-xl transition-colors shadow-lg shadow-[#5865F2]/20">Discordでログイン</a>
  </div>
</body>
</html>
<?php endif; ?>