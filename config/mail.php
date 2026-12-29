<?php
/**
 * Email Delivery & Notification Service
 * Apex Inventory Management System — Phase 4
 * 
 * Supports SMTP (with TLS/SSL/AUTH), native mail(), and test logging.
 * Provides professional responsive HTML email templates with escaped data.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

/**
 * Retrieve Mail Configuration from .env or environment
 *
 * @return array
 */
/**
 * Retrieve Mail Configuration from database (smtp_settings) or fallback to .env
 *
 * @param bool $fresh Force reload from database
 * @return array
 */
function getMailConfig(bool $fresh = false): array {
    static $config = null;
    if ($config !== null && !$fresh) return $config;

    // Load .env if present
    $env = [];
    $envFile = dirname(__DIR__) . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($k, $v) = explode('=', $line, 2);
                $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }
    }

    $appUrl = rtrim($env['APP_URL'] ?? getenv('APP_URL') ?: 'http://127.0.0.1:8000', '/');

    // 1. Query database smtp_settings table
    $dbConfig = null;
    $pdo = getDB();
    if ($pdo) {
        try {
            $stmt = $pdo->query("
                SELECT s.*, u.name AS updater_name 
                FROM smtp_settings s 
                LEFT JOIN users u ON s.updated_by = u.id 
                ORDER BY s.id ASC LIMIT 1
            ");
            $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
            if ($row) {
                $decryptedPassword = null;
                if (!empty($row['smtp_password_encrypted'])) {
                    $decryptedPassword = decryptSmtpCredential($row['smtp_password_encrypted']);
                }

                $dbConfig = [
                    'source'            => 'database',
                    'id'                => (int)$row['id'],
                    'smtp_enabled'      => (bool)$row['smtp_enabled'],
                    'mailer'            => 'smtp',
                    'host'              => $row['smtp_host'] ?: '127.0.0.1',
                    'port'              => (int)($row['smtp_port'] ?: 587),
                    'username'          => !empty($row['smtp_username']) ? $row['smtp_username'] : null,
                    'password'          => $decryptedPassword,
                    'has_password'      => !empty($row['smtp_password_encrypted']),
                    'encryption'        => strtolower($row['encryption_type'] ?? 'tls'),
                    'from_address'      => $row['sender_email'] ?: ($env['MAIL_FROM_ADDRESS'] ?? 'noreply@apexinventory.com'),
                    'from_name'         => $row['sender_name'] ?: ($env['MAIL_FROM_NAME'] ?? 'Apex Inventory'),
                    'reply_to'          => !empty($row['reply_to_email']) ? $row['reply_to_email'] : null,
                    'last_test_status'  => $row['last_test_status'] ?? 'never_tested',
                    'last_test_message' => $row['last_test_message'] ?? null,
                    'last_tested_at'    => $row['last_tested_at'] ?? null,
                    'updated_at'        => $row['updated_at'] ?? null,
                    'updated_by'        => $row['updated_by'] ?? null,
                    'updater_name'      => $row['updater_name'] ?? null,
                    'app_url'           => $appUrl,
                    'timeout'           => 8,
                ];
            }
        } catch (Exception $e) {
            error_log("Failed to query smtp_settings: " . $e->getMessage());
        }
    }

    if ($dbConfig !== null) {
        $config = $dbConfig;
        return $config;
    }

    // 2. Fallback to .env configuration
    $config = [
        'source'       => 'env',
        'id'           => 0,
        'smtp_enabled' => true,
        'mailer'       => $env['MAIL_MAILER'] ?? getenv('MAIL_MAILER') ?: 'smtp',
        'host'         => $env['MAIL_HOST'] ?? getenv('MAIL_HOST') ?: '127.0.0.1',
        'port'         => (int)($env['MAIL_PORT'] ?? getenv('MAIL_PORT') ?: 1025),
        'username'     => $env['MAIL_USERNAME'] ?? getenv('MAIL_USERNAME') ?: null,
        'password'     => $env['MAIL_PASSWORD'] ?? getenv('MAIL_PASSWORD') ?: null,
        'has_password' => !empty($env['MAIL_PASSWORD']),
        'encryption'   => strtolower($env['MAIL_ENCRYPTION'] ?? getenv('MAIL_ENCRYPTION') ?: ''),
        'from_address' => $env['MAIL_FROM_ADDRESS'] ?? getenv('MAIL_FROM_ADDRESS') ?: 'noreply@apexinventory.com',
        'from_name'    => $env['MAIL_FROM_NAME'] ?? getenv('MAIL_FROM_NAME') ?: 'Apex Inventory',
        'reply_to'     => null,
        'last_test_status' => 'never_tested',
        'last_test_message' => null,
        'last_tested_at' => null,
        'updated_at'   => null,
        'updated_by'   => null,
        'updater_name' => null,
        'app_url'      => $appUrl,
        'timeout'      => 8,
    ];

    if ($config['username'] === 'null' || $config['username'] === '') $config['username'] = null;
    if ($config['password'] === 'null' || $config['password'] === '') $config['password'] = null;
    if ($config['encryption'] === 'null' || $config['encryption'] === 'none') $config['encryption'] = '';

    return $config;
}

