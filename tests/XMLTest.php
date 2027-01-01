<?php namespace WPKG;

use DOMDocument;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPKG\Drivers\XMLImport;

final class XMLTest extends TestCase
{
    public function testHostsParseSingleAndRepeatedProfilesAndValidate(): void
    {
        $reader = new XMLImport();
        $hosts = $reader->import(<<<'XML'
            <h:wpkg xmlns:h="http://www.wpkg.org/hosts">
                <host name="one" profile-id="base"><profile id="extras"/></host>
                <host name="two" profile-id="base"><profile profile-id="night"/><profile id="extra"/></host>
                <host name="three" profile-id="training"/>
                <host name="four"><profile id="only"/></host>
            </h:wpkg>
            XML);
        self::assertInstanceOf(Hosts::class, $hosts);
        self::assertSame(['host' => [
            ['name' => 'one', 'profile-id' => ['base', 'extras']],
            ['name' => 'two', 'profile-id' => ['base', 'night', 'extra']],
            ['name' => 'three', 'profile-id' => 'training'],
            ['name' => 'four', 'profile-id' => 'only'],
        ]], $hosts->getHost());
        $document = $this->validated($hosts->show(), Drivers\XML\Hosts::XSD, 'wpkg', 'http://www.wpkg.org/hosts');
        self::assertSame('night', $document->getElementsByTagName('profile')->item(1)->getAttribute('id'));
        self::assertSame($hosts->getHost(), $reader->import($hosts->show())->getHost());
        self::assertSame(['host' => [['name' => 'legacy', 'profile-id' => 'default']]],
            $reader->import('<wpkg><host name="legacy" profile-id="default"/></wpkg>')->getHost());
        self::assertSame([], $reader->import('<hosts/>')->getHost());
    }

    public function testProfileReferencesRoundTripInCanonicalAndLegacyForms(): void
    {
        $reader = new XMLImport();
        $profiles = $reader->import(<<<'XML'
            <profiles xmlns="http://www.wpkg.org/profiles">
                <profile id="base"><package package-id="editor"/></profile>
                <profile id="node"><depends profile-id="base"/><depends profile-id="tools"/>
                    <package package-id="office"/><package package-id="mail"/>
                </profile>
                <profile id="tools"><depends profile-id="base"/></profile>
            </profiles>
            XML);
        $expected = ['profile' => [
            ['id' => 'base', 'packages' => 'editor'],
            ['id' => 'node', 'packages' => ['office', 'mail'], 'depends' => ['base', 'tools']],
            ['id' => 'tools', 'depends' => 'base'],
        ]];
        self::assertInstanceOf(Profiles::class, $profiles);
        self::assertEquals($expected, $profiles->getProfile());
        $doc = $this->validated($profiles->show(), Drivers\XML\Profiles::XSD, 'profiles', 'http://www.wpkg.org/profiles');
        self::assertSame(3, $doc->getElementsByTagName('package')->length);
        self::assertEquals($expected, $reader->import($profiles->show())->getProfile());
        self::assertEquals(['profile' => [['id' => 'solo']]], $reader->import('<wpkg><profile id="solo"/></wpkg>')->getProfile());
    }

    public function testLegacyCommandsAndNestedExitCodesRoundTrip(): void
    {
        $reader = new XMLImport();
        $packages = $reader->import(<<<'XML'
            <package id="editor" name="Editor" revision="2" reboot="false" priority="0" execute="once">
                <variable name="DIR" value="C:\Apps" os="Windows" architecture="x64"/>
                <variable name="ZERO" value="0"/>
                <check type="file" condition="exists" path="editor.exe" value="0"/>
                <commands><command type="upgrade" cmd="setup"><exit code="0" reboot="false"/></command></commands>
                <install cmd="setup 1"><exit code="0"/><exit code="3010" reboot="true"/><exit code="3011" reboot="delayed"/><exit code="any" reboot="postponed"/></install>
                <install cmd="setup 2"/>
                <remove cmd="uninstall"/>
                <downgrade include="install"/>
            </package>
            XML);
        self::assertInstanceOf(Packages::class, $packages);
        $expected = ['package' => [[
            'id' => 'editor', 'name' => 'Editor', 'revision' => '2', 'reboot' => 'false', 'priority' => '0', 'execute' => 'once',
            'variables' => [
                ['name' => 'DIR', 'value' => 'C:\Apps', 'os' => 'Windows', 'architecture' => 'x64'],
                ['name' => 'ZERO', 'value' => '0'],
            ],
            'checks' => ['file' => [['condition' => 'exists', 'path' => 'editor.exe', 'value' => '0']]],
            'commands' => [
                'upgrade' => [['cmd' => 'setup', 'exits' => [['code' => '0', 'reboot' => false]]]],
                'install' => [['cmd' => 'setup 1', 'exits' => [['code' => '0'], ['code' => '3010', 'reboot' => true], ['code' => '3011', 'reboot' => 'delayed'], ['code' => 'any', 'reboot' => 'postponed']]], ['cmd' => 'setup 2']],
                'remove' => [['cmd' => 'uninstall']],
                'downgrade' => [['include' => 'install']],
            ],
        ]]];
        self::assertEquals($expected, $packages->getPackage());
        $doc = $this->validated($packages->show(), Drivers\XML\Packages::XSD, 'packages', 'http://www.wpkg.org/packages');
        self::assertSame(5, $doc->getElementsByTagName('command')->length);
        self::assertSame('false', $doc->getElementsByTagName('exit')->item(0)->getAttribute('reboot'));
        self::assertEquals($expected, $reader->import($packages->show())->getPackage());
        self::assertSame($expected['package'][0]['id'], $reader->import('<wpkg><package id="editor"/></wpkg>')->getPackage()['package'][0]['id']);
    }

