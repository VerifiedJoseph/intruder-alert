<?php

declare(strict_types=1);

namespace IntruderAlert\List;

class Networks extends AbstractList
{
    /** {@inheritDoc} */
    protected array $data = [
        'mostBanned' => '',
        'list' => []
    ];

    /** {@inheritDoc} */
    protected ?string $mostBannedParam = 'number';

    /** {@inheritDoc} */
    public function addIp(array $ip): void
    {
        $number = $ip['network']['number'];

        if (array_key_exists($number, $this->data['list']) === false) {
            $this->data['list'][$number] = [
                'name' => $ip['network']['name'],
                'number' => $ip['network']['number'],
                'bans' => 1,
                'ipCount' => 1,
            ];

            $this->addUniqueIp($number, $ip['address']);
        } else {
            $this->data['list'][$number]['bans']++;

            if ($this->isUniqueIp($number, $ip['address']) === false) {
                $this->addUniqueIp($number, $ip['address']);
                $this->data['list'][$number]['ipCount']++;
            }
        }
    }
}
