<?php namespace WPKG\Drivers;

use WPKG\Drivers\AD\Config;
use WPKG\Interfaces\Import;

class ADImport implements Import
{
    /**
     * Load additional methods
     */
    use Config;

    /**
     * ADImport constructor.
     * @param array $config
     */
    public function __construct(#[\SensitiveParameter] array $config = [])
    {
        if (!empty($config)) $this->setConfig($config);
    }

    /**
     * Build WPKG object from data stored in AD
     *
     * @param   $mode - Work mode, only Hosts available yet
     * @return  mixed
     */
    public function import($mode)
    {
        if (!is_string($mode) || strtolower($mode) !== 'hosts') {
            throw new \InvalidArgumentException('Unsupported WPKG AD import mode.');
        }
        return (new AD\Hosts($this->getConfig()))->import();
    }
}
