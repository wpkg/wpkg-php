<?php namespace WPKG\Drivers\XML;

use WPKG\PackageCheckExits;

/**
 * Class PackagesXML class with all basic parameters
 *
 * @link https://wpkg.org/Packages.xml
 * @package WPKG\Drivers\XML
 */
class Packages
{
    /**
     * Current namespace
     * @var string
     */
    const ROOT = 'packages:packages';

    /**
     * List of attributes
     * @var array
     */
    const ROOT_ATTRIBUTES = [
        'xmlns:packages' => 'http://www.wpkg.org/packages',
        'xmlns:wpkg' => 'http://www.wpkg.org/wpkg',
        'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
        'xsi:schemaLocation' => 'http://www.wpkg.org/packages xsd/packages.xsd'
    ];

    /**
     * XSD schema of XML
     * @var string
     */
    const XSD = __DIR__ . '/../../../resources/xsd/packages.xsd';

    public function import(array $array): \WPKG\Interfaces\Packages
    {
        $packages = new \WPKG\Packages();
        foreach (Elements::all($array) as $item) {
            $package = new \WPKG\Package();
            $attrs = $item['@attributes'] ?? [];
            $package->with('id', Elements::requireAttribute($attrs, 'id'));
            foreach (\WPKG\Package::KEYS as $key) {
                if ($key !== 'id' && isset($attrs[$key])) {
                    $package->with($key, $attrs[$key]);
                }
            }
            foreach (Elements::all($item['variable'] ?? []) as $variable) {
                $attrs = $variable['@attributes'] ?? [];
                $package->withVariable(
                    Elements::requireAttribute($attrs, 'name'),
                    Elements::requireAttribute($attrs, 'value'),
                    $attrs['os'] ?? null,
                    $attrs['architecture'] ?? null
                );
            }
            foreach (Elements::all($item['include'] ?? []) as $include) {
                $package->withInclude(Elements::requireAttribute($include['@attributes'] ?? [], 'package-id'));
            }
            foreach (Elements::all($item['check'] ?? []) as $check) {
                $attrs = $check['@attributes'] ?? [];
                $package->withCheck(
                    Elements::requireAttribute($attrs, 'type'),
                    Elements::requireAttribute($attrs, 'condition'),
                    Elements::requireAttribute($attrs, 'path'),
                    $attrs['value'] ?? null
                );
            }
            foreach (Elements::all($item['commands'] ?? []) as $commands) {
                foreach (Elements::all($commands['command'] ?? []) as $command) {
                    $this->parseCommand($package, $command);
                }
            }
            foreach (['install', 'upgrade', 'remove', 'downgrade'] as $type) {
                foreach (Elements::all($item[$type] ?? []) as $command) {
                    $this->parseCommand($package, $command, $type);
                }
            }
            $packages->setPackage($package);
        }
        return $packages;
    }

    private function parseCommand(\WPKG\Package $package, array $command, ?string $type = null): void
    {
        $attrs = $command['@attributes'] ?? [];
        $type ??= Elements::requireAttribute($attrs, 'type');
        $exits = [];
        foreach (Elements::all($command['exit'] ?? []) as $element) {
            $exit = $element['@attributes'] ?? [];
            $entry = ['code' => Elements::requireAttribute($exit, 'code')];
            if (isset($exit['reboot'])) {
                $entry['reboot'] = match ($exit['reboot']) {
                    'false', '0' => false,
                    'true', '1' => true,
                    'delayed', 'postponed' => $exit['reboot'],
                    default => throw new \InvalidArgumentException('Unsupported WPKG exit reboot mode.'),
                };
            }
            $exits[] = $entry;
        }
        $package->withCommand(
            $type,
            $attrs['cmd'] ?? null,
            $attrs['include'] ?? null,
            $exits === [] ? null : PackageCheckExits::fromImportedCodes($exits)
        );
    }
}
