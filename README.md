# Telegram Channel PHP

Publish text, photos, videos and documents using the [Telegram Bot API](https://core.telegram.org/bots/api).

## Getting started

Use PHP 8.2+ and Composer 2. Create a bot with [BotFather](https://t.me/BotFather)
and grant it permission to post messages as a channel administrator.
Set TELEGRAM_BOT_API_TOKEN and TELEGRAM_CHANNEL_NAME in the process environment.
Use @channel or a numeric channel ID. Never commit the token.

Install a published version with `composer require naffiq/telegram-channel-php`.
To try this checkout before release, run `composer install --no-dev` in the repository.

```php
require 'vendor/autoload.php';

$manager = new \naffiq\telegram\channel\Manager(
    getenv('TELEGRAM_BOT_API_TOKEN'),
    getenv('TELEGRAM_CHANNEL_NAME')
);

$response = $manager->postMessage('<b>Release available</b>', [
    'parse_mode' => 'HTML',
    'link_preview_options' => ['is_disabled' => true],
]);

if ($response->ok) {
    echo $response->result->message_id;
} else {
    echo $response->error_code, ' ', $response->description;
}

$manager->postPhoto(__DIR__ . '/tests/photo.jpeg', 'Photo', ['show_caption_above_media' => true]);
$manager->postVideo('TELEGRAM_FILE_ID', 'Recording');
$manager->postDocument('https://example.org/report.pdf', 'Report');
```

Media accepts a trusted local path, a public HTTP(S) URL or a Telegram file_id.
Prefix extensionless local names with ./ to distinguish them from IDs.
Never pass untrusted paths. Pass additional API fields as an options array.
Use PHP arrays for nested structures such as reply_markup and reply_parameters.
Only the main media file supports binary uploads.

## Migration

PHP 8.2 replaces the old PHP 5.6 target. Guzzle replaces Longman.
The constructor still accepts the unused bot name. The legacy string attachment
argument of postMessage remains ignored. Use postDocument for files.
Responses are now naffiq\telegram\channel\Response with stdClass message data.
Replace Longman entity getters with property access. Check ok even for HTTP errors.
For rate limits inspect $response->parameters->retry_after. Transport failures and
unexpected responses throw RuntimeException, invalid JSON throws JsonException
and invalid input can throw InvalidArgumentException.

## Tests and live demo

Run `composer update` then `composer test` for offline tests. The lock file
was generated on PHP 8.5. Updating selects a compatible PHPUnit on older PHP.
CI tests PHP 8.2 through 8.5 without Telegram credentials.

Preview with `php examples/demo.php --dry-run`. Run without --dry-run to
publish one real message. Export the variables listed in .env.example first.
The script does not load .env files.

For automatic announcements add TELEGRAM_BOT_API_TOKEN and TELEGRAM_CHANNEL_NAME
as GitHub Actions repository secrets. The **Telegram demo** workflow skips
publication without both secrets. Publishing a GitHub release (including a
prerelease) posts its title, a plain-text excerpt and a GitHub button.
Manual runs post a sample with a repository button. Rerunning sends another post.
Use public release notes only.
