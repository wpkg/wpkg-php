<?php namespace WPKG\Drivers\XML;

/**
 * Class ProfilesXML class with all basic parameters
 *
 * @link https://wpkg.org/Profiles.xml
 * @package WPKG\Classes\Profiles
 */
class Profiles
{
    /**
     * Current namespace
     * @var string
     */
    const ROOT = 'profiles:profiles';

    /**
     * List of attributes
     * @var array
     */
    const ROOT_ATTRIBUTES = [
        'xmlns:profiles' => 'http://www.wpkg.org/profiles',
        'xmlns:wpkg' => 'http://www.wpkg.org/wpkg',
        'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
        'xsi:schemaLocation' => 'http://www.wpkg.org/profiles xsd/profiles.xsd'
    ];

    /**
     * XSD schema of XML
     * @var string
     */
    const XSD = __DIR__ . '/../../../resources/xsd/profiles.xsd';

    public function import(array $array): \WPKG\Interfaces\Profiles
    {
        $profiles = new \WPKG\Profiles();
        foreach (Elements::all($array) as $item) {
            $profile = new \WPKG\Profile();
            $profile->with('id', Elements::requireAttribute($item['@attributes'] ?? [], 'id'));
            foreach (['package' => ['packages', 'package-id'], 'depends' => ['depends', 'profile-id']] as $element => [$key, $attribute]) {
                $values = [];
                foreach (Elements::all($item[$element] ?? []) as $entry) {
                    $values[] = Elements::requireAttribute($entry['@attributes'] ?? [], $attribute);
                }
                if ($values !== []) {
                    $profile->with($key, count($values) === 1 ? $values[0] : $values);
                }
            }
            $profiles->setProfile($profile);
        }
        return $profiles;
    }
}
