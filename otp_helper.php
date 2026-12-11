<?php
// Uganda SMS Gateway Configuration (Africa's Talking)
define('UG_SMS_API_URL', getenv('UG_SMS_API_URL') ?: '');
define('UG_SMS_API_KEY', getenv('UG_SMS_API_KEY') ?: '');
define('UG_SMS_USERNAME', getenv('UG_SMS_USERNAME') ?: 'sandbox');

// Live Gmail SMTP Configuration (Set via Railway Variables)
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'https://gmail.com');
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Pearl Trails Tours & Travel Uganda Ltd');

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

function sendGmailSmtp(string $toEmail, string $subject, string $body): bool {
    if (SMTP_USER === '' || SMTP_PASS === '') {
        return false;
    }

    $pass = str_replace(' ', '', SMTP_PASS);
    $socket = @stream_socket_client('tcp://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 10);
    if (!$socket) return false;

    $read = function () use ($socket) {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };

    $cmd = function (string $command) use ($socket, $read) {
        fwrite($socket, $command . "\r\n");
        return $read();
    };

    $read(); // Server greeting
    $cmd('EHLO pearltrails.ug');
    $startTls = $cmd('STARTTLS');
    if (!str_starts_with($startTls, '220')) {
        fclose($socket);
        return false;
    }

    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
        fclose($socket);
        return false;
    }

    $cmd('EHLO pearltrails.ug');
    $cmd('AUTH LOGIN');
    $cmd(base64_encode(SMTP_USER));
    $authResp = $cmd(base64_encode($pass));
    if (!str_starts_with($authResp, '235')) {
        fclose($socket);
        return false;
    }

    $cmd('MAIL FROM:<' . SMTP_USER . '>');
    $cmd('RCPT TO:<' . $toEmail . '>');
    $cmd('DATA');

    $headers  = "From: " . SMTP_FROM_NAME . " <" . SMTP_USER . ">\r\n";
    $headers .= "To: <" . $toEmail . ">\r\n";
    $headers .= "Subject: " . $subject . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $result = $cmd($headers . "\r\n" . $body . "\r\n.");
    $cmd('QUIT');
    fclose($socket);

    return str_starts_with($result, '250');
}

function sendVerificationCode(string $channel, string $recipient, string $code, string $purpose = 'Verification'): array {
    $subject = "Pearl Trails Uganda - Your $purpose Code: $code";
    $message = "Hello,\n\nYour Pearl Trails Tours & Travel Uganda Ltd $purpose code is: $code\n\nThis code is valid for 15 minutes. Do not share it with anyone.\n\nWarm regards,\nPearl Trails Tours & Travel Uganda Ltd\nPlot 14, Kampala-Jinja Highway, Nagojje, Mukono District";

    if ($channel === 'email') {
        $sent = sendGmailSmtp($recipient, $subject, $message);
        return [
            'delivered' => $sent,
            'channel'   => 'Email',
            'notice'    => $sent
                ? "A 6-digit $purpose code was sent to your email ($recipient). Please check your Inbox or Spam folder."
                : "Email server in sandbox mode. Your 6-digit $purpose code for $recipient is: $code"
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
