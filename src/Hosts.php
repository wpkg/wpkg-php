<?php namespace WPKG;

/**
 * Class for work with Hosts.xml file or Hosts/ folder
 *
 * @link https://wpkg.org/Hosts.xml
 * @package WPKG
 */
class Hosts extends WPKG implements Interfaces\Hosts
{
    /**
     * Array of hosts
     * @var array
     */
    protected $_hosts = [];

    /**
     * Add new host into the list
     *
     * @param   \WPKG\Interfaces\Host $host
     * @return  $this
     */
    public function setHost(Interfaces\Host $host)
    {
        // Store host object to array
        $this->_hosts['host'][] = $host->getCurrent();
        return $this;
    }

    /**
     * Get array of hosts or single host
     *
     * @param string|null $hostname
     * @return array|int|false Collection, matching index, or false if not found.
     */
    public function getHost(?string $hostname = null)
    {
        if ($hostname === null || $hostname === '') {
            return $this->_hosts;
        }
        foreach ($this->_hosts['host'] ?? [] as $index => $item) {
            if (($item['name'] ?? null) === $hostname) {
                return $index;
            }
        }
        return false;
    }

    /**
     * Show document in required format
     *
     * @param   string $mode
     * @return  bool|string
     */
    public function show(string $mode = 'xml')
    {
        return $this->build($this->_hosts, $mode, 'Hosts');
    }
}
