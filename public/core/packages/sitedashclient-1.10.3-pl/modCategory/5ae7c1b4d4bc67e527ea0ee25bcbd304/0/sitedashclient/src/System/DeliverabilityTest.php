<?php

namespace modmore\SiteDashClient\System;

use modmore\SiteDashClient\CommandInterface;
use modMail;

class DeliverabilityTest implements CommandInterface
{
    /** @var \modX */
    private $modx;

    /** @var string */
    private $to;

    public function __construct(\modX $modx, array $params)
    {
        $this->modx = $modx;
        $this->to = isset($params['to']) ? trim((string)$params['to']) : '';
    }

    /**
     * @param string $email
     * @return bool
     */
    public static function isAllowedRecipient($email)
    {
        if (!is_string($email) || $email === '') {
            return false;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return false;
        }
        $host = strtolower($parts[1]);
        if (!preg_match('/^([a-z0-9-]+\.)*sitedash\.app$/', $host)) {
            return false;
        }

        return true;
    }

    public function run()
    {
        if (!self::isAllowedRecipient($this->to)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid recipient address.',
                'transport' => $this->getTransportDetails(),
            ], JSON_PRETTY_PRINT);
            return;
        }

        $mail = $this->getMailInstance();
        if (!$mail) {
            http_response_code(503);
            echo json_encode([
                'success' => false,
                'message' => 'Could not load mail service.',
                'transport' => $this->getTransportDetails(),
            ], JSON_PRETTY_PRINT);
            return;
        }

        $siteName = $this->modx->getOption('site_name', null, 'Your website');
        $siteUrl = $this->modx->getOption('site_url', null, 'https://example.com/');
        $siteUrl = rtrim($siteUrl, '/') . '/';

        $subject = 'Email deliverability test from ' . $siteName;
        $plainBody = "Hello,\n\n"
            . "This is a test email from {$siteName} to confirm that email delivery from your site is working correctly. It is sent from the SiteDash platform.\n\n"
            . "You can visit your site at: {$siteUrl}\n\n"
            . "If you did not expect this message, you can safely ignore it.\n\n"
            . "Kind regards,\n"
            . "{$siteName}\n";

        $htmlBody = '<!DOCTYPE html><html><body style="font-family: Arial, sans-serif; line-height: 1.5; color: #333;">'
            . '<p>Hello,</p>'
            . '<p>This is a test email from <strong>' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</strong> '
            . 'to confirm that email delivery from your site is working correctly. It is sent from the SiteDash platform.</p>'
            . '<p>You can visit your site at: <a href="' . htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') . '</a></p>'
            . '<p style="color:#666;font-size:13px;">If you did not expect this message, you can safely ignore it.</p>'
            . '<p>Kind regards,<br>' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</body></html>';

        $mail->set(modMail::MAIL_BODY, $htmlBody);
        $mail->set(modMail::MAIL_BODY_TEXT, $plainBody);
        $mail->setHTML(true);
        $mail->set(modMail::MAIL_FROM, $this->modx->getOption('emailsender'));
        $mail->set(modMail::MAIL_FROM_NAME, $this->modx->getOption('emailsender_name', null, $siteName));
        $mail->set(modMail::MAIL_SUBJECT, $subject);
        $mail->address('to', $this->to);
        
        $sent = $mail->send();
        $errorMessage = '';
        if (!$sent && isset($mail->mailer) && is_object($mail->mailer) && property_exists($mail->mailer, 'ErrorInfo')) {
            $errorMessage = (string)$mail->mailer->ErrorInfo;
        }

        $return = [
            'success' => (bool)$sent,
            'message' => $sent ? 'Test email sent.' : ($errorMessage !== '' ? $errorMessage : 'Failed to send test email.'),
            'transport' => $this->getTransportDetails(),
        ];

        http_response_code($return['success'] ? 200 : 500);
        echo json_encode($return, JSON_PRETTY_PRINT);
    }

    /**
     * @return modMail|false
     */
    private function getMailInstance()
    {
        $versionData = $this->modx->getVersionData();
        $isModx3 = is_array($versionData)
            && isset($versionData['version'])
            && (int)$versionData['version'] >= 3;

        if ($isModx3) {
            if (!isset($this->modx->services)) {
                return false;
            }
            try {
                if (!$this->modx->services->has('mail')) {
                    $this->modx->services->add('mail', new \MODX\Revolution\Mail\modPHPMailer($this->modx));
                }

                return $this->modx->services->get('mail');
            } catch (\Throwable $e) {
                return false;
            }
        }

        if (!$this->modx->getService('mail', 'mail.modPHPMailer')) {
            return false;
        }

        return $this->modx->mail;
    }

    /**
     * @return array
     */
    private function getTransportDetails()
    {
        $useSmtp = (bool)$this->modx->getOption('mail_use_smtp');
        $prefix = (string)$this->modx->getOption('mail_smtp_prefix');
        if ($prefix !== 'tls' && $prefix !== 'ssl') {
            $prefix = $prefix !== '' ? $prefix : null;
        }

        return [
            'use_smtp' => $useSmtp,
            'protocol' => $useSmtp ? 'smtp' : 'mail',
            'hosts' => $useSmtp ? (string)$this->modx->getOption('mail_smtp_hosts') : null,
            'port' => $useSmtp ? (int)$this->modx->getOption('mail_smtp_port') : null,
            'prefix' => $useSmtp ? $prefix : null,
            'auth_enabled' => $useSmtp ? (bool)$this->modx->getOption('mail_smtp_auth') : false,
        ];
    }
}
