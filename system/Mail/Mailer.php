<?php
/**
 * Mailer - إرسال بريد إلكتروني (بسيط)
 *
 * مُحسّن للاستضافات المشتركة:
 * - يستخدم mail() الافتراضي (يعمل على InfinityFree)
 * - يدعم HTML و plain text
 * - يدعم القوالب
 * - لا يحتاج SMTP خارجي
 *
 * @package ZFast\System\Mail
 */

namespace ZFast\System\Mail;

use Exception;

final class Mailer
{
    private string $fromEmail;
    private string $fromName;
    private bool   $html = true;
    private array  $headers = [];
    private ?string $replyTo = null;
    private ?string $templatePath = null;

    public function __construct(string $fromEmail = '', string $fromName = '')
    {
        $this->fromEmail = $fromEmail ?: (getenv('MAIL_FROM_EMAIL') ?: 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $this->fromName  = $fromName  ?: (getenv('MAIL_FROM_NAME') ?: 'ZFast App');
        $this->templatePath = dirname(__DIR__, 3) . '/app/Views/emails';
    }

    public function from(string $email, string $name = ''): self
    {
        $this->fromEmail = $email;
        $this->fromName  = $name;
        return $this;
    }

    public function replyTo(string $email): self
    {
        $this->replyTo = $email;
        return $this;
    }

    public function html(bool $enabled = true): self
    {
        $this->html = $enabled;
        return $this;
    }

    public function send(string|array $to, string $subject, string $body): bool
    {
        if (empty($to)) {
            throw new Exception('Recipient email required');
        }

        // التحقق من صحة الـ recipients
        $recipients = is_array($to) ? implode(', ', $to) : $to;

        $headers = [];
        $from = $this->fromName ? "{$this->fromName} <{$this->fromEmail}>" : $this->fromEmail;
        $headers[] = "From: {$from}";

        // إضافة Reply-To فقط إذا حُدد
        if ($this->replyTo !== null && $this->replyTo !== '') {
            $headers[] = "Reply-To: {$this->replyTo}";
        }

        $headers[] = "MIME-Version: 1.0";

        if ($this->html) {
            $headers[] = "Content-Type: text/html; charset=UTF-8";
        } else {
            $headers[] = "Content-Type: text/plain; charset=UTF-8";
        }

        $headers[] = "X-Mailer: ZFast Framework Mailer";
        $headers[] = "X-Priority: 3";

        foreach ($this->headers as $key => $value) {
            $headers[] = "{$key}: {$value}";
        }

        $headersStr = implode("\r\n", $headers);
        $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        // تنفيذ الإرسال
        $sent = @mail($recipients, $subject, $body, $headersStr);

        if (!$sent) {
            $error = error_get_last();
            throw new Exception('Failed to send email: ' . ($error['message'] ?? 'Unknown error'));
        }

        return true;
    }

    /**
     * إرسال لعدة مستلمين (CC/BCC)
     *
     * @param string|array $to
     * @param string       $subject
     * @param string       $body
     * @param array        $cc
     * @param array        $bcc
     * @return bool
     */
    public function sendMulti(string|array $to, string $subject, string $body, array $cc = [], array $bcc = []): bool
    {
        if (!empty($cc)) {
            $this->withHeader('Cc', implode(', ', $cc));
        }
        if (!empty($bcc)) {
            $this->withHeader('Bcc', implode(', ', $bcc));
        }

        return $this->send($to, $subject, $body);
    }

    public function sendTemplate(string|array $to, string $subject, string $template, array $data = []): bool
    {
        $body = $this->renderTemplate($template, $data);
        return $this->send($to, $subject, $body);
    }

    private function renderTemplate(string $template, array $data = []): string
    {
        $file = $this->templatePath . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new Exception("Email template not found: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw new Exception("Error rendering email template: " . $e->getMessage());
        }

        return ob_get_clean();
    }

    public function withHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    public function setTemplatePath(string $path): self
    {
        $this->templatePath = $path;
        return $this;
    }
}
