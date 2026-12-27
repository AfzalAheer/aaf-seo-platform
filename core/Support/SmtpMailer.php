<?php

declare(strict_types=1);

namespace AAF\Support;

use PDO;
use RuntimeException;

final class SmtpMailer
{
    public function sendPasswordReset(PDO $pdo, string $recipient, string $resetUrl): bool
    {
        [$subject, $body] = $this->renderTemplate(
            $pdo,
            'password_reset',
            [
                'app_name' => (string) (getenv('APP_NAME') ?: 'AAF Platform'),
                'reset_url' => $resetUrl,
                'expires_minutes' => '60',
                'support_email' => (string) (getenv('SUPPORT_EMAIL') ?: 'support@localhost'),
            ],
            'Password reset request',
            "A password reset was requested for your account.\n\nOpen this link within 60 minutes:\n" . $resetUrl . "\n\nIf you did not request this, ignore this email."
        );
        return $this->sendMessage($pdo, $recipient, $subject, $body);
    }

    public function sendEmailVerification(PDO $pdo, string $recipient, string $verificationUrl): bool
    {
        [$subject, $body] = $this->renderTemplate(
            $pdo,
            'email_verification',
            [
                'app_name' => (string) (getenv('APP_NAME') ?: 'AAF Platform'),
                'verification_url' => $verificationUrl,
                'expires_minutes' => '1440',
                'support_email' => (string) (getenv('SUPPORT_EMAIL') ?: 'support@localhost'),
            ],
            'Verify your AAF Platform email',
            "A new account was created with this email address.\n\nVerify your email within 24 hours:\n"
                . $verificationUrl . "\n\nIf you did not create this account, ignore this email."
        );
        return $this->sendMessage($pdo, $recipient, $subject, $body);
    }

    /** @param array<string,string> $variables @return array{string,string} */
    private function renderTemplate(PDO $pdo, string $key, array $variables, string $fallbackSubject, string $fallbackBody): array
    {
        $subject = $fallbackSubject;
        $body = $fallbackBody;
        try {
            $statement = $pdo->prepare(
                'SELECT subject, body_text, is_active FROM mail_templates WHERE template_key = ? LIMIT 1'
            );
            $statement->execute([$key]);
            $template = $statement->fetch(PDO::FETCH_ASSOC);
            if (is_array($template) && (int) ($template['is_active'] ?? 0) === 1) {
                $subject = (string) $template['subject'];
                $body = (string) $template['body_text'];
            }
        } catch (\\Throwable) {
            // Preserve account flows before the template migration is applied.
        }

        foreach ($variables as $name => $value) {
            $subject = str_replace('{{' . $name . '}}', $value, $subject);
            $body = str_replace('{{' . $name . '}}', $value, $body);
        }
        return [$subject, $body];
    }

    public function sendMessage(PDO $pdo, string $recipient, string $subjectText, string $body): bool
    {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) return false;

        $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `group` = 'mail' AND `key` IN ('smtp_host','smtp_port','smtp_username','smtp_password','smtp_encryption','smtp_from_address','smtp_from_name')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $host = trim((string) ($settings['smtp_host'] ?? ''));
        $port = (int) ($settings['smtp_port'] ?? 0);
        $encryption = strtolower(trim((string) ($settings['smtp_encryption'] ?? '')));
        $username = (string) ($settings['smtp_username'] ?? '');
        $password = (string) ($settings['smtp_password'] ?? '');
        $from = trim((string) ($settings['smtp_from_address'] ?? ''));
        $fromName = trim((string) ($settings['smtp_from_name'] ?? 'Account Security'));

        if ($host === '' || $port < 1 || $port > 65535 || !in_array($encryption, ['tls', 'ssl'], true)
            || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ]]);
        $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $error, 15, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) return false;

        stream_set_timeout($socket, 15);
        $read = static function (array $expected) use ($socket): string {
            $response = '';
            do {
                $line = fgets($socket, 515);
                if ($line === false) throw new RuntimeException('SMTP connection closed unexpectedly');
                $response .= $line;
            } while (isset($line[3]) && $line[3] === '-');
            $code = (int) substr($response, 0, 3);
            if (!in_array($code, $expected, true)) throw new RuntimeException('SMTP server rejected a command');
            return $response;
        };
        $command = static function (string $line, array $expected) use ($socket, $read): string {
            if (fwrite($socket, $line . "\r\n") === false) throw new RuntimeException('SMTP write failed');
            return $read($expected);
        };

        try {
            $read([220]);
            $hello = preg_replace('/[^A-Za-z0-9.-]/', '', (string) gethostname()) ?: 'localhost';
            $command('EHLO ' . $hello, [250]);

            if ($encryption === 'tls') {
                $command('STARTTLS', [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('SMTP TLS negotiation failed');
                }
                $command('EHLO ' . $hello, [250]);
            }

            if ($username !== '') {
                $command('AUTH LOGIN', [334]);
                $command(base64_encode($username), [334]);
                $command(base64_encode($password), [235]);
            }

            $command('MAIL FROM:<' . $from . '>', [250]);
            $command('RCPT TO:<' . $recipient . '>', [250, 251]);
            $command('DATA', [354]);

            $safeName = str_replace(["\r", "\n", '"'], '', $fromName);
            $encodedName = '=?UTF-8?B?' . base64_encode($safeName) . '?=';
            $subject = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], '', $subjectText)) . '?=';
            $body = str_replace(["\r\n", "\r"], "\n", $body);
            $body = str_replace("\n", "\r\n", $body);
            $body = preg_replace('/^\./m', '..', $body) ?? $body;
            $message = 'From: ' . $encodedName . ' <' . $from . ">\r\n"
                . 'To: ' . $recipient . "\r\n"
                . 'Subject: ' . $subject . "\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n" . $body . "\r\n.";
            if (fwrite($socket, $message . "\r\n") === false) throw new RuntimeException('SMTP message write failed');
            $read([250]);
            $command('QUIT', [221]);
            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            fclose($socket);
        }
    }
}
