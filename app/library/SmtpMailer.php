<?php
/**
 * SMTP client compatible with PHP 7.2+.
 * Supports implicit TLS (465) and STARTTLS (587).
 * SMTP credentials are read from app/config/config.ini and must never be committed.
 */
class SmtpMailer
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function send($to, $subject, $html)
    {
        $cfg = $this->config;
        $host = isset($cfg->host) ? trim((string)$cfg->host) : '';
        $port = isset($cfg->port) ? (int)$cfg->port : 587;
        $username = isset($cfg->username) ? trim((string)$cfg->username) : '';
        $password = getenv('RASAKULINER_SMTP_PASSWORD');
        if ($password === false || trim($password) === '') {
            $password = isset($cfg->password) ? (string)$cfg->password : '';
        }
        $password = preg_replace('/\\s+/', '', (string)$password);
        $from = isset($cfg->from_email) ? trim((string)$cfg->from_email) : $username;
        $fromName = isset($cfg->from_name) ? trim((string)$cfg->from_name) : 'RasaKuliner';

        if ($host === '' || $username === '' || $password === '' || $from === '') {
            throw new Exception('Konfigurasi SMTP belum lengkap. Isi RASAKULINER_SMTP_PASSWORD pada environment server dan periksa bagian [mailer] di config.ini.');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Alamat email penerima atau pengirim tidak valid.');
        }
        if (!in_array($port, [465, 587], true)) {
            throw new Exception('Port SMTP harus menggunakan 465 (SSL) atau 587 (STARTTLS).');
        }
        if ($port === 587 && !extension_loaded('openssl')) {
            throw new Exception('Ekstensi OpenSSL PHP belum aktif; STARTTLS pada port 587 tidak dapat digunakan.');
        }
        if (preg_match('/[\\r\\n]/', $to . $from . $fromName . $subject)) {
            throw new Exception('Header email mengandung karakter yang tidak valid.');
        }

        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true
            ]
        ]);
        $socket = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new Exception('Tidak dapat terhubung ke server SMTP (' . $errno . '): ' . $errstr . '. Periksa koneksi internet, firewall, dan ekstensi OpenSSL PHP.');
        }

        stream_set_timeout($socket, 20);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO localhost', [250]);

            if ($port === 587) {
                $this->command($socket, 'STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new Exception('Negosiasi TLS dengan server SMTP gagal. Periksa ekstensi OpenSSL PHP.');
                }
                $this->command($socket, 'EHLO localhost', [250]);
            }

            $this->command($socket, 'AUTH LOGIN', [334]);
            $this->command($socket, base64_encode($username), [334]);
            $this->command($socket, base64_encode($password), [235]);
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $subjectHeader = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                'Date: ' . date('r'),
                'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . $subjectHeader,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64'
            ];

            $body = chunk_split(base64_encode($html), 76, "\r\n");
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            $message = preg_replace('/(^|\\r\\n)\\./', '$1..', $message);
            $this->writeAll($socket, $message . "\r\n.\r\n");
            // Respons 250 setelah DATA berarti server sudah menerima email.
            // Jangan laporkan email gagal hanya karena koneksi terputus saat QUIT.
            $this->expect($socket, [250]);
            try {
                $this->command($socket, 'QUIT', [221]);
            } catch (\\Throwable $quitError) {
                error_log('RasaKuliner SMTP QUIT warning: ' . $quitError->getMessage());
            }
        } finally {
            fclose($socket);
        }

        return true;
    }

    private function command($socket, $command, $expected)
    {
        $this->writeAll($socket, $command . "\r\n");
        $this->expect($socket, $expected);
    }

    private function writeAll($socket, $data)
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new Exception('Koneksi SMTP terputus saat mengirim data.');
            }
            $written += $result;
        }
    }

    private function expect($socket, $expected)
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                if (!empty($meta['timed_out'])) {
                    throw new Exception('Server SMTP tidak merespons tepat waktu.');
                }
                throw new Exception('Koneksi SMTP terputus sebelum server memberikan respons.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new Exception('Server SMTP menolak perintah (' . $code . '): ' . trim($response));
        }

        return $response;
    }
}
