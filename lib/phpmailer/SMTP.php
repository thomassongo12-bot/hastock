<?php
namespace PHPMailer\PHPMailer;
/**
 * SMTP minimal — connexion STARTTLS pour Hostinger
 */
class SMTP
{
    public int    $Timeout  = 30;
    public int    $Port     = 587;
    public bool   $do_debug = false;
    private mixed $smtp_conn = false;

    public function connect(string $host, int $port, int $timeout = 30): bool
    {
        $this->smtp_conn = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if (!$this->smtp_conn) return false;
        stream_set_timeout($this->smtp_conn, $timeout);
        $this->get_lines(); // banner
        return true;
    }

    public function hello(string $host): bool
    {
        return $this->send_command('EHLO ' . $host, '250');
    }

    public function startTLS(): bool
    {
        if (!$this->send_command('STARTTLS', '220')) return false;
        return stream_socket_enable_crypto($this->smtp_conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
    }

    public function authenticate(string $user, string $pass): bool
    {
        if (!$this->send_command('AUTH LOGIN', '334')) return false;
        if (!$this->send_command(base64_encode($user), '334')) return false;
        return $this->send_command(base64_encode($pass), '235');
    }

    public function mail(string $from): bool
    {
        return $this->send_command("MAIL FROM:<{$from}>", '250');
    }

    public function recipient(string $to): bool
    {
        return $this->send_command("RCPT TO:<{$to}>", '250');
    }

    public function data(string $msg_data): bool
    {
        if (!$this->send_command('DATA', '354')) return false;
        fwrite($this->smtp_conn, $msg_data . "\r\n.\r\n");
        return strpos($this->get_lines(), '250') !== false;
    }

    public function quit(): void
    {
        @fwrite($this->smtp_conn, "QUIT\r\n");
        @fclose($this->smtp_conn);
        $this->smtp_conn = false;
    }

    private function send_command(string $cmd, string $expect): bool
    {
        fwrite($this->smtp_conn, $cmd . "\r\n");
        $response = $this->get_lines();
        return strpos($response, $expect) !== false;
    }

    private function get_lines(): string
    {
        $data = '';
        while ($str = fgets($this->smtp_conn, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === ' ') break;
        }
        return $data;
    }
}
