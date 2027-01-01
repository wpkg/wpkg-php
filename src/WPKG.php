<?php namespace WPKG;

use WPKG\Drivers\JSON;
use WPKG\Drivers\XML;
use WPKG\Drivers\YAML;

class WPKG
{
    /**
     * List of available types of result
     */
    const TYPES = ['xml', 'yaml', 'json'];

    /**
     * Convert array to config
     *
     * @param   array $array - Data collection for config
     * @param   string $type - Type of result
     * @param   string $mode - Work mode
     * @return  mixed
     */
    public function build(array $array, string $type = 'xml', string $mode = 'Config')
    {
        $factory = match (strtolower($type)) {
            'xml' => new XML(),
            'yaml' => new YAML(),
            'json' => new JSON(),
            default => null,
        };
        if ($factory === null) {
            return false;
        }

        // Convert all boolean variables to text
        array_walk_recursive($array, function (&$value) {
            if (is_bool($value)) {
                $value = $this->bool2text($value);
            }
        });

        // Return object
        return $factory->build($array, $mode);
    }

    /**
     * Small method for converting boolean variables to text equivalent
     *
     * @param   bool $bool - true|false|0|1
     * @return  string
     */
    protected function bool2text(bool $bool): string
    {
        return $bool ? 'true' : 'false';
    }
}
