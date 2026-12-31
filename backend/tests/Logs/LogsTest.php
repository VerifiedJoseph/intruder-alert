<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use MockFileSystem\MockFileSystem as mockfs;
use IntruderAlert\Config;
use IntruderAlert\Logger;
use IntruderAlert\Logs\Logs;

#[CoversClass(Logs::class)]
#[UsesClass(Config::class)]
#[UsesClass(Logger::class)]
#[UsesClass(IntruderAlert\Helper\Output::class)]
#[UsesClass(IntruderAlert\Helper\Timer::class)]
#[UsesClass(IntruderAlert\Helper\Convert::class)]
#[UsesClass(IntruderAlert\Logs\LineExtractor::class)]
class LogsTest extends AbstractTestCase
{
    /** @var array<int, array<string, string>> $lines Test log lines */
    private array $lines = [];

    public function setUp(): void
    {
        $data = (string) file_get_contents('./backend/tests/files/log-lines.json');
        $this->lines = json_decode($data, associative: true);
    }

    public function tearDown(): void
    {
        stream_context_set_default(
            [
                'mfs' => [
                    'fopen_fail' => false,
                ]
            ]
        );
    }

    /**
     * @return Config&PHPUnit\Framework\MockObject\Stub
     */
    private function createConfigStub(): Config
    {
        $config = $this->createStub(Config::class);
        $config->method('getTimezone')->willReturn('UTC');
        $config->method('getSystemLogTimezone')->willReturn('UTC');

        return $config;
    }

    /**
     * Test class with the logs folder
     */
    public function testLogsClassWithLogsFolder(): void
    {
        $this->expectOutputRegex('/Found 2 bans in all files/');

        $config = $this->createConfigStub();
        $config->method('getLogFolder')->willReturn('./backend/tests/files/logs/has-bans');

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertCount(2, $rows);

        foreach ($rows as $index => $row) {
            $this->assertEquals($this->lines[$index]['ip'], $row['ip']);
            $this->assertEquals($this->lines[$index]['jail'], $row['jail']);
            $this->assertEquals($this->lines[$index]['timestamp'], $row['timestamp']);
        }
    }

    /**
     * Test class with a log file that contains two bans
     */
    public function testLogsClassWithHasBansFiles(): void
    {
        $this->expectOutputRegex('/Found 2 bans in all files/');

        $paths = [
            './backend/tests/files/logs/has-bans/fail2ban.log',
            './backend/tests/files/logs/no-bans/fail2ban.log'
        ];

        $config = $this->createConfigStub();
        $config->method('getLogPaths')->willReturn($paths);

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertCount(2, $rows);

        foreach ($rows as $index => $row) {
            $this->assertEquals($this->lines[$index]['ip'], $row['ip']);
            $this->assertEquals($this->lines[$index]['jail'], $row['jail']);
            $this->assertEquals($this->lines[$index]['timestamp'], $row['timestamp']);
        }
    }

    /**
     * Test class with a log file that contains no bans
     */
    public function testLogsClassWithNoBansFile(): void
    {
        $config = $this->createConfigStub();
        $config->method('getLogPaths')->willReturn(['./backend/tests/files/logs/no-bans/fail2ban.log']);

        $this->expectOutputRegex('/Scanned 1 lines and found 0 bans/');

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertSame([], $rows);
    }

    /**
     * Test class with non-existent log file
     */
    public function testLogsClassWithNonExistentLogFile(): void
    {
        $config = $this->createConfigStub();
        $config->method('getLogPaths')->willReturn(['./no-found.log']);

        $this->expectOutputRegex('/Failed to read file: .\/no-found\.log/');

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertSame([], $rows);
    }

    /**
     * Test `process()` with empty log file
     */
    public function testProcessWithEmptyLogFile(): void
    {
        mockfs::create();
        $file = mockfs::getUrl('/empty.log');
        touch($file);

        //$logs = sprintf('%s,./backend/tests/files/logs/has-bans/fail2ban.log', $file);
        $config = $this->createConfigStub();
        $config->method('getLogPaths')->willReturn([$file]);

        $this->expectOutputRegex('/File is empty: mfs:\/\/\/empty.log/');

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertSame([], $rows);
    }

    /**
     * Test `process()` with log file that can't be opened
     */
    public function testProcessFailedToOpen(): void
    {
        mockfs::create();
        $file = mockfs::getUrl('/file.log');
        file_put_contents($file, 'hello');

        $config = $this->createConfigStub();
        $config->method('getLogPaths')->willReturn([$file]);

        stream_context_set_default(
            [
                'mfs' => [
                    'fopen_fail' => true,
                ]
            ]
        );

        $this->expectOutputRegex('/Failed to open file: mfs:\/\/\/file\.log/');

        $logs = new Logs($config, self::$logger);
        $rows = $logs->process();

        $this->assertSame([], $rows);
    }
}
