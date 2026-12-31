<?php

declare(strict_types=1);

namespace IntruderAlert\App;

use IntruderAlert\Config;
use IntruderAlert\Logger;

abstract class AbstractApp
{
    /** @var Config $config */
    protected Config $config;

    /** @var Logger $logger */
    protected Logger $logger;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
        $this->logger = new Logger(
            $this->config->getTimezone(),
            $this->config->getLoggingLevel()
        );
    }
}
