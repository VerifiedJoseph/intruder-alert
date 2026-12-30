<?php

declare(strict_types=1);

namespace IntruderAlert\Logs;

/**
 * Class for extracting Fail2ban ban details from a log file line
 */
class LineExtractor
{
    /** @var string $regex Regex for finding bans in a log ine */
    private $regex = <<<REGEX
     /(?<timestamp>[0-9]{4}-[0-9]{2}-[0-9]{2}\ [0-9]{2}:[0-9]{2}:[0-9]{2})
     ,[0-9]+\ fail2ban*.+
     \[(?<jail>.+)]\ 
     Ban\ (?<ip>[0-9a-z.:]+)
     /ix
    REGEX;

    /** @var boolean $foundBan Boolean indicating if a ban was found */
    private bool $foundBan = false;

    /** @var string $ip IP address */
    private string $ip = '';

    /** @var string $jail Jail */
    private string $jail = '';

    /** @var string $timestamp Timestamp */
    private string $timestamp = '';

    public function __construct(string $line)
    {
        $this->process($line);
    }

    /**
     * Returns IP address
     */
    public function getIp(): string
    {
        return $this->ip;
    }

    /**
     * Returns jail
     */
    public function getJail(): string
    {
        return $this->jail;
    }

    /**
     * Returns timestamp
     */
    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    /**
     * Returns boolean indicating a ban was found
     */
    public function hasBan(): bool
    {
        return $this->foundBan;
    }

    /**
     * Extract details from log line with regex
     */
    private function process(string $line): void
    {
        preg_match($this->regex, $line, $match);

        if ($match !== [] && filter_var($match['ip'], FILTER_VALIDATE_IP) !== false) {
            $this->foundBan = true;
            $this->ip = $match['ip'];
            $this->jail = $match['jail'];
            $this->timestamp = $match['timestamp'];
        }
    }
}
