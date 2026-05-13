<?php
declare(strict_types=1);

function zarechie_send_telegram(array $lead): bool
{
    $config = zarechie_config()['telegram'];
    if (!$config['enabled'] || $config['bot_token'] === '' || $config['chat_id'] === '') {
        return false;
    }

    $text = '<b>Новая заявка: Заречье</b>' . "\n"
        . 'Имя: ' . htmlspecialchars($lead['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
        . 'Телефон: ' . htmlspecialchars($lead['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
        . 'Авто: ' . htmlspecialchars($lead['car'] ?: 'не указано', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
        . 'Тема: ' . htmlspecialchars($lead['service'] ?: 'не выбрана', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n\n"
        . htmlspecialchars($lead['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $url = 'https://api.telegram.org/bot' . rawurlencode((string) $config['bot_token']) . '/sendMessage';
    $payload = [
        'chat_id' => (string) $config['chat_id'],
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ];

    return zarechie_http_post_form($url, $payload);
}

function zarechie_http_post_form(string $url, array $payload): bool
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 7,
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($status >= 200 && $status < 300) {
            return true;
        }

        zarechie_log_error('Form POST failed.', ['url' => $url, 'status' => $status, 'error' => $error]);
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($payload),
            'timeout' => 7,
        ],
    ]);

    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}
