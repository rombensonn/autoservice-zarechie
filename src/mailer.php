<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function zarechie_header_safe(string $value): string
{
    return str_replace(["\r", "\n"], '', $value);
}

function zarechie_format_lead_plain(array $lead): string
{
    $lines = [
        'Новая заявка с сайта автосервиса Заречье',
        '',
        'Имя: ' . $lead['name'],
        'Телефон: ' . $lead['phone'],
        'Авто: ' . ($lead['car'] ?: 'не указано'),
        'Тема: ' . ($lead['service'] ?: 'не выбрана'),
        'Способ связи: ' . $lead['contact_method'],
        '',
        'Описание:',
        $lead['message'],
        '',
        'Страница: ' . ($lead['page_url'] ?: 'не передана'),
        'UTM: ' . ($lead['utm'] ?: 'нет'),
        'Время согласия: ' . $lead['consents']['accepted_at'],
        'IP hash: ' . ($lead['meta']['ip_hash'] ?? ''),
    ];

    return implode(PHP_EOL, $lines);
}

function zarechie_send_mail(array $lead): bool
{
    $config = zarechie_config()['mail'];
    if (!$config['enabled']) {
        return false;
    }

    if (!class_exists(PHPMailer::class)) {
        zarechie_log_error('PHPMailer is not installed.');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = zarechie_header_safe((string) $config['host']);
        $mail->Port = (int) $config['port'];
        $mail->SMTPAuth = (string) $config['username'] !== '';
        $mail->Username = (string) $config['username'];
        $mail->Password = (string) $config['password'];

        if ((string) $config['encryption'] !== '') {
            $mail->SMTPSecure = (string) $config['encryption'];
        }

        $mail->setFrom(
            zarechie_header_safe((string) $config['from']),
            zarechie_header_safe((string) $config['from_name'])
        );
        $mail->addAddress(zarechie_header_safe((string) $config['to']));
        $mail->Subject = 'Заявка с сайта Заречье: ' . zarechie_header_safe($lead['phone']);

        $plain = zarechie_format_lead_plain($lead);
        $mail->Body = nl2br(htmlspecialchars($plain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $mail->AltBody = $plain;
        $mail->isHTML(true);

        return $mail->send();
    } catch (MailException $exception) {
        zarechie_log_error('Mail sending failed.', ['error' => $exception->getMessage()]);
        return false;
    }
}
