<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class RtspPreview
{
    private ?string $ffmpegResolved = null;

    private bool $ffmpegLookedUp = false;

    /**
     * @return array{ok: bool, message: string}
     */
    public function probe(string $url): array
    {
        $parts = $this->parse($url);
        if ($parts === null) {
            return ['ok' => false, 'message' => 'Enter a valid RTSP URL from the NVR.'];
        }

        $timeout = max(2, (int) config('cameras.probe_timeout_seconds', 5));
        $opened = $this->open($parts, $timeout);
        if (isset($opened['error'])) {
            return $opened['error'];
        }

        $socket = $opened['socket'];
        try {
            $this->send($socket, $this->request('DESCRIBE', $parts['uri'], 1));
            $response = $this->readResponse($socket, $timeout);
            $code = $this->statusCode($response);
        } finally {
            fclose($socket);
        }

        if ($code === 401) {
            $challenge = $this->parseAuthenticate($response);
            if ($challenge === null || $parts['user'] === '') {
                return ['ok' => false, 'message' => 'This camera requires a username and password in the RTSP URL.'];
            }

            $authorization = $this->authorizationLine(
                'DESCRIBE',
                $parts['uri'],
                $parts['user'],
                $parts['pass'],
                $challenge
            );
            $opened = $this->open($parts, $timeout);
            if (isset($opened['error'])) {
                return $opened['error'];
            }
            $socket = $opened['socket'];
            try {
                $this->send($socket, $this->request('DESCRIBE', $parts['uri'], 1, $authorization));
                $response = $this->readResponse($socket, $timeout);
                $code = $this->statusCode($response);
            } finally {
                fclose($socket);
            }
        }

        return $this->interpret($code, $response, $parts['host'], $parts['port']);
    }

    /**
     * @param  array{scheme: string, host: string, port: int}  $parts
     * @return array{socket: resource}|array{error: array{ok: bool, message: string}}
     */
    private function open(array $parts, int $timeout): array
    {
        $remote = ($parts['scheme'] === 'rtsps' ? 'ssl' : 'tcp').'://'.$parts['host'].':'.$parts['port'];
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
        if ($socket === false) {
            $refused = $errno === 10061 || $errno === 111 || stripos((string) $errstr, 'refused') !== false;

            return ['error' => [
                'ok' => false,
                'message' => $refused
                    ? 'Port '.$parts['port'].' on '.$parts['host'].' refused the connection.'
                    : 'No reply from '.$parts['host'].':'.$parts['port'].'. Check that this PC and the NVR are on the same network.',
            ]];
        }

        stream_set_timeout($socket, $timeout);

        return ['socket' => $socket];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function captureSnapshot(string $url, string $target): array
    {
        $binary = $this->ffmpegBinary();
        if ($binary === null) {
            return [
                'ok' => false,
                'message' => 'FFmpeg is not installed on this server, so the browser cannot draw the picture yet.',
            ];
        }

        $directory = dirname($target);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return ['ok' => false, 'message' => 'The preview folder could not be created.'];
        }

        $process = new Process([
            $binary,
            '-hide_banner',
            '-loglevel', 'error',
            '-rtsp_transport', 'tcp',
            '-i', $url,
            '-an',
            '-frames:v', '1',
            '-y',
            $target,
        ]);
        $process->setTimeout(20);
        $process->run();

        if ($process->isSuccessful() && is_file($target) && filesize($target) > 0) {
            return ['ok' => true, 'message' => 'A picture was captured from the camera.'];
        }

        @unlink($target);
        $error = trim($process->getErrorOutput());

        return [
            'ok' => false,
            'message' => $error === ''
                ? 'FFmpeg could not capture a picture from this RTSP URL.'
                : $this->redact($error, $url),
        ];
    }

    public function stream(string $url): StreamedResponse
    {
        $binary = $this->ffmpegBinary();
        if ($binary === null) {
            throw new RuntimeException('FFmpeg is not installed on this server, so the browser cannot play this RTSP stream.');
        }

        $process = new Process([
            $binary,
            '-hide_banner',
            '-loglevel', 'error',
            '-rtsp_transport', 'tcp',
            '-i', $url,
            '-an',
            '-r', '8',
            '-q:v', '6',
            '-f', 'mpjpeg',
            'pipe:1',
        ]);
        $process->setTimeout(null);
        $process->setIdleTimeout(null);
        $process->start();

        $preface = '';
        $started = microtime(true);
        while ($process->isRunning() && $preface === '' && (microtime(true) - $started) < 20) {
            $preface .= $process->getIncrementalOutput();
            if ($preface === '') {
                usleep(100000);
            }
        }

        if ($preface === '') {
            $error = trim($process->getIncrementalErrorOutput().$process->getErrorOutput());
            if ($process->isRunning()) {
                $process->stop(1);
            }

            throw new RuntimeException($this->redact(
                $error !== '' ? $error : 'FFmpeg did not receive a picture from the camera.',
                $url
            ));
        }

        return response()->stream(function () use ($process, $preface) {
            @set_time_limit(0);
            if (function_exists('apache_setenv')) {
                @apache_setenv('no-gzip', '1');
            }
            @ini_set('zlib.output_compression', '0');
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            echo $preface;
            @flush();

            try {
                while ($process->isRunning()) {
                    if (connection_aborted()) {
                        break;
                    }
                    $chunk = $process->getIncrementalOutput();
                    if ($chunk !== '') {
                        echo $chunk;
                        @flush();
                    } else {
                        usleep(40000);
                    }
                }
                $tail = $process->getIncrementalOutput();
                if ($tail !== '') {
                    echo $tail;
                    @flush();
                }
            } finally {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
        }, 200, [
            'Content-Type' => 'multipart/x-mixed-replace; boundary=ffmpeg',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function ffmpegBinary(): ?string
    {
        if ($this->ffmpegLookedUp) {
            return $this->ffmpegResolved;
        }

        $this->ffmpegLookedUp = true;
        $configured = config('cameras.ffmpeg_path');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $this->ffmpegResolved = $configured;
        }

        $found = (new ExecutableFinder())->find('ffmpeg', null, [
            'C:\\laragon\\bin\\ffmpeg\\bin',
            'C:\\ffmpeg\\bin',
        ]);

        return $this->ffmpegResolved = ($found !== null && $found !== '') ? $found : null;
    }

    public function maskedUrl(string $url): string
    {
        $masked = preg_replace('#//([^:/@]+):([^@]+)@#', '//$1:••••@', $url);

        return is_string($masked) ? $masked : $url;
    }

    /**
     * @return array{scheme: string, host: string, port: int, user: string, pass: string, uri: string}|null
     */
    public function parse(string $url): ?array
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\r\n\s]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if (! in_array($scheme, ['rtsp', 'rtsps'], true) || $host === '') {
            return null;
        }
        if (! preg_match('/^[A-Za-z0-9.\-]+$/', $host) && ! filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $port = (int) ($parts['port'] ?? 554);
        if ($port < 1 || $port > 65535) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }
        if (isset($parts['query']) && $parts['query'] !== '') {
            $path .= '?'.$parts['query'];
        }

        return [
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'user' => rawurldecode((string) ($parts['user'] ?? '')),
            'pass' => rawurldecode((string) ($parts['pass'] ?? '')),
            'uri' => $scheme.'://'.$host.':'.$port.$path,
        ];
    }

    /**
     * @param  array{type?: string, realm?: string, nonce?: string, opaque?: string, qop?: string}  $challenge
     */
    public function authorizationLine(string $method, string $uri, string $username, string $password, array $challenge, ?string $nc = null, ?string $cnonce = null): string
    {
        if (($challenge['type'] ?? 'digest') === 'basic') {
            return 'Basic '.base64_encode($username.':'.$password);
        }

        $realm = (string) ($challenge['realm'] ?? '');
        $nonce = (string) ($challenge['nonce'] ?? '');
        $ha1 = md5($username.':'.$realm.':'.$password);
        $ha2 = md5($method.':'.$uri);
        $qop = $this->qop($challenge);

        if ($qop === 'auth') {
            $nc = $nc ?: '00000001';
            $cnonce = $cnonce ?: bin2hex(random_bytes(8));
            $response = md5($ha1.':'.$nonce.':'.$nc.':'.$cnonce.':'.$qop.':'.$ha2);
            $header = sprintf(
                'Digest username="%s", realm="%s", nonce="%s", uri="%s", response="%s", qop=%s, nc=%s, cnonce="%s"',
                $this->quote($username),
                $this->quote($realm),
                $this->quote($nonce),
                $this->quote($uri),
                $response,
                $qop,
                $nc,
                $cnonce
            );
        } else {
            $response = md5($ha1.':'.$nonce.':'.$ha2);
            $header = sprintf(
                'Digest username="%s", realm="%s", nonce="%s", uri="%s", response="%s"',
                $this->quote($username),
                $this->quote($realm),
                $this->quote($nonce),
                $this->quote($uri),
                $response
            );
        }

        if (! empty($challenge['opaque'])) {
            $header .= ', opaque="'.$this->quote((string) $challenge['opaque']).'"';
        }

        return $header;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function interpret(?int $code, string $response, string $host, int $port): array
    {
        if ($code === null) {
            return ['ok' => false, 'message' => 'The device at '.$host.':'.$port.' opened the port but did not speak RTSP.'];
        }
        if ($code === 401) {
            return ['ok' => false, 'message' => 'The camera refused the username or password in the RTSP URL.'];
        }
        if ($code === 404) {
            return ['ok' => false, 'message' => 'The camera is online, but this RTSP path was not found. Check the channel number.'];
        }
        if ($code !== 200) {
            return ['ok' => false, 'message' => 'The camera at '.$host.':'.$port.' answered with RTSP status '.$code.'.'];
        }

        $codec = null;
        if (preg_match('/a=rtpmap:\d+\s+([A-Za-z0-9]+)/i', $response, $match)) {
            $codec = strtoupper($match[1]);
        }
        $hasVideo = str_contains($response, 'm=video') || $codec !== null;
        if (! $hasVideo) {
            return ['ok' => false, 'message' => 'The camera answered, but the stream description has no video.'];
        }

        $detail = $codec ? ' Video: '.$codec.'.' : '';

        return ['ok' => true, 'message' => 'The camera answered from '.$host.':'.$port.'.'.$detail];
    }

    private function request(string $method, string $uri, int $sequence, ?string $authorization = null): string
    {
        $lines = [
            $method.' '.$uri.' RTSP/1.0',
            'CSeq: '.$sequence,
            'User-Agent: ANPOR-SMS',
            'Accept: application/sdp',
        ];
        if ($authorization !== null) {
            $lines[] = 'Authorization: '.$authorization;
        }

        return implode("\r\n", $lines)."\r\n\r\n";
    }

    /**
     * @param  resource  $socket
     */
    private function send($socket, string $payload): void
    {
        $written = 0;
        $length = strlen($payload);
        while ($written < $length) {
            $sent = fwrite($socket, substr($payload, $written));
            if ($sent === false || $sent === 0) {
                break;
            }
            $written += $sent;
        }
    }

    /**
     * @param  resource  $socket
     */
    private function readResponse($socket, int $timeout): string
    {
        $data = '';
        $started = microtime(true);

        while ((microtime(true) - $started) < $timeout) {
            $chunk = fread($socket, 4096);
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($socket);
                if (($meta['timed_out'] ?? false) || ($meta['eof'] ?? false)) {
                    break;
                }
                usleep(20000);

                continue;
            }

            $data .= $chunk;
            $split = strpos($data, "\r\n\r\n");
            $separator = 4;
            if ($split === false) {
                $split = strpos($data, "\n\n");
                $separator = 2;
            }
            if ($split === false) {
                continue;
            }

            $headers = substr($data, 0, $split);
            $body = substr($data, $split + $separator);
            $length = 0;
            if (preg_match('/Content-Length:\s*(\d+)/i', $headers, $match)) {
                $length = (int) $match[1];
            }
            if (strlen($body) >= $length) {
                break;
            }
        }

        return $data;
    }

    private function statusCode(string $response): ?int
    {
        if (! preg_match('#^RTSP/\d\.\d\s+(\d{3})#', $response, $match)) {
            return null;
        }

        return (int) $match[1];
    }

    /**
     * @return array{type: string, realm?: string, nonce?: string, opaque?: string, qop?: string}|null
     */
    private function parseAuthenticate(string $response): ?array
    {
        if (preg_match('/WWW-Authenticate:\s*Digest\s+([^\r\n]+)/i', $response, $match)) {
            $params = ['type' => 'digest'];
            preg_match_all('/(\w+)=("([^"]*)"|([^,\s]+))/', $match[1], $pairs, PREG_SET_ORDER);
            foreach ($pairs as $pair) {
                $params[strtolower($pair[1])] = $pair[3] !== '' ? $pair[3] : ($pair[4] ?? '');
            }

            return $params;
        }

        if (preg_match('/WWW-Authenticate:\s*Basic/i', $response)) {
            return ['type' => 'basic'];
        }

        return null;
    }

    /**
     * @param  array{qop?: string}  $challenge
     */
    private function qop(array $challenge): ?string
    {
        if (empty($challenge['qop'])) {
            return null;
        }

        $options = array_map('trim', explode(',', (string) $challenge['qop']));

        return in_array('auth', $options, true) ? 'auth' : null;
    }

    private function quote(string $value): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }

    private function redact(string $text, string $url): string
    {
        $text = str_replace($url, $this->maskedUrl($url), $text);
        $redacted = preg_replace('#rtsp://([^:/@\s]+):([^@\s]+)@#i', 'rtsp://$1:••••@', $text);

        return mb_substr(is_string($redacted) ? $redacted : $text, 0, 400);
    }
}