/**
 * Get Trusted Base Application URL for links
 *
 * @return string
 */
function getTrustedBaseUrl(): string {
    $cfg = getMailConfig();
    if (!empty($cfg['app_url'])) {
        return $cfg['app_url'];
    }
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8000';
    return "{$proto}://{$host}";
}

/**
 * Send an email via configured transport
 *
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $htmlBody HTML content
 * @param array $headers Additional headers
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendEmail(string $to, string $subject, string $htmlBody, array $headers = []): array {
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => "Invalid recipient email address: {$to}"];
    }

    $config = getMailConfig(true); // Always inspect current DB state

    // Check if email service is disabled by administrator
    if (isset($config['smtp_enabled']) && !$config['smtp_enabled']) {
        return [
            'success'  => false,
            'disabled' => true,
            'error'    => 'Email service is currently disabled in system settings. Please contact your administrator.'
        ];
    }

    $mailer = $config['mailer'];

    // 1. Log / Test Mode
    if ($mailer === 'log' || $mailer === 'test') {
        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = is_dir($logDir) ? $logDir . '/mail.log' : sys_get_temp_dir() . '/apex_mail.log';
        $logEntry = sprintf(
            "[%s] MAIL SENT (TEST/LOG MODE)\nTo: %s\nSubject: %s\n---\n%s\n=========================================\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            strip_tags($htmlBody)
        );
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return ['success' => true, 'error' => null, 'mode' => 'log'];
    }

    // 2. Native PHP mail() mode
    if ($mailer === 'mail') {
        $fromName = $config['from_name'];
        $fromEmail = $config['from_address'];
        $defaultHeaders = [
            'MIME-Version' => '1.0',
            'Content-type' => 'text/html; charset=UTF-8',
            'From' => "{$fromName} <{$fromEmail}>",
            'Reply-To' => !empty($config['reply_to']) ? $config['reply_to'] : $fromEmail,
            'X-Mailer' => 'ApexInventory-PHP/' . phpversion()
        ];
        $allHeaders = array_merge($defaultHeaders, $headers);
        $headerStr = '';
        foreach ($allHeaders as $k => $v) {
            $headerStr .= "{$k}: {$v}\r\n";
        }
        $sent = @mail($to, $subject, $htmlBody, trim($headerStr));
        if ($sent) {
            return ['success' => true, 'error' => null];
        } else {
            return ['success' => false, 'error' => 'Native PHP mail() function returned false.'];
        }
    }

    // 3. SMTP Socket Transport
    $smtpRes = sendSmtpEmail($to, $subject, $htmlBody, $config, $headers);
    if (!$smtpRes['success'] && ($config['host'] === '127.0.0.1' || $config['host'] === 'localhost') && empty($config['password'])) {
        // Fallback for local development when unauthenticated local collector is not listening
        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = is_dir($logDir) ? $logDir . '/mail.log' : sys_get_temp_dir() . '/apex_mail.log';
        $logEntry = sprintf(
            "[%s] MAIL FALLBACK LOG (Local SMTP %s:%s unavailable: %s)\nTo: %s\nSubject: %s\n---\n%s\n=========================================\n\n",
            date('Y-m-d H:i:s'),
            $config['host'],
            $config['port'],
            $smtpRes['error'],
            $to,
            $subject,
            strip_tags($htmlBody)
        );
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return ['success' => true, 'error' => null, 'mode' => 'log_fallback'];
    }
    return $smtpRes;
}

/**
 * Socket-based SMTP Client Implementation
 *
 * @param string $to
 * @param string $subject
 * @param string $htmlBody
 * @param array $config
 * @param array $extraHeaders
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendSmtpEmail(string $to, string $subject, string $htmlBody, array $config, array $extraHeaders = []): array {
    $host = $config['host'];
    $port = $config['port'];
    $encryption = $config['encryption'];
    $timeout = $config['timeout'];

    $remoteHost = $host;
    if ($encryption === 'ssl') {
        $remoteHost = 'ssl://' . $host;
    }

    $socket = @fsockopen($remoteHost, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        return [
            'success' => false,
            'error'   => "Could not connect to SMTP host {$host}:{$port} ({$errno}: {$errstr})"
        ];
    }

    stream_set_timeout($socket, $timeout);

    $readResponse = function() use ($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        return $response;
    };

    $sendCommand = function(string $cmd, array $expectedCodes) use ($socket, $readResponse) {
        fputs($socket, $cmd . "\r\n");
        $res = $readResponse();
        $code = (int)substr($res, 0, 3);
        if (!in_array($code, $expectedCodes)) {
            throw new Exception("SMTP command [{$cmd}] failed with code {$code}: {$res}");
        }
        return $res;
    };

    try {
        // Initial greeting
        $greeting = $readResponse();
        $initialCode = (int)substr($greeting, 0, 3);
        if ($initialCode !== 220) {
            throw new Exception("Invalid SMTP greeting: {$greeting}");
        }

        // EHLO
        $ehloRes = $sendCommand("EHLO " . gethostname(), [250]);

        // STARTTLS if requested and supported
        if ($encryption === 'tls' || ($encryption === 'starttls' && strpos($ehloRes, 'STARTTLS') !== false)) {
            $sendCommand("STARTTLS", [220]);
            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$crypto) {
                throw new Exception("STARTTLS negotiation failed with {$host}");
            }
            $sendCommand("EHLO " . gethostname(), [250]);
        }

        // Authenticate if username/password configured
        if (!empty($config['username']) && !empty($config['password'])) {
            $sendCommand("AUTH LOGIN", [334]);
            $sendCommand(base64_encode($config['username']), [334]);
            $sendCommand(base64_encode($config['password']), [235]);
        }

        // MAIL FROM
        $fromEmail = $config['from_address'];
        $sendCommand("MAIL FROM:<{$fromEmail}>", [250]);

        // RCPT TO
        $sendCommand("RCPT TO:<{$to}>", [250, 251]);

        // DATA
        $sendCommand("DATA", [354]);

        // Headers & Body
        $fromName = $config['from_name'];
        $boundary = '=_apex_' . md5(uniqid(microtime(), true));
        $date = date('r');

        $headers = [
            "Date: {$date}",
            "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>",
            "To: <{$to}>",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
            "X-Mailer: ApexInventory-Phase4"
        ];
        if (!empty($config['reply_to']) && filter_var($config['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $headers[] = "Reply-To: <{$config['reply_to']}>";
        }
        foreach ($extraHeaders as $k => $v) {
            $headers[] = "{$k}: {$v}";
        }

        $headerBlock = implode("\r\n", $headers);
        $bodyBlock = chunk_split(base64_encode($htmlBody));

        $emailData = $headerBlock . "\r\n\r\n" . $bodyBlock . "\r\n.";
        $sendCommand($emailData, [250]);

        // QUIT
        fputs($socket, "QUIT\r\n");
        fclose($socket);

        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        @fclose($socket);
        return [
            'success' => false,
            'error'   => $e->getMessage()
        ];
    }
}

/**
 * Perform a live SMTP connection test with the given parameters
 *
 * @param array $params [host, port, username, password, encryption, timeout]
 * @return array ['success' => bool, 'message' => string]
 */
