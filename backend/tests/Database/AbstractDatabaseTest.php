<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use IntruderAlert\Database\AbstractDatabase;
use IntruderAlert\Exception\AppException;
use IntruderAlert\Logger;

#[CoversClass(IntruderAlert\Database\AbstractDatabase::class)]
#[UsesClass(IntruderAlert\Logger::class)]
#[UsesClass(IntruderAlert\Helper\File::class)]
#[UsesClass(IntruderAlert\Helper\Output::class)]
#[UsesClass(IntruderAlert\Exception\AppException::class)]
class AbstractDatabaseTest extends AbstractTestCase
{
    private function createDatabaseClass(string $databasePath): void
    {
        new class ($databasePath, new Logger('UTC')) extends AbstractDatabase
        {
            public function lookup(string $address): array
            {
                return [];
            }
        };
    }

    /**
     * Test `load()` with non-existent database file
     */
    public function testLoadWithNonExistentFile(): void
    {
        $this->expectException(AppException::class);
        $this->expectExceptionMessage('GeoLite2 database not found: ./non-existent-db.mmdb');

        $this->createDatabaseClass('./non-existent-db.mmdb');
    }

    /**
     * Test `load()` with invalid database file
     */
    public function testLoadWithInvalidFile(): void
    {
        $this->expectException(AppException::class);
        $this->expectExceptionMessage(
            'GeoLite2 database is invalid: ./backend/tests/files/checksum/GeoLite2-ASN.checksum'
        );

        $this->createDatabaseClass('./backend/tests/files/checksum/GeoLite2-ASN.checksum');
    }
}
