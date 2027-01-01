<?php namespace WPKG;

/**
 * Class for work with Packages.xml file
 *
 * @link https://wpkg.org/Packages.xml
 * @package WPKG\Classes\Packages
 */
class Packages extends WPKG implements Interfaces\Packages
{
    /**
     * Array of packages
     * @var array
     */
    protected $_packages = [];

    /**
     * Add package into the array
     *
     * @param   \WPKG\Interfaces\Package $package
     * @return  \WPKG\Interfaces\Packages
     */
    public function setPackage(Interfaces\Package $package): Interfaces\Packages
    {
        // Store package object
        $this->_packages['package'][] = $package->getCurrent();
        return $this;
    }

    /**
     * Get package by package-id or all packages
     *
     * @param   string $package_id
     * @return array|int|false Collection, matching index, or false if not found.
     */
    public function getPackage(?string $package_id = null)
    {
        if ($package_id === null || $package_id === '') {
            return $this->_packages;
        }
        foreach ($this->_packages['package'] ?? [] as $index => $item) {
            if (($item['id'] ?? null) === $package_id) {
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
        return $this->build($this->_packages, $mode, 'Packages');
    }

}
