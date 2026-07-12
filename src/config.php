<?php
// Discord developer portalから取得して設定
define('CLIENT_ID', ''); // [OAuth2]->[Client ID]->Copy
define('CLIENT_SECRET', ''); // [OAuth2]->[Client Secret]->[Reset Secret]->Copy

// リダイレクトURLを指定
define('REDIRECT_URI', ''); // 例：https://example.com/callback.php
/*
【注意】Discord developer portalの[OAuth2]->[Redirects]に上のURLを登録してください。
*/

// GoogleAppsScriptのWebアプリURLを設定
define('GAS_API_URL_READ', ''); // 読み取り用URL
define('GAS_API_URL_WRITE', ''); // 書き込み用URL

// ホワイトリスト-許可するDiscordユーザーID
$whitelisted_users = [
];

// カテゴリー一覧
$expense_categories = [
    '雑費', '食費', '交通費', '生活用品', '学校', '通信費', '立替'
];

// カテゴリーアイコンの設定 (カテゴリー名の一部に一致する場合のアイコンを指定)
$category_icons = [
    '食' => 'restaurant',
    '交通' => 'train',
    '日用' => 'soap',
    '生活' => 'soap',
    '通信' => 'wifi',
    '学' => 'school',
    '雑' => 'receipt',
    '立替' => 'currency_exchange',
];

// 触らなくていいよ (空欄の場合は自動生成されます)
define('SECRET_KEY', '');