    public function testXmlAttributeValuesRemainData(): void
    {
        $command = "setup \"My App\" /label='literal &quot; & <data>'\nnext";
        $name = 'A & "B" <C> > D';
        $package = (new Package())->with('id', 'editor')->with('name', $name)->withCommand('install', $command);
        $xml = $package->show();
        $doc = $this->validated($xml, Drivers\XML\Packages::XSD, 'packages', 'http://www.wpkg.org/packages');
        $element = $doc->getElementsByTagName('command')->item(0);
        self::assertSame(2, $element->attributes->length);
        self::assertSame($command, $element->getAttribute('cmd'));
        self::assertSame($name, $doc->getElementsByTagName('package')->item(0)->getAttribute('name'));
        self::assertEquals(['package' => [$package->getCurrent()]], (new XMLImport())->import($xml)->getPackage());
    }

    public function testConfigurationRoundTripsOfficialAndLegacyVariables(): void
    {
        $config = (new Config())->with('debug', true)->with('execTimeout', 0)->with('ignored', 'value');
        self::assertSame([], $config->getVariables());
        $config->withVariable('DIR', 'C:\Apps & Tools', 'Windows', 'x64')->withVariable('EMPTY', '');
        $xml = $config->show();
        $doc = $this->validated($xml, Drivers\XML\Config::XSD, 'config', 'http://www.wpkg.org/config');
        self::assertSame(2, $doc->getElementsByTagName('param')->length);
        self::assertSame('true', $doc->getElementsByTagName('param')->item(0)->getAttribute('value'));
        self::assertSame('0', $doc->getElementsByTagName('param')->item(1)->getAttribute('value'));
        $language = $doc->getElementsByTagName('language')->item(0);
        $english = (new Languages())->load('english');
        self::assertSame(6, $doc->getElementsByTagName('language')->length);
        self::assertSame($english['lcid'], $language->getAttribute('lcid'));
        self::assertCount(count($english['strings']), $language->getElementsByTagName('string'));
        $message = $language->getElementsByTagName('string')->item(0);
        self::assertSame($english['strings'][0]['id'], $message->getAttribute('id'));
        self::assertSame($english['strings'][0]['text'], $message->textContent);
        self::assertSame(2, $doc->getElementsByTagName('variable')->length);
        $reader = new XMLImport();
        $parsed = $reader->import($xml);
        self::assertInstanceOf(Config::class, $parsed);
        self::assertSame($config->getVariables(), $parsed->getVariables());
        self::assertSame($xml, $parsed->show());
        self::assertSame([['name' => 'A', 'value' => '0']],
            $reader->import('<config><variable name="A" value="0"/></config>')->getVariables());
    }

    public function testBundledReleaseSchemaAllowsDownloadsInsideChecks(): void
    {
        $document = $this->validated(<<<'XML'
            <packages:packages xmlns:packages="http://www.wpkg.org/packages">
                <package id="editor" name="Editor" revision="1">
                    <check type="execute" condition="exitcodeequalto" path="probe.exe" value="0">
                        <download url="https://packages.invalid/probe.exe" target="probe.exe"/>
                    </check>
                </package>
            </packages:packages>
            XML, Drivers\XML\Packages::XSD, 'packages', 'http://www.wpkg.org/packages');
        self::assertSame('probe.exe', $document->getElementsByTagName('download')->item(0)->getAttribute('target'));
    }

    #[DataProvider('invalidXml')]
    public function testRejectsMalformedOrUnsupportedInput(mixed $data): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new XMLImport())->import($data);
    }

    public static function invalidXml(): iterable
    {
        yield [null];
        yield [''];
        yield ['<hosts><host></hosts>'];
        yield ['<!DOCTYPE hosts><hosts/>'];
        yield ['<!DOCTYPE hosts SYSTEM "unused-local-fixture.dtd"><hosts/>'];
        yield ['<packages><package/></packages>'];
        yield ['<package id="editor"><install><exit code="0" reboot="unknown"/></install></package>'];
        yield ['<profiles><profile id="base"><package/></profile></profiles>'];
    }

    public function testIgnoresUnknownDocumentsAndForeignChildren(): void
    {
        $reader = new XMLImport();
        self::assertFalse($reader->import('<other><package id="editor"/></other>'));
        self::assertSame([], $reader->import('<hosts xmlns:meta="urn:metadata"><meta:host name="ignored"/></hosts>')->getHost());
        self::assertSame('ok', $reader->import('<hosts><host name="ok"/></hosts>')->getHost()['host'][0]['name']);
        $this->expectException(InvalidArgumentException::class);
        (new Drivers\XML())->build([], 'Unknown');
    }

    private function validated(string $xml, string $xsd, string $name, string $namespace): DOMDocument
    {
        $doc = new DOMDocument();
        self::assertTrue($doc->loadXML($xml, LIBXML_NONET));
        self::assertSame($name, $doc->documentElement->localName);
        self::assertSame($namespace, $doc->documentElement->namespaceURI);
        self::assertFileExists($xsd);
        self::assertTrue($doc->schemaValidate($xsd), $xml);
        return $doc;
    }
}
