<?php

declare(strict_types=1);

use naffiq\telegram\channel\Manager;

require dirname(__DIR__) . '/vendor/autoload.php';

$title = getenv('DEMO_TITLE') ?: 'Telegram Channel PHP demo';
$notes = getenv('DEMO_NOTES') ?: 'This message was sent with naffiq/telegram-channel-php.';
$url = getenv('DEMO_URL') ?: 'https://github.com/naffiq/telegram-channel-php';
$text = trim($title) . "\n\n" . trim($notes);
// Leave room for supplementary Unicode characters and the ellipsis.
if (preg_match('/^(.{2000})./us', $text, $match)) {
    $text = $match[1] . '…';
}
$options = [
    'link_preview_options' => ['is_disabled' => true],
    'reply_markup' => ['inline_keyboard' => [[['text' => 'View on GitHub', 'url' => $url]]]],
];

if (in_array('--dry-run', $argv, true)) {
    echo $text, "\n", $url, "\n";
    exit(0);
}

$token = getenv('TELEGRAM_BOT_API_TOKEN');
$channel = getenv('TELEGRAM_CHANNEL_NAME');
if (!$token || !$channel) {
    fwrite(STDERR, "Set TELEGRAM_BOT_API_TOKEN and TELEGRAM_CHANNEL_NAME to enable publishing.\n");
    exit(1);
}

try {
    $response = (new Manager($token, $channel))->postMessage($text, $options);
    if (!$response->ok) {
        fwrite(STDERR, "Telegram rejected the post (code {$response->error_code}).\n");
        exit(1);
    }
    echo "Published message {$response->result->message_id}.\n";
} catch (Throwable) {
    fwrite(STDERR, "Publication failed. Check credentials, channel permissions and connectivity.\n");
    exit(1);
}
