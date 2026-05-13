<?php
declare(strict_types=1);

function zarechie_store_lead(array $lead): bool
{
    if (!zarechie_config()['storage']['save_leads']) {
        return false;
    }

    $dir = zarechie_storage_path('leads');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $file = $dir . DIRECTORY_SEPARATOR . 'leads-' . date('Y-m') . '.jsonl';
    $line = json_encode($lead, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($line === false) {
        zarechie_log_error('Lead JSON encoding failed.');
        return false;
    }

    return file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
}
