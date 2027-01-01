<?php namespace WPKG\Drivers\XML;

/**
 * Class ConfigXML class with all basic parameters
 *
 * @link https://wpkg.org/Config.xml
 * @package WPKG\Drivers\XML
 */
class Config
{
    /**
     * Current namespace
     * @var string
     */
    const ROOT = 'config';

    /**
     * List of attributes
     * @var array
     */
    const ROOT_ATTRIBUTES = [
        'xmlns' => 'http://www.wpkg.org/config',
        'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
        'xsi:schemaLocation' => 'http://www.wpkg.org/config xsd/config.xsd'
    ];

    /**
     * XSD schema of XML
     * @var string
     */
    const XSD = __DIR__ . '/../../../resources/xsd/config.xsd';

    public function import(array $array): \WPKG\Interfaces\Config
    {
        $config = new \WPKG\Config();
        foreach (Elements::all($array['param'] ?? []) as $param) {
            $attrs = $param['@attributes'] ?? [];
            $config->with(Elements::requireAttribute($attrs, 'name'), Elements::requireAttribute($attrs, 'value'));
        }
        // Older versions of this library emitted variables directly under <config>.
        foreach (array_merge(Elements::all($array['variables']['variable'] ?? []), Elements::all($array['variable'] ?? [])) as $variable) {
            $attrs = $variable['@attributes'] ?? [];
            $config->withVariable(
                Elements::requireAttribute($attrs, 'name'),
                Elements::requireAttribute($attrs, 'value'),
                $attrs['os'] ?? null,
                $attrs['architecture'] ?? null
            );
        }
        return $config;
    }
}
