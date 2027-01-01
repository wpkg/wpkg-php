<?php namespace WPKG\Drivers\XML;

/**
 * Class HostsXML class with all basic parameters
 *
 * @link https://wpkg.org/Hosts.xml
 * @package WPKG\Drivers\XML
 */
class Hosts extends \WPKG\Hosts
{
    /**
     * Current namespace
     * @var string
     */
    const ROOT = 'hosts:wpkg';

    /**
     * List of attributes
     * @var array
     */
    const ROOT_ATTRIBUTES = [
        'xmlns:hosts' => 'http://www.wpkg.org/hosts',
        'xmlns:wpkg' => 'http://www.wpkg.org/wpkg',
        'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
        'xsi:schemaLocation' => 'http://www.wpkg.org/hosts xsd/hosts.xsd'
    ];

    /**
     * XSD schema of XML
     * @var string
     */
    const XSD = __DIR__ . '/../../../resources/xsd/hosts.xsd';

    public function import(array $array): \WPKG\Interfaces\Hosts
    {
        $hosts = new \WPKG\Hosts();
        foreach (Elements::all($array) as $item) {
            $host = new \WPKG\Host();
            $attrs = $item['@attributes'] ?? [];
            if (isset($attrs['name'])) {
                $host->with('name', $attrs['name']);
            }
            $primary = $attrs['profile-id'] ?? null;
            $profiles = $primary === null ? [] : [$primary];
            foreach (Elements::all($item['profile'] ?? []) as $profile) {
                $reference = $profile['@attributes'] ?? [];
                $profiles[] = $reference['id'] ?? Elements::requireAttribute($reference, 'profile-id');
            }
            if ($profiles !== []) {
                $host->with('profile-id', count($profiles) === 1 ? $profiles[0] : $profiles);
            }
            $hosts->setHost($host);
        }
        return $hosts;
    }
}
