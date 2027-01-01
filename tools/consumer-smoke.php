<?php

use Composer\InstalledVersions;
use WPKG\Config;
use WPKG\Drivers\XML;
use WPKG\Host;
use WPKG\Package;
use WPKG\Profile;

require ($argv[1] ?? throw new InvalidArgumentException('Pass the consumer vendor/autoload.php path.'));

$packageRoot = realpath(InstalledVersions::getInstallPath('wpkg/wpkg-php'));
$cases = [
    XML\Config::XSD => (new Config())->with('debug', true),
    XML\Hosts::XSD => (new Host())->with('name', 'workstation')->with('profile-id', 'desktop'),
    XML\Packages::XSD => (new Package())->with('id', 'editor')->with('name', 'Editor')->with('revision', '1'),
    XML\Profiles::XSD => (new Profile())->with('id', 'desktop')->with('packages', 'editor'),
];
foreach ($cases as $schema => $model) {
    $path = realpath($schema);
    if ($path === false || !str_starts_with($path, $packageRoot . '/resources/xsd/')) {
        throw new RuntimeException("Schema missing from the installed library: $schema");
    }
    $document = new DOMDocument();
    if (!$document->loadXML($model->show(), LIBXML_NONET) || !$document->schemaValidate($path)) {
        throw new RuntimeException("XML failed validation against $path");
    }
    echo basename($path), " validated from the installed library\n";
}
