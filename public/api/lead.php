<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/security-headers.php';
require_once __DIR__ . '/../../src/response.php';
require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/csrf.php';
require_once __DIR__ . '/../../src/validator.php';
require_once __DIR__ . '/../../src/rate-limit.php';
require_once __DIR__ . '/../../src/mailer.php';
require_once __DIR__ . '/../../src/telegram.php';
require_once __DIR__ . '/../../src/crm.php';
require_once __DIR__ . '/../../src/lead-storage.php';

zarechie_send_security_headers(true);
zarechie_start_session();

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        zarechie_json_response([
            'ok' => false,
            'message' => 'Метод запроса не поддерживается.',
        ], 405);
    }

    $honeypot = trim((string) ($_POST['company_site'] ?? ''));
    if ($honeypot !== '') {
        zarechie_json_response([
            'ok' => true,
            'message' => 'Заявка принята.',
        ]);
    }

    if (!zarechie_verify_csrf($_POST['csrf_token'] ?? null)) {
        zarechie_json_response([
            'ok' => false,
            'message' => 'Сессия устарела. Обновите страницу и попробуйте снова.',
        ], 419);
    }

    if (!zarechie_rate_limit_check()) {
        zarechie_json_response([
            'ok' => false,
            'message' => 'Слишком много заявок подряд. Попробуйте позже или позвоните напрямую.',
        ], 429);
    }

    $validation = zarechie_validate_lead($_POST);
    if (!$validation['valid']) {
        zarechie_json_response([
            'ok' => false,
            'message' => 'Проверьте поля формы.',
            'errors' => $validation['errors'],
        ], 422);
    }

    $lead = $validation['data'];
    $lead['id'] = bin2hex(random_bytes(8));
    $lead['created_at'] = (new DateTimeImmutable())->format(DateTimeInterface::ATOM);
    $lead['meta'] = [
        'ip_hash' => zarechie_ip_hash($_SERVER['REMOTE_ADDR'] ?? ''),
        'user_agent' => zarechie_clean_text($_SERVER['HTTP_USER_AGENT'] ?? '', 300),
        'referer' => zarechie_clean_text($_SERVER['HTTP_REFERER'] ?? '', 300),
    ];

    $stored = zarechie_store_lead($lead);
    $mailed = zarechie_send_mail($lead);
    $telegram = zarechie_send_telegram($lead);
    $crm = zarechie_send_crm($lead);

    if (!$stored && !$mailed && !$telegram && !$crm) {
        zarechie_log_error('Lead was not delivered to any channel.', ['lead_id' => $lead['id']]);
        zarechie_json_response([
            'ok' => false,
            'message' => 'Заявку не удалось отправить. Позвоните в сервис напрямую.',
        ], 500);
    }

    zarechie_json_response([
        'ok' => true,
        'message' => 'Заявка отправлена. В сервисе увидят описание и свяжутся с вами.',
    ]);
} catch (Throwable $exception) {
    zarechie_log_error('Lead endpoint failed.', [
        'error' => $exception->getMessage(),
        'type' => $exception::class,
    ]);

    zarechie_json_response([
        'ok' => false,
        'message' => 'Заявку не удалось отправить. Позвоните в сервис напрямую.',
    ], 500);
}
