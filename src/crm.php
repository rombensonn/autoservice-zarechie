<?php
declare(strict_types=1);

function zarechie_send_crm(array $lead): bool
{
    $config = zarechie_config()['crm'];
    if (!$config['enabled'] || $config['webhook_url'] === '') {
        return false;
    }

    $payload = json_encode([
        'source' => 'zarechie-site',
        'lead' => $lead,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        return false;
    }

    $headers = ['Content-Type: application/json'];
    if ($config['webhook_secret'] !== '') {
        $headers[] = 'X-Webhook-Secret: ' . zarechie_header_safe((string) $config['webhook_secret']);
    }

    if (function_exists('curl_init')) {
        $ch = curl_init((string) $config['webhook_url']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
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

        zarechie_log_error('CRM webhook failed.', ['status' => $status, 'error' => $error]);
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $payload,
            'timeout' => 7,
        ],
    ]);

    $result = @file_get_contents((string) $config['webhook_url'], false, $context);
    return $result !== false;
}
