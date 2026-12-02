<?php
namespace PHPMailer\PHPMailer;

/**
 * PHPMailer minimal — SMTP STARTTLS pour Hostinger
 * Compatible PHP 8+, sans dépendances externes
 */
class PHPMailer
{
    const ENCRYPTION_STARTTLS = 'tls';
    const ENCRYPTION_SMTPS    = 'ssl';

    public string $Host       = 'smtp.hostinger.com';
    public int    $Port       = 587;
    public bool   $SMTPAuth   = true;
    public string $Username   = '';
    public string $Password   = '';
    public string $SMTPSecure = self::ENCRYPTION_STARTTLS;
    public string $CharSet    = 'UTF-8';
    public string $Subject    = '';
    public string $Body       = '';
    public string $AltBody    = '';
    public bool   $isHtml     = true;
    public int    $SMTPDebug  = 0;

    private string $fromEmail = '';
    private string $fromName  = '';
    private array  $addresses = [];
    private string $mailer    = 'smtp';

    public function __construct(bool $exceptions = false) {}

    public function isSMTP(): void { $this->mailer = 'smtp'; }

    public function setFrom(string $email, string $name = ''): void
    {
        $this->fromEmail = $email;
        $this->fromName  = $name;
    }

    public function addAddress(string $email, string $name = ''): void
    {
        $this->addresses[] = ['email' => $email, 'name' => $name];
    }

    public function isHTML(bool $bool = true): void
    {
        $this->isHtml = $bool;
    }

    /**
     * Envoie l'email via SMTP STARTTLS
     */
    public function send(): bool
    {
        if (empty($this->addresses)) {
            throw new Exception('Aucun destinataire défini.');
        }

        $smtp = new SMTP();

        // Connexion
        if (!$smtp->connect($this->Host, $this->Port, 30)) {
            throw new Exception("Impossible de se connecter à {$this->Host}:{$this->Port}");
        }

        // EHLO
        $serverName = gethostname() ?: 'localhost';
        $smtp->hello($serverName);

        // STARTTLS
        if ($this->SMTPSecure === self::ENCRYPTION_STARTTLS) {
            if (!$smtp->startTLS()) {
                throw new Exception('Échec STARTTLS');
            }
            $smtp->hello($serverName); // Re-EHLO après TLS
        }

        // Authentification
        if ($this->SMTPAuth) {
            if (!$smtp->authenticate($this->Username, $this->Password)) {
                throw new Exception('Authentification SMTP échouée. Vérifiez SMTP_USER et SMTP_PASS.');
            }
        }

        // Expéditeur
        $smtp->mail($this->fromEmail);

        // Destinataires
        foreach ($this->addresses as $addr) {
            $smtp->recipient($addr['email']);
        }

        // Corps du message
        $message = $this->buildMessage();
        $smtp->data($message);
        $smtp->quit();

        return true;
    }

    /**
     * Construit le message MIME complet
     */
    private function buildMessage(): string
    {
        $boundary = '=_' . md5(uniqid('', true));
        $date     = date('r');
        $msgId    = '<' . uniqid('', true) . '@' . (gethostname() ?: 'ha-stock.com') . '>';

        // Encodage du nom expéditeur
        $fromEncoded = $this->fromName
            ? '=?UTF-8?B?' . base64_encode($this->fromName) . '?= <' . $this->fromEmail . '>'
            : $this->fromEmail;

        // Encodage du sujet
        $subjectEncoded = '=?UTF-8?B?' . base64_encode($this->Subject) . '?=';

        // Destinataires
        $toList = implode(', ', array_map(function ($a) {
            return $a['name']
                ? '=?UTF-8?B?' . base64_encode($a['name']) . '?= <' . $a['email'] . '>'
                : $a['email'];
        }, $this->addresses));

        // Headers
        $headers  = "Date: {$date}\r\n";
        $headers .= "Message-ID: {$msgId}\r\n";
        $headers .= "From: {$fromEncoded}\r\n";
        $headers .= "To: {$toList}\r\n";
        $headers .= "Subject: {$subjectEncoded}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "X-Mailer: HA-Stock-PHPMailer/1.0\r\n";

        // Multipart/alternative (texte + html)
        $plain = $this->AltBody ?: strip_tags(str_replace(
            ['<br>', '<br/>', '<br />'], "\n", $this->Body
        ));

        $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $headers .= "\r\n";

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($plain)) . "\r\n";

        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($this->Body)) . "\r\n";

        $body .= "--{$boundary}--";

        return $headers . $body;
    }
}