function testSmtpConnection(array $params): array {
    $host = trim($params['host'] ?? '');
    $port = (int)($params['port'] ?? 587);
    $encryption = strtolower(trim($params['encryption'] ?? 'tls'));
    $username = trim($params['username'] ?? '');
    $password = $params['password'] ?? '';
    $timeout = (int)($params['timeout'] ?? 8);

    if (empty($host)) {
        return ['success' => false, 'message' => 'SMTP Host is required.'];
    }

    // SSRF & Destination Port Validation:
    // Only approved standard outbound ports are permitted for SMTP connections
    $allowedPorts = [25, 465, 587, 2525, 1025];
    if (!in_array($port, $allowedPorts, true)) {
        return [
            'success' => false,
            'message' => "Port {$port} is not permitted for SMTP connections. Approved ports: " . implode(', ', $allowedPorts) . "."
        ];
    }

    // Host restriction to prevent cloud metadata SSRF
    $lowHost = strtolower($host);
    if ($lowHost === '169.254.169.254' || strpos($lowHost, 'metadata.google.internal') !== false || strpos($lowHost, '::ffff:169.254.169.254') !== false) {
        return [
            'success' => false,
            'message' => 'Restricted network destination cannot be targeted.'
        ];
    }

    // Connect with stream context enforcing TLS verification
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false
        ]
    ]);

    $errno = 0;
    $errstr = '';
    $remoteTarget = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . "{$host}:{$port}";
    $socket = @stream_socket_client(
        $remoteTarget,
        $errno,
        $errstr,
        $timeout,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        $cleanErr = "Could not connect to SMTP server at {$host}:{$port}";
        if (!empty($errstr)) {
            $cleanErr .= " (" . htmlspecialchars(strip_tags($errstr)) . ")";
        }
        return ['success' => false, 'message' => $cleanErr];
    }

    stream_set_timeout($socket, $timeout);

    $readResponse = function() use ($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') break;
            if (strlen($line) < 4) break;
        }
        return $response;
    };

    $sendCommand = function(string $cmd) use ($socket, $readResponse) {
        fputs($socket, $cmd . "\r\n");
        return $readResponse();
    };

    try {
        // 1. Initial greeting (220)
        $greeting = $readResponse();
        $code = (int)substr($greeting, 0, 3);
        if ($code !== 220) {
            throw new Exception("Unexpected server greeting code: {$code}");
        }

        // 2. EHLO handshake
        $ehloRes = $sendCommand("EHLO " . gethostname());
        $ehloCode = (int)substr($ehloRes, 0, 3);
        if ($ehloCode !== 250) {
            throw new Exception("Server did not accept EHLO handshake.");
        }

        // 3. STARTTLS if configured
        if ($encryption === 'tls' || ($encryption === 'starttls' && strpos($ehloRes, 'STARTTLS') !== false)) {
            $starttlsRes = $sendCommand("STARTTLS");
            $starttlsCode = (int)substr($starttlsRes, 0, 3);
            if ($starttlsCode !== 220) {
                throw new Exception("Server does not support STARTTLS on port {$port}.");
            }

            // Enable TLS crypto with peer validation
            $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            $crypto = @stream_socket_enable_crypto($socket, true, $cryptoMethod);
            if (!$crypto) {
                throw new Exception("TLS negotiation failed. Please check SSL/TLS certificate and encryption settings.");
            }

            // Re-send EHLO inside secure TLS session
            $ehloTlsRes = $sendCommand("EHLO " . gethostname());
            $ehloTlsCode = (int)substr($ehloTlsRes, 0, 3);
            if ($ehloTlsCode !== 250) {
                throw new Exception("EHLO rejected after STARTTLS.");
            }
        }

        // 4. Authenticate if username and password provided
        if (!empty($username) && !empty($password)) {
            $authRes = $sendCommand("AUTH LOGIN");
            $authCode = (int)substr($authRes, 0, 3);
            if ($authCode !== 334) {
                throw new Exception("Server did not accept AUTH LOGIN.");
            }

            $userRes = $sendCommand(base64_encode($username));
            $userCode = (int)substr($userRes, 0, 3);
            if ($userCode !== 334) {
                throw new Exception("SMTP username was rejected by the mail server.");
            }

            $passRes = $sendCommand(base64_encode($password));
            $passCode = (int)substr($passRes, 0, 3);
            if ($passCode !== 235) {
                throw new Exception("SMTP authentication failed: Invalid username or password.");
            }
        }

        // 5. Cleanly QUIT
        @fputs($socket, "QUIT\r\n");
        @fclose($socket);

        return [
            'success' => true,
            'message' => 'SMTP connection and authentication successful.'
        ];
    } catch (Exception $e) {
        if (is_resource($socket)) {
            @fputs($socket, "QUIT\r\n");
            @fclose($socket);
        }
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Send an SMTP Test Email to the given recipient
 *
 * @param string $recipientEmail
 * @return array
 */
function sendTestEmail(string $recipientEmail): array {
    $recipientEmail = trim($recipientEmail);
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'Invalid test recipient email address.'
        ];
    }

    $config = getMailConfig(true); // reload latest from DB
    if (isset($config['smtp_enabled']) && !$config['smtp_enabled']) {
        return [
            'success' => false,
            'message' => 'SMTP sending is currently disabled in system settings. Please enable SMTP to send test emails.'
        ];
    }

    $subject = 'Apex Inventory — SMTP Test Email';
    $timestampStr = date('Y-m-d H:i:s T');
    $htmlBody = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Apex Inventory — SMTP Test Email</title></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div style="text-align: center; margin-bottom: 24px;">
            <h2 style="color: #4f46e5; margin: 0; font-size: 1.5rem; font-weight: 700;">Apex Inventory</h2>
            <span style="display: inline-block; margin-top: 6px; padding: 4px 10px; background: #e0e7ff; color: #4338ca; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">SMTP System Test</span>
        </div>
        <div style="color: #334155; font-size: 0.95rem; line-height: 1.6;">
            <p>Hello,</p>
            <p>This is a test email from your <strong>Apex Inventory Management System</strong>.</p>
            <p>Your SMTP configuration has successfully submitted this message for delivery.</p>
            <p>If you received this email, your configured email service is working.</p>
        </div>
        <div style="margin-top: 28px; padding-top: 20px; border-top: 1px solid #f1f5f9; color: #64748b; font-size: 0.85rem; text-align: center;">
            <p style="margin: 0; font-weight: 500;">Apex Inventory Team</p>
            <p style="margin: 4px 0 0; font-size: 0.75rem; color: #94a3b8;">Submission Timestamp: {$timestampStr}</p>
        </div>
    </div>
