<?php
/**
 * Standalone SMTP Mailer Helper
 * Supports AUTH LOGIN, TLS/SSL, HTML/Plain emails, and File Attachments.
 */
class Mailer {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $encryption;
    private $fromEmail;
    private $fromName;
    private $timeout = 15;
    private $connection;
    private $inlineImages = [];
    private $attachments = [];

    public function __construct(array $config) {
        $this->host       = $config['host'] ?? '';
        $this->port       = $config['port'] ?? 587;
        $this->user       = $config['user'] ?? '';
        $this->pass       = $config['pass'] ?? '';
        $this->encryption = strtolower($config['encryption'] ?? 'tls');
        $this->fromEmail  = $config['from_email'] ?? $this->user;
        $this->fromName   = $config['from_name'] ?? 'GitDeploy';
    }

    public function addInlineImage(string $path, string $cid) {
        if (file_exists($path)) {
            $this->inlineImages[$cid] = $path;
        }
    }

    public function addAttachment(string $path, string $filename = '') {
        if (file_exists($path)) {
            $this->attachments[] = [
                'path' => $path,
                'name' => $filename ?: basename($path)
            ];
        }
    }

    public function send(string $to, string $subject, string $body, bool $isHtml = true): bool {
        try {
            $prefix = ($this->encryption === 'ssl') ? 'ssl://' : '';
            $this->connection = @fsockopen($prefix . $this->host, $this->port, $errno, $errstr, $this->timeout);

            if (!$this->connection) throw new Exception("Could not connect to SMTP host: $errstr ($errno)");

            $this->getResponse(); // Initial banner
            $this->sendCommand("EHLO " . ($_SERVER['HTTP_HOST'] ?? 'localhost'));

            if ($this->encryption === 'tls') {
                $this->sendCommand("STARTTLS");
                if (!stream_socket_enable_crypto($this->connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception("STARTTLS failed.");
                }
                $this->sendCommand("EHLO " . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            }

            if ($this->user && $this->pass) {
                $this->sendCommand("AUTH LOGIN");
                $this->sendCommand(base64_encode($this->user));
                $this->sendCommand(base64_encode($this->pass));
            }

            $this->sendCommand("MAIL FROM: <{$this->fromEmail}>");
            $this->sendCommand("RCPT TO: <{$to}>");
            $this->sendCommand("DATA");

            $hasAttachments = !empty($this->attachments);
            $hasInline      = !empty($this->inlineImages);

            $mixedBoundary   = "Mixed_" . md5(uniqid("mixed", true));
            $relatedBoundary = "Related_" . md5(uniqid("related", true));

            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "To: <$to>\r\n";
            $headers .= "From: \"{$this->fromName}\" <{$this->fromEmail}>\r\n";
            $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "X-Mailer: GitDeploy-PHP\r\n";

            // Prepare Content Part (HTML / Text)
            $contentPart  = "Content-Type: " . ($isHtml ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
            $contentPart .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $contentPart .= $body . "\r\n";

            // Prepare Related Part (HTML + Inline Images)
            $relatedParts = "";
            if ($hasInline) {
                $relatedParts .= "--$relatedBoundary\r\n";
                $relatedParts .= $contentPart;

                foreach ($this->inlineImages as $cid => $path) {
                    $mimeType = $this->detectMimeType($path, 'image/png');
                    $imgData  = file_exists($path) ? chunk_split(base64_encode(file_get_contents($path))) : '';
                    $filename = basename($path);

                    $relatedParts .= "--$relatedBoundary\r\n";
                    $relatedParts .= "Content-Type: $mimeType; name=\"$filename\"\r\n";
                    $relatedParts .= "Content-Transfer-Encoding: base64\r\n";
                    $relatedParts .= "Content-ID: <$cid>\r\n";
                    $relatedParts .= "Content-Disposition: inline; filename=\"$filename\"\r\n\r\n";
                    $relatedParts .= $imgData . "\r\n";
                }
                $relatedParts .= "--$relatedBoundary--\r\n";
            }

            $fullBody = "";

            if (!$hasAttachments && !$hasInline) {
                // 1. Simple HTML or Plain text message
                $headers .= "Content-Type: " . ($isHtml ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
                $headers .= "Content-Transfer-Encoding: 8bit\r\n";
                $fullBody = $body;
            } elseif (!$hasAttachments && $hasInline) {
                // 2. HTML with Inline Images (Root is multipart/related)
                $headers .= "Content-Type: multipart/related; boundary=\"$relatedBoundary\"\r\n";
                $fullBody = $relatedParts;
            } elseif ($hasAttachments && !$hasInline) {
                // 3. HTML with Attachments (Root is multipart/mixed)
                $headers .= "Content-Type: multipart/mixed; boundary=\"$mixedBoundary\"\r\n";
                $fullBody .= "--$mixedBoundary\r\n";
                $fullBody .= $contentPart;

                foreach ($this->attachments as $att) {
                    $path     = $att['path'];
                    $name     = $att['name'];
                    $mimeType = $this->detectMimeType($path, 'application/octet-stream');
                    $data     = file_exists($path) ? chunk_split(base64_encode(file_get_contents($path))) : '';

                    $fullBody .= "--$mixedBoundary\r\n";
                    $fullBody .= "Content-Type: $mimeType; name=\"$name\"\r\n";
                    $fullBody .= "Content-Transfer-Encoding: base64\r\n";
                    $fullBody .= "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n";
                    $fullBody .= $data . "\r\n";
                }
                $fullBody .= "--$mixedBoundary--";
            } else {
                // 4. HTML with Inline Images AND Attachments (Root is multipart/mixed)
                $headers .= "Content-Type: multipart/mixed; boundary=\"$mixedBoundary\"\r\n";

                // Subpart: multipart/related container
                $fullBody .= "--$mixedBoundary\r\n";
                $fullBody .= "Content-Type: multipart/related; boundary=\"$relatedBoundary\"\r\n\r\n";
                $fullBody .= $relatedParts . "\r\n";

                // Subparts: File attachments
                foreach ($this->attachments as $att) {
                    $path     = $att['path'];
                    $name     = $att['name'];
                    $mimeType = $this->detectMimeType($path, 'application/octet-stream');
                    $data     = file_exists($path) ? chunk_split(base64_encode(file_get_contents($path))) : '';

                    $fullBody .= "--$mixedBoundary\r\n";
                    $fullBody .= "Content-Type: $mimeType; name=\"$name\"\r\n";
                    $fullBody .= "Content-Transfer-Encoding: base64\r\n";
                    $fullBody .= "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n";
                    $fullBody .= $data . "\r\n";
                }
                $fullBody .= "--$mixedBoundary--";
            }

            // Dot-stuffing for SMTP DATA command (RFC 5321)
            $fullBody = preg_replace('/^\./m', '..', $fullBody);

            $this->sendRaw($headers . "\r\n" . $fullBody . "\r\n.");
            $this->getResponse(); 

            $this->sendCommand("QUIT");
            fclose($this->connection);
            return true;
        } catch (Exception $e) {
            error_log("Mailer Error: " . $e->getMessage());
            if ($this->connection) fclose($this->connection);
            return false;
        }
    }

    private function detectMimeType(string $path, string $fallback = 'application/octet-stream'): string {
        if (!file_exists($path)) {
            return $fallback;
        }
        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($path);
            if ($detected) {
                return $detected;
            }
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $map = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'svg'  => 'image/svg+xml',
            'pdf'  => 'application/pdf',
            'zip'  => 'application/zip',
            'gz'   => 'application/gzip',
            'tar'  => 'application/x-tar',
            'sql'  => 'application/sql',
            'txt'  => 'text/plain',
            'log'  => 'text/plain',
            'csv'  => 'text/csv',
            'json' => 'application/json',
            'xml'  => 'application/xml',
            'html' => 'text/html',
            'htm'  => 'text/html',
        ];
        return $map[$ext] ?? $fallback;
    }

    private function sendCommand(string $cmd) {
        $this->sendRaw($cmd);
        $this->getResponse();
    }

    private function sendRaw(string $data) {
        fputs($this->connection, $data . "\r\n");
    }

    private function getResponse() {
        $response = "";
        while ($str = fgets($this->connection, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) === " ") break;
        }
        $code = (int)substr($response, 0, 3);
        if ($code >= 400) throw new Exception("SMTP Error: $response");
        return $response;
    }
}
