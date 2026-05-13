<?php
declare(strict_types=1);

function zarechie_rate_limit_key(): string
{
    zarechie_start_session();

    $sessionId = session_id();
    $ipHash = zarechie_ip_hash($_SERVER['REMOTE_ADDR'] ?? '');

    return hash('sha256', $sessionId . '|' . $ipHash);
}

function zarechie_rate_limit_check(): bool
{
    $config = zarechie_config()['rate_limit'];
    $max = max(1, (int) $config['max']);
    $window = max(60, (int) $config['window']);
    $now = time();
    $key = zarechie_rate_limit_key();

    $dir = zarechie_storage_path('logs');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $file = $dir . DIRECTORY_SEPARATOR . 'rate-limit.json';
    $handle = fopen($file, 'c+');
    if ($handle === false) {
        zarechie_log_error('Cannot open rate limit storage.');
        return true;
    }

    try {
        flock($handle, LOCK_EX);
        $contents = stream_get_contents($handle);
        $state = $contents ? json_decode($contents, true) : [];
        if (!is_array($state)) {
            $state = [];
        }

        foreach ($state as $storedKey => $timestamps) {
            if (!is_array($timestamps)) {
                unset($state[$storedKey]);
                continue;
            }
            $state[$storedKey] = array_values(array_filter(
                $timestamps,
                static fn ($timestamp): bool => is_int($timestamp) && $timestamp > $now - $window
            ));
            if ($state[$storedKey] === []) {
                unset($state[$storedKey]);
            }
        }

        $attempts = $state[$key] ?? [];
        if (count($attempts) >= $max) {
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($state, JSON_UNESCAPED_SLASHES));
            return false;
        }

        $attempts[] = $now;
        $state[$key] = $attempts;

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($state, JSON_UNESCAPED_SLASHES));
        return true;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
