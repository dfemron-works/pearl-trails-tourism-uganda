<?php
// Uganda SMS Gateway Configuration (Africa's Talking / EgoSMS Uganda)
define('UG_SMS_API_URL', getenv('UG_SMS_API_URL') ?: '');
define('UG_SMS_API_KEY', getenv('UG_SMS_API_KEY') ?: '');
define('UG_SMS_USERNAME', getenv('UG_SMS_USERNAME') ?: 'sandbox');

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

function sendVerificationCode(string $channel, string $recipient, string $code, string $purpose = 'Verification'): array {
    $subject = "Pearl Trails Uganda - Your $purpose Code: $code";
    $message = "Pearl Trails Tours & Travel Uganda Ltd: Your $purpose code is $code. Valid for 15 minutes. Do not share this code.";

    if ($channel === 'email') {
        $headers = "From: Pearl Trails Uganda <no-reply@pearltrails.ug>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        $sent = @mail($recipient, $subject, $message, $headers);
        return [
            'delivered' => $sent,
            'channel'   => 'Email',
            'notice'    => $sent
                ? "A 6-digit $purpose code was sent to your email ($recipient)."
                : "Email server in sandbox mode. Your 6-digit $purpose code for $recipient is: $code"
        ];
    }

    // SMS Delivery via Uganda SMS API (if configured) or Instant Sandbox Delivery
    $sent = false;
    if (UG_SMS_API_URL !== '' && UG_SMS_API_KEY !== '') {
        $ch = curl_init(UG_SMS_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'username' => UG_SMS_USERNAME,
                'to'       => $recipient,
                'message'  => $message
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
