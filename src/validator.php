<?php
declare(strict_types=1);

function zarechie_clean_text(?string $value, int $maxLength): string
{
    $value = (string) $value;
    $value = str_replace(["\r", "\n", "\t"], ' ', $value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    $value = trim(strip_tags($value));

    if (zarechie_strlen($value) > $maxLength) {
        $value = zarechie_substr($value, 0, $maxLength);
    }

    return $value;
}

function zarechie_clean_message(?string $value, int $maxLength): string
{
    $value = (string) $value;
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[ \t]+/u', ' ', $value) ?? '';
    $value = trim(strip_tags($value));

    if (zarechie_strlen($value) > $maxLength) {
        $value = zarechie_substr($value, 0, $maxLength);
    }

    return $value;
}

function zarechie_strlen(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

function zarechie_substr(string $value, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, $start, $length, 'UTF-8');
    }

    return substr($value, $start, $length);
}

function zarechie_phone_digits(string $phone): string
{
    return preg_replace('/\D+/', '', $phone) ?? '';
}

function zarechie_ip_hash(?string $ip): string
{
    $secret = zarechie_config()['app']['secret'] ?? 'change-this-long-random-secret';
    return hash_hmac('sha256', (string) $ip, (string) $secret);
}

function zarechie_validate_lead(array $input): array
{
    $errors = [];

    $name = zarechie_clean_text($input['name'] ?? '', 70);
    $phone = zarechie_clean_text($input['phone'] ?? '', 40);
    $car = zarechie_clean_text($input['car'] ?? '', 80);
    $service = zarechie_clean_text($input['service'] ?? '', 120);
    $contactMethod = zarechie_clean_text($input['contact_method'] ?? 'call', 30);
    $message = zarechie_clean_message($input['message'] ?? '', 1500);
    $pageUrl = zarechie_clean_text($input['page_url'] ?? '', 300);
    $utm = zarechie_clean_text($input['utm'] ?? '', 500);

    if (zarechie_strlen($name) < 2) {
        $errors['name'] = 'Укажите имя, чтобы мастер мог обратиться к вам.';
    }

    $digits = zarechie_phone_digits($phone);
    if (!preg_match('/^[0-9+\-\s()]{7,40}$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
        $errors['phone'] = 'Укажите телефон в понятном формате.';
    }

    if ($car !== '' && zarechie_strlen($car) < 2) {
        $errors['car'] = 'Укажите марку или оставьте поле пустым.';
    }

    if (zarechie_strlen($message) < 10) {
        $errors['message'] = 'Опишите проблему хотя бы в нескольких словах.';
    }

    if (!in_array($contactMethod, ['call', 'whatsapp', 'telegram'], true)) {
        $contactMethod = 'call';
    }

    if (($input['privacy_agree'] ?? '') !== '1') {
        $errors['privacy_agree'] = 'Нужно дать согласие на обработку персональных данных.';
    }

    if (($input['communication_agree'] ?? '') !== '1') {
        $errors['communication_agree'] = 'Нужно подтвердить ознакомление с Политикой обработки персональных данных.';
    }

    if ($errors !== []) {
        return ['valid' => false, 'errors' => $errors, 'data' => []];
    }

    return [
        'valid' => true,
        'errors' => [],
        'data' => [
            'name' => $name,
            'phone' => $phone,
            'phone_digits' => $digits,
            'car' => $car,
            'service' => $service,
            'contact_method' => $contactMethod,
            'message' => $message,
            'page_url' => $pageUrl,
            'utm' => $utm,
            'consents' => [
                'personal_data_processing' => true,
                'privacy_policy_read' => true,
                'accepted_at' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
            ],
        ],
    ];
}
