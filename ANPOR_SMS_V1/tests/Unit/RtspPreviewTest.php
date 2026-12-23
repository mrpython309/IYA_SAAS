<?php

namespace Tests\Unit;

use App\Services\RtspPreview;
use Tests\TestCase;

class RtspPreviewTest extends TestCase
{
    public function test_it_parses_an_rtsp_url_and_hides_the_password(): void
    {
        $preview = new RtspPreview;
        $url = 'rtsp://admin:SecretPass99@192.168.1.50:554/Streaming/Channels/102';

        $parsed = $preview->parse($url);

        $this->assertSame('192.168.1.50', $parsed['host']);
        $this->assertSame(554, $parsed['port']);
        $this->assertSame('admin', $parsed['user']);
        $this->assertSame('SecretPass99', $parsed['pass']);
        $this->assertSame('rtsp://192.168.1.50:554/Streaming/Channels/102', $parsed['uri']);
        $this->assertSame('rtsp://admin:••••@192.168.1.50:554/Streaming/Channels/102', $preview->maskedUrl($url));
        $this->assertNull($preview->parse('http://192.168.1.50/live'));
    }

    public function test_digest_login_matches_the_standard_response(): void
    {
        $line = (new RtspPreview)->authorizationLine(
            'GET',
            '/dir/index.html',
            'Mufasa',
            'Circle Of Life',
            [
                'type' => 'digest',
                'realm' => 'testrealm@host.com',
                'nonce' => 'dcd98b7102dd2f0e8b11d0f600bfb0c093',
                'qop' => 'auth',
            ],
            '00000001',
            '0a4f113b'
        );

        $this->assertStringContainsString('response="6629fae49393a05397450978507c4ef1"', $line);
    }

    public function test_a_closed_port_is_reported_as_unreachable(): void
    {
        config(['cameras.probe_timeout_seconds' => 2]);

        $result = (new RtspPreview)->probe('rtsp://admin:secret@127.0.0.1:1/Streaming/Channels/101');

        $this->assertFalse($result['ok']);
        $this->assertStringNotContainsString('secret', $result['message']);
    }
}
