<?php

declare(strict_types=1);

namespace naffiq\telegram\channel;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use RuntimeException;

class Manager
{
    private ClientInterface $client;

    public function __construct(
        #[\SensitiveParameter] private string $botApiKey,
        private string|int $channelName,
        ?string $botName = null,
        ?ClientInterface $client = null,
    ) {
        if (!preg_match('/^\d+:[\w-]+$/D', $botApiKey) || trim((string) $channelName) === '') {
            throw new InvalidArgumentException('Invalid bot token or empty channel.');
        }
        $this->client = $client ?? new Client();
    }

    public function postMessage(string $message, string|array|null $attachmentPath = null, array $options = []): Response
    {
        // The original attachment argument was ignored. Accept options in its place.
        if (is_array($attachmentPath)) {
            $options = $attachmentPath + $options;
        }
        return $this->send('sendMessage', ['text' => $message] + $options);
    }

    public function postPhoto(string $photoPath, ?string $caption = null, array $options = []): Response
    {
        return $this->media('sendPhoto', 'photo', $photoPath, $caption, $options);
    }

    public function postDocument(string $document, ?string $caption = null, array $options = []): Response
    {
        return $this->media('sendDocument', 'document', $document, $caption, $options);
    }

    public function postVideo(string $video, ?string $caption = null, array $options = []): Response
    {
        return $this->media('sendVideo', 'video', $video, $caption, $options);
    }

    private function media(string $method, string $field, string $source, ?string $caption, array $options): Response
    {
        $params = [$field => $source];
        if ($caption !== null) {
            $params['caption'] = $caption;
        }

        // Only explicit local paths may trigger a file upload.
        if (preg_match('~^https?://~i', $source) || preg_match('/^[A-Za-z0-9_-]+$/D', $source)) {
            return $this->send($method, $params + $options);
        }

        if (str_contains($source, '://') || !is_file($source) || !is_readable($source)) {
            throw new InvalidArgumentException('Expected a readable local file, HTTP URL or Telegram file_id.');
        }
        $file = fopen($source, 'rb');
        if ($file === false) {
            throw new RuntimeException('Cannot open media file.');
        }
        try {
            $params[$field] = $file;
            return $this->send($method, $params + $options, $field);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
    }

    private function send(string $method, array $params, ?string $upload = null): Response
    {
        $params = ['chat_id' => $this->channelName] + $params;
        $request = ['http_errors' => false, 'allow_redirects' => false, 'timeout' => 60, 'connect_timeout' => 10];
        if ($upload === null) {
            $request['json'] = $params;
        } else {
            foreach ($params as $key => $value) {
                if ($value === null) {
                    continue;
                }
                $request['multipart'][] = [
                    'name' => (string) $key,
                    'contents' => $key === $upload || is_string($value)
                        ? $value : json_encode($value, JSON_THROW_ON_ERROR),
                ];
            }
        }

        try {
            $response = $this->client->request('POST', "https://api.telegram.org/bot{$this->botApiKey}/$method", $request);
        } catch (GuzzleException) {
            // Guzzle exceptions can include the token in the URL.
            throw new RuntimeException('Telegram request failed.');
        }
        $body = json_decode((string) $response->getBody(), false, 512, JSON_THROW_ON_ERROR);
        if (!is_bool($body->ok ?? null)) {
            throw new RuntimeException('Unexpected Telegram response.');
        }
        return new Response($body->ok, $body->result ?? null, $body->error_code ?? null,
            $body->description ?? null, $body->parameters ?? null);
    }
}
