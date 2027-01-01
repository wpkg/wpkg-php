<?php namespace WPKG;

use PHPUnit\Framework\TestCase;

final class PackageTest extends TestCase
{
    public function testPackageStoresOptionalFieldsAndKeepsExplicitZero(): void
    {
        $package = new Package();
        self::assertSame([], $package->getCurrent());
        self::assertSame([], $package->getVariables());
        self::assertSame([], $package->getInclude());
        self::assertSame([], $package->getCommand());
        self::assertSame([], $package->getCheck('unknown'));
        self::assertFalse($package->getParam('revision'));
        self::assertSame($package, $package->with('id', 'editor')->with('revision', '7')->with('ignored', 'x'));
        self::assertSame('7', $package->getParam('revision'));
        self::assertFalse($package->getParam('ignored'));
        $exits = new PackageCheckExits();
        self::assertSame($exits, $exits->add('0', false));
        $exits->add('2', true)->add('3');
        self::assertSame($package, $package->withCommand('install', '0', 'setup', $exits));
        $package->withCommand('remove')->withCheck('file', 'exists', 'editor.exe', '0')->withCheck('file', 'exists', 'helper.exe');
        $package->withVariable('DIR', 'C:\\App', 'Windows', 'x64')->withVariable('ENV', '0')->withInclude('helper');

        self::assertSame([
            'install' => [['cmd' => '0', 'include' => 'setup', 'exits' => [
                ['code' => '0', 'reboot' => false], ['code' => '2', 'reboot' => true], ['code' => '3'],
            ]]],
            'remove' => [[]],
        ], $package->getCommand());
        self::assertSame([['cmd' => '0', 'include' => 'setup', 'exits' => $exits->get()]], $package->getCommand('install'));
        self::assertSame([], $package->getCommand('missing'));
        self::assertSame([
            ['condition' => 'exists', 'path' => 'editor.exe', 'value' => '0'],
            ['condition' => 'exists', 'path' => 'helper.exe'],
        ], $package->getCheck('file'));
        self::assertSame(['file' => $package->getCheck('file')], $package->getCheck());
        self::assertSame([
            ['name' => 'DIR', 'value' => 'C:\\App', 'os' => 'Windows', 'architecture' => 'x64'],
            ['name' => 'ENV', 'value' => '0'],
        ], $package->getVariables());
        self::assertSame(['helper'], $package->getInclude());
        self::assertSame($package->getCurrent(), $package->getParam());

        $packages = new Packages();
        self::assertSame([], $packages->getPackage());
        self::assertFalse($packages->getPackage('editor'));
        self::assertSame($packages, $packages->setPackage($package));
        self::assertSame(0, $packages->getPackage('editor'));
        self::assertSame(['package' => [$package->getCurrent()]], $packages->getPackage());
    }
}
