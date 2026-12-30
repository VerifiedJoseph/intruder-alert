<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use IntruderAlert\Logs\LineExtractor;

#[CoversClass(LineExtractor::class)]
class LineExtractorTest extends AbstractTestCase
{
    /** @var array<int, array<string, string>> $lines Test log lines */
    private array $lines = [];

    public function setUp(): void
    {
        $data = (string) file_get_contents('./backend/tests/files/log-lines.json');
        $this->lines = json_decode($data, associative: true);
    }

    /**
     * Test class with an IPv4 ban
     */
    public function testIpv4Ban(): void
    {
        $line = new LineExtractor($this->lines[0]['line']);

        $this->assertTrue($line->hasBan());
        $this->assertEquals($this->lines[0]['ip'], $line->getIp());
        $this->assertEquals($this->lines[0]['jail'], $line->getJail());
        $this->assertEquals($this->lines[0]['timestamp'], $line->getTimestamp());
    }

    /**
     * Test class with an IPv6 ban
     */
    public function testIpv6Ban(): void
    {
        $line = new LineExtractor($this->lines[1]['line']);

        $this->assertTrue($line->hasBan());
        $this->assertEquals($this->lines[1]['ip'], $line->getIp());
        $this->assertEquals($this->lines[1]['jail'], $line->getJail());
        $this->assertEquals($this->lines[1]['timestamp'], $line->getTimestamp());
    }

    /**
     * Test class with a line that does not contain a ban
     */
    public function testNoBanLine(): void
    {
        $line = new LineExtractor($this->lines[2]['line']);
        $this->assertFalse($line->hasBan());
    }

    /**
     * Test class with a line containing a malformed IP address
     */
    public function testMalformedLine(): void
    {
        $logLine = '2023-02-05 00:06:57,449 fail2ban.actions        [40619]: NOTICE  [sshd] Ban 81._2.69.144';

        $line = new LineExtractor($logLine);
        $this->assertFalse($line->hasBan());
    }
}
