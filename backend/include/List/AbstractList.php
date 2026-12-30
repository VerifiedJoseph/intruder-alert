<?php

declare(strict_types=1);

namespace IntruderAlert\List;

abstract class AbstractList
{
    /** @var array<string, mixed> $data */
    protected array $data = [
        'mostBanned' => null,
        'list' => []
    ];

    /** @var array<int|string, array<string, true>> $ipList IP addresses for a list, stored as keys */
    protected array $ipList = [];

    /** @var ?string $mostBannedParam Data list parameter to use when calculating the most banned */
    protected ?string $mostBannedParam = null;

    /**
     * Get list
     *
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $this->calculateMostBanned();
        $this->orderList();

        $this->data['list'] = array_values($this->data['list']);

        return $this->data;
    }

    /**
     * Add IP address
     *
     * @param array<string, mixed> $ip IP address details
     */
    abstract public function addIp(array $ip): void;

    /**
     * Get item count for list
     */
    final public function getCount(): int
    {
        return count($this->data['list']);
    }

    /**
     * Calculate most banned
     */
    final protected function calculateMostBanned(): void
    {
        $highest = 0;

        foreach ($this->data['list'] as $item) {
            if ($item['bans'] > $highest) {
                $highest = $item['bans'];
                $this->data['mostBanned'] = $item[$this->mostBannedParam];
            }
        }
    }

    /**
     * Add unique IP address to IP List for list type
     * 
     * @param int|string $key List type
     * @param string $address IP address
     */
    final protected function addUniqueIp(int|string $key, string $address): void
    {
        if (isset($this->ipList[$key][$address]) === false) {
           $this->ipList[$key][$address] = true;
        }
    }

    /**
     * Returns boolean indicating IP address is unique within IP List for a given list type
     * @param int|string $key List type
     * @param string $address IP address
     * @return bool 
     */
    final protected function isUniqueIp(int|string $key, string $address)
    {
        return array_key_exists($address, $this->ipList[$key]);
    }

    /**
     * Order list by bans
     */
    protected function orderList(): void
    {
        $keys = array_column($this->data['list'], 'bans');
        array_multisort($keys, SORT_DESC, $this->data['list']);
    }
}
