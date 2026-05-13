<?php
declare(strict_types=1);

function zarechie_json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function zarechie_redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}
