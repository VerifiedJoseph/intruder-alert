<?php

declare(strict_types=1);

namespace IntruderAlert\Database;

use IntruderAlert\Logger;
use IntruderAlert\Helper\File;
use GeoIp2\Database\Reader;
use MaxMind\Db\Reader\InvalidDatabaseException;
use IntruderAlert\Exception\AppException;

abstract class AbstractDatabase
{
    /** @var Reader $reader GeoIP2 database reader */
    protected Reader $reader;

    /** @var Logger $logger */
    protected Logger $logger;

    /**
     * @param string $path GeoIP database path
     * @param Logger $logger Logger class instance
     */
    public function __construct(string $path, Logger $logger)
    {
        $this->logger = $logger;
        $this->load($path);
    }

    /**
     * Load database
     * @param string $path
     * @throws AppException if database is not found
     * @throws AppException if database is invalid
     */
    protected function load(string $path): void
    {
        try {
            if (File::exists($path) === false) {
                throw new AppException('GeoLite2 database not found: ' . $path);
            }

            $this->reader = new Reader($path);
        } catch (InvalidDatabaseException) {
            throw new AppException('GeoLite2 database is invalid: ' . $path);
        }
    }

    /**
     * Lookup details for an IP address
     *
     * @param string $address IP address
     * @return array<mixed>
     */
    abstract public function lookup(string $address): array;
}
