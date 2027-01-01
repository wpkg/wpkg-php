<?php namespace WPKG\Drivers\AD;

use \WPKG\Host;

class Hosts extends \WPKG\Hosts implements \WPKG\Interfaces\Hosts
{
    /**
     * Load additional methods
     */
    use Config, AD;

    /**
     * Hosts constructor.
     *
     * @param   array $config
     */
    public function __construct(#[\SensitiveParameter] array $config = [])
    {
        if (!empty($config)) {
            $this->setConfig($config);
        }
    }

    /**
     * Import computers from Active Directory
     *
     * @return  $this
     * @throws  \Exception
     */

    public function import()
    {
        $connection = $this->connection ??= $this->connect();
        $computers = $connection->query()
            ->whereEquals('objectClass', 'computer')
            ->select(['dNSHostName'])
            ->paginate();

        foreach ($computers as $computer) {
            $name = $computer['dnshostname'][0] ?? null;
            if (!is_string($name) || $name === '') {
                continue;
            }
            $this->setHost((new Host())->with('name', $name)->with('profile-id', 'default'));
        }
        return $this;
    }
}
