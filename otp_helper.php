<?php
define('UG_SMS_API_URL', getenv('UG_SMS_API_URL') ?: '');
define('UG_SMS_API_KEY', getenv('UG_SMS_API_KEY') ?: '');
define('UG_SMS_USERNAME', getenv('UG_SMS_USERNAME') ?: 'sandbox');

define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: '');
define('BREVO_SENDER_EMAIL', getenv('BREVO_SENDER_EMAIL') ?: 'dfemron@gmail.com');
define('BREVO_SENDER_NAME', getenv('BREVO_SENDER_NAME') ?: 'Pearl Trails Tours & Travel Uganda Ltd');

function normalizeUgandaPhone(string $phone): string {
    $clean = preg_replace('/[^0-9+]/', '', trim($phone));
    if ($clean === '') return '';
    if (str_starts_with($clean, '07') && strlen($clean) === 10) {
        return '+256' . substr($clean, 1);
    }
    if (str_starts_with($clean, '256') && strlen($clean) === 12) {
        return '+' . $clean;
    }
    return $clean;
}

function sendBrevoEmail(string $toEmail, string $subject, string $body): array {
    if (BREVO_API_KEY === '' || BREVO_SENDER_EMAIL === '') {
        return ['ok' => false, 'reason' => 'Missing BREVO_API_KEY in Railway Variables'];
    }

    $payload = json_encode([
        'sender' => [
            'name'  => BREVO_SENDER_NAME,
            'email' => BREVO_SENDER_EMAIL
        ],
        'to' => [
            ['email' => $toEmail]
        ],
        'subject'     => $subject,
        'textContent' => $body
    ]);

    $url = 'https://' . 'https://brevo.com' . '/v3/smtp/email';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'api-key: ' . BREVO_API_KEY,
            'content-type: application/json'
        ],
        CURLOPT_TIMEOUT        => 10
    ]);

    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300 && $resp !== false) {
        return ['ok' => true, 'reason' => 'Sent'];
    }

    $decoded = json_decode((string)$resp, true);
    $errMsg = $decoded['message'] ?? ($curlErr ?: "HTTP $httpCode");
    return ['ok' => false, 'reason' => $errMsg];
}

function sendVerificationCode(string $channel, string $recipient, string $code, string $purpose = 'Verification'): array {
    $subject = "Pearl Trails Uganda - Your $purpose Code: $code";
    $message = "Hello,\n\nYour Pearl Trails Tours & Travel Uganda Ltd $purpose code is: $code\n\nThis code is valid for 15 minutes. Do not share it with anyone.\n\nWarm regards,\nPearl Trails Tours & Travel Uganda Ltd\nPlot 14, Kampala-Jinja Highway, Nagojje, Mukono District";

    if ($channel === 'email') {
        $res = sendBrevoEmail($recipient, $subject, $message);
        return [
            'delivered' => $res['ok'],
            'channel'   => 'Email',
            'notice'    => $res['ok']
                ? "A 6-digit $purpose code was sent to your email ($recipient). Please check your Inbox or Spam folder."
                : "Email sandbox fallback (" . $res['reason'] . "). Your 6-digit $purpose code for $recipient is: $code"
        ];
    }

    $sent = false;
    if (UG_SMS_API_URL !== '' && UG_SMS_API_KEY !== '') {
        $ch = curl_init(UG_SMS_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'username' => UG_SMS_USERNAME,
                'to'       => $recipient,
                'message'  => "Pearl Trails Uganda: Your $purpose code is $code. Valid for 15 mins."
            ]),
            CURLOPT_HTTPHEADER     => ['apiKey: ' . UG_SMS_API_KEY, 'Accept: application/json'],
            CURLOPT_TIMEOUT        => 8
        ]);
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $sent = ($http >= 200 && $http < 300 && $resp !== false);
    }

    return [
        'delivered' => $sent,
        'channel'   => 'SMS',
        'notice'    => $sent
            ? "A 6-digit $purpose code was sent via SMS to $recipient."
            : "SMS gateway in sandbox mode. Your 6-digit $purpose code for $recipient is: $code"
    ];
}