</body>
</html>
HTML;

    $res = sendEmail($recipientEmail, $subject, $htmlBody);
    if ($res['success']) {
        return [
            'success' => true,
            'message' => 'Test email successfully submitted to the SMTP server. Note: actual inbox arrival depends on recipient mail provider routing.'
        ];
    } else {
        return [
            'success' => false,
            'message' => $res['error'] ?? 'SMTP server rejected test email submission.'
        ];
    }
}

/**
 * Render Professional Branded Invitation HTML Email
 *
 * @param string $businessName
 * @param string $ownerEmail
 * @param string $activationUrl
 * @param int $expiresInHours
 * @return string HTML email content
 */
function renderInvitationEmail(string $businessName, string $ownerEmail, string $activationUrl, int $expiresInHours = 48): string {
    $safeBusName = htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8');
    $safeEmail   = htmlspecialchars($ownerEmail, ENT_QUOTES, 'UTF-8');
    $safeUrl     = htmlspecialchars($activationUrl, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invitation to Set Up Your Apex Inventory Business Account</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.6; }
        .wrapper { width: 100%; max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); padding: 36px 30px; text-align: center; color: #ffffff; }
        .brand { font-size: 26px; font-weight: 700; letter-spacing: -0.5px; margin: 0; display: inline-flex; align-items: center; justify-content: center; }
        .subtitle { font-size: 14px; opacity: 0.9; margin: 8px 0 0 0; }
        .content { padding: 40px 36px; }
        .greeting { font-size: 18px; font-weight: 600; color: #0f172a; margin-top: 0; margin-bottom: 16px; }
        .info-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin: 24px 0; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #64748b; font-weight: 500; }
        .info-value { color: #0f172a; font-weight: 600; text-align: right; }
        .cta-container { text-align: center; margin: 36px 0; }
        .btn-cta { display: inline-block; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #ffffff !important; text-decoration: none; padding: 14px 34px; border-radius: 10px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.35); }
        .expiry-note { font-size: 13px; color: #64748b; text-align: center; margin-top: 12px; }
        .security-notice { background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 18px; border-radius: 0 8px 8px 0; font-size: 13px; color: #92400e; margin: 28px 0 0 0; }
        .fallback-link { font-size: 12px; color: #94a3b8; word-break: break-all; margin-top: 24px; padding-top: 20px; border-top: 1px solid #f1f5f9; }
        .footer { background-color: #f8fafc; padding: 24px 36px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1 class="brand">Apex Inventory</h1>
            <p class="subtitle">Multi-Business Inventory Management System</p>
        </div>
        <div class="content">
            <h2 class="greeting">Hello,</h2>
            <p>You have been invited to set up and manage your business on the <strong>Apex Inventory Management System</strong>.</p>
            
            <div class="info-box">
                <table width="100%" cellpadding="4" cellspacing="0" border="0" style="font-size: 14px;">
                    <tr>
                        <td style="color:#64748b; font-weight:500;">Business Name:</td>
                        <td align="right" style="color:#0f172a; font-weight:700;">{$safeBusName}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b; font-weight:500;">Registered Email:</td>
                        <td align="right" style="color:#0f172a; font-weight:600;">{$safeEmail}</td>
                    </tr>
                </table>
            </div>

            <p>Click the secure button below to activate your account and complete your first-time business setup:</p>

            <div class="cta-container">
                <a href="{$safeUrl}" class="btn-cta" target="_blank" rel="noopener noreferrer">Activate My Account</a>
                <div class="expiry-note">This invitation link is valid for <strong>{$expiresInHours} hours</strong>.</div>
            </div>

            <div class="security-notice">
                <strong>Security Notice:</strong> If you were not expecting this invitation, you can safely ignore this email. Never forward or share this activation link with anyone.
            </div>

            <div class="fallback-link">
                If the button above does not work, copy and paste this link into your browser:<br>
                <a href="{$safeUrl}" style="color:#4f46e5;">{$safeUrl}</a>
            </div>
        </div>
        <div class="footer">
            &copy; 2026 Apex Inventory. All rights reserved.<br>
            Automated system notification. Please do not reply directly to this email.
        </div>
    </div>
</body>
</html>
HTML;
}

/**
 * Generate Secure Cryptographic Invitation Token and Record in Database
 *
 * @param int $businessId
 * @param string $ownerEmail
 * @param string $ownerName
 * @param string $businessName
 * @param int|null $invitedById
 * @param PDO|null $pdo
 * @return array ['success' => bool, 'invitation_id' => int, 'raw_token' => string, 'activation_url' => string, 'delivery_status' => string, 'error' => string|null]
 */
function createAndSendBusinessInvitation(int $businessId, string $ownerEmail, string $ownerName, string $businessName, ?int $invitedById = null, ?PDO $pdo = null): array {
    if (!$pdo) $pdo = getDB();

    $ownerEmail = trim($ownerEmail);
    if (!filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid owner email address.'];
    }

    // 1. Invalidate any existing pending invitation for this business/email
    $revokeOld = $pdo->prepare("
        UPDATE business_invitations 
        SET status = 'revoked', revoked_at = NOW() 
        WHERE business_id = ? AND status = 'pending'
    ");
    $revokeOld->execute([$businessId]);

    // 2. Generate 256-bit cryptographically secure raw token
    $rawToken = bin2hex(random_bytes(32)); // 64 hex chars = 256 bits of entropy
    $tokenHash = hash('sha256', $rawToken);

    // 3. Expiration: 48 hours
    $expiresAt = date('Y-m-d H:i:s', time() + (48 * 3600));

    // 4. Construct trusted activation link
    $baseUrl = getTrustedBaseUrl();
    $activationUrl = "{$baseUrl}/accept_invitation.php?token=" . urlencode($rawToken);

    // 5. Send Invitation Email
    $subject = "Invitation to Set Up Your Apex Inventory Business Account - {$businessName}";
    $htmlBody = renderInvitationEmail($businessName, $ownerEmail, $activationUrl, 48);

    $sendResult = sendEmail($ownerEmail, $subject, $htmlBody);
    $deliveryStatus = $sendResult['success'] ? 'sent' : 'failed';
    $deliveryError  = $sendResult['success'] ? null : ($sendResult['error'] ?? 'Unknown email error');

    // 6. Insert invitation record with MySQL NOW() + INTERVAL 48 HOUR
    $ins = $pdo->prepare("
        INSERT INTO business_invitations 
        (business_id, invited_email, invited_role, token_hash, status, delivery_status, delivery_error, invited_by, expires_at, created_at)
        VALUES (?, ?, 'owner', ?, 'pending', ?, ?, ?, NOW() + INTERVAL 48 HOUR, NOW())
    ");
    $ins->execute([
        $businessId,
        $ownerEmail,
        $tokenHash,
        $deliveryStatus,
        $deliveryError,
        $invitedById
    ]);
    $invitationId = (int)$pdo->lastInsertId();

    // 7. Update business onboarding_status
    $pdo->prepare("UPDATE businesses SET onboarding_status = 'invitation_pending', owner_email = ?, owner_name = ? WHERE id = ?")
        ->execute([$ownerEmail, $ownerName, $businessId]);

    return [
        'success'         => true,
        'invitation_id'   => $invitationId,
        'raw_token'       => $rawToken,
        'activation_url'  => $activationUrl,
        'delivery_status' => $deliveryStatus,
        'delivery_error'  => $deliveryError,
        'expires_at'      => $expiresAt
    ];
}

/**
 * Render Professional Branded Password Reset OTP Email
 *
 * @param string $recipientEmail
 * @param string $otpCode
 * @param int $expiresInMinutes
 * @return string HTML email content
 */
function renderOtpEmail(string $recipientEmail, string $otpCode, int $expiresInMinutes = 5): string {
    $safeEmail = htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8');
    $safeOtp   = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apex Inventory — Password Reset Verification Code</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.6; }
        .wrapper { width: 100%; max-width: 540px; margin: 40px auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); padding: 32px 28px; text-align: center; color: #ffffff; }
        .brand { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
        .subtitle { font-size: 13px; opacity: 0.9; margin: 6px 0 0 0; }
        .content { padding: 36px 30px; }
        .greeting { font-size: 17px; font-weight: 600; color: #0f172a; margin-top: 0; margin-bottom: 14px; }
        .otp-container { text-align: center; margin: 28px 0; padding: 24px 20px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 14px; }
        .otp-code { font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 38px; font-weight: 800; letter-spacing: 10px; color: #4f46e5; margin: 0; display: inline-block; padding-left: 10px; }
        .otp-expiry { font-size: 13px; color: #64748b; margin-top: 10px; font-weight: 500; }
        .security-notice { background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 16px; border-radius: 0 8px 8px 0; font-size: 13px; color: #92400e; margin: 24px 0 0 0; }
        .footer { background-color: #f8fafc; padding: 20px 30px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1 class="brand">Apex Inventory</h1>
            <p class="subtitle">Multi-Business Inventory Management System</p>
        </div>
        <div class="content">
            <h2 class="greeting">Hello,</h2>
            <p>We received a request to reset the password for your Apex Inventory account (<strong>{$safeEmail}</strong>).</p>
            <p>Your single-use verification code is:</p>
            
            <div class="otp-container">
                <div class="otp-code">{$safeOtp}</div>
                <div class="otp-expiry">This code is valid for <strong>{$expiresInMinutes} minutes</strong>.</div>
            </div>

            <p style="font-size:14px; color:#475569;">Enter this 6-digit code on the verification screen to authorize creating your new password.</p>

            <div class="security-notice">
                <strong>Security Notice:</strong> If you did not request a password reset, you can safely ignore this email. For your security, never share this verification code with anyone. Apex staff will never ask for your code.
            </div>
        </div>
        <div class="footer">
            &copy; 2026 Apex Inventory. All rights reserved.<br>
            Automated system notification. Please do not reply directly to this email.
        </div>
    </div>
</body>
</html>
HTML;
}

/**
 * Render Professional Branded Password Changed Security Alert Email
 *
 * @param string $recipientEmail
 * @return string HTML email content
 */
function renderPasswordChangedNotificationEmail(string $recipientEmail): string {
    $safeEmail = htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8');
    $timeStr   = date('Y-m-d H:i:s T');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apex Inventory — Your Password Was Changed</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.6; }
        .wrapper { width: 100%; max-width: 540px; margin: 40px auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); padding: 32px 28px; text-align: center; color: #ffffff; }
        .brand { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
        .subtitle { font-size: 13px; opacity: 0.9; margin: 6px 0 0 0; }
        .content { padding: 36px 30px; }
        .greeting { font-size: 17px; font-weight: 600; color: #0f172a; margin-top: 0; margin-bottom: 14px; }
        .alert-box { background-color: #eff6ff; border-left: 4px solid #3b82f6; padding: 16px; border-radius: 0 8px 8px 0; font-size: 14px; color: #1e40af; margin: 20px 0; }
        .security-warning { background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 14px 16px; border-radius: 0 8px 8px 0; font-size: 13px; color: #991b1b; margin: 24px 0 0 0; }
        .footer { background-color: #f8fafc; padding: 20px 30px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1 class="brand">Apex Inventory</h1>
            <p class="subtitle">Multi-Business Inventory Management System</p>
        </div>
        <div class="content">
            <h2 class="greeting">Hello,</h2>
            <div class="alert-box">
                Your Apex Inventory password has been updated successfully on <strong>{$timeStr}</strong>.
            </div>
            <p>All previously active sessions on other browsers or devices have been signed out for security.</p>
            <div class="security-warning">
                <strong>Important:</strong> If you did not make this change, please contact your system administrator immediately to secure your account.
            </div>
        </div>
        <div class="footer">
            &copy; 2026 Apex Inventory. All rights reserved.<br>
            Automated system notification. Please do not reply directly to this email.
        </div>
    </div>
</body>
</html>
HTML;
}

/**
 * Send Password Reset OTP Email
 *
 * @param string $recipientEmail
 * @param string $otpCode
 * @param int $expiresInMinutes
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendPasswordResetOtpEmail(string $recipientEmail, string $otpCode, int $expiresInMinutes = 5): array {
    $subject = "Apex Inventory — Password Reset Verification Code";
    $htmlBody = renderOtpEmail($recipientEmail, $otpCode, $expiresInMinutes);
    return sendEmail($recipientEmail, $subject, $htmlBody);
}

/**
 * Send Password Changed Security Notification Alert
 *
 * @param string $recipientEmail
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendPasswordChangedAlert(string $recipientEmail): array {
    $subject = "Apex Inventory — Your Password Was Changed";
    $htmlBody = renderPasswordChangedNotificationEmail($recipientEmail);
    return sendEmail($recipientEmail, $subject, $htmlBody);
}

/**
 * Render Professional Branded Temporary Password Notification Email (Phase 6)
 *
 * @param string $recipientEmail
 * @param string $expirationTimeStr
 * @return string HTML email content
 */
function renderAdminTemporaryPasswordNotificationEmail(string $recipientEmail, string $expirationTimeStr): string {
    $safeEmail = htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8');
    $safeExpiry = htmlspecialchars($expirationTimeStr, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apex Inventory — Temporary Account Recovery Issued</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.6; }
        .wrapper { width: 100%; max-width: 560px; margin: 40px auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); padding: 32px 28px; text-align: center; color: #ffffff; }
        .brand { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
        .subtitle { font-size: 13px; opacity: 0.9; margin: 6px 0 0 0; }
        .content { padding: 36px 30px; }
        .greeting { font-size: 17px; font-weight: 600; color: #0f172a; margin-top: 0; margin-bottom: 14px; }
        .info-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin: 24px 0; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #64748b; font-weight: 500; }
        .info-val { color: #0f172a; font-weight: 600; text-align: right; }
        .security-badge { background-color: #eff6ff; border-left: 4px solid #3b82f6; padding: 14px 16px; border-radius: 0 8px 8px 0; font-size: 13px; color: #1e40af; margin: 24px 0 0 0; }
        .security-warning { background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 16px; border-radius: 0 8px 8px 0; font-size: 13px; color: #92400e; margin: 16px 0 0 0; }
        .footer { background-color: #f8fafc; padding: 20px 30px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1 class="brand">Apex Inventory</h1>
            <p class="subtitle">Multi-Business Inventory Management System</p>
        </div>
        <div class="content">
            <h2 class="greeting">Hello,</h2>
            <p>A Super Admin has initiated a temporary password recovery process for your Apex Inventory account.</p>

            <div class="info-card">
                <table width="100%" cellpadding="6" cellspacing="0" border="0" style="font-size: 14px;">
                    <tr>
                        <td style="color:#64748b; font-weight:500;">Registered Email:</td>
                        <td align="right" style="color:#0f172a; font-weight:600;">{$safeEmail}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b; font-weight:500;">Recovery Expiration:</td>
                        <td align="right" style="color:#0f172a; font-weight:700;">{$safeExpiry}</td>
                    </tr>
                </table>
            </div>

            <div class="security-badge">
                <strong>Mandatory Requirement:</strong> The temporary recovery credential is valid for a maximum of <strong>24 hours</strong>. Upon signing in, you will be required to immediately create your own new permanent password before accessing your business dashboard.
            </div>

            <div class="security-warning">
                <strong>Security Notice:</strong> If you did not request or expect this action, please contact your system administrator immediately to inspect your account.
            </div>
        </div>
        <div class="footer">
            &copy; 2026 Apex Inventory. All rights reserved.<br>
            Automated administrative security notification. Please do not reply directly to this email.
        </div>
    </div>
</body>
</html>
HTML;
}

/**
 * Send Administrative Temporary Password Notification Email (Phase 6)
 *
 * @param string $recipientEmail
 * @param string $expiresAt
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendAdminRecoveryNotificationEmail(string $recipientEmail, string $expiresAt): array {
    $subject = "Apex Inventory — Temporary Account Recovery Issued";
    $htmlBody = renderAdminTemporaryPasswordNotificationEmail($recipientEmail, $expiresAt);
    return sendEmail($recipientEmail, $subject, $htmlBody);
}
