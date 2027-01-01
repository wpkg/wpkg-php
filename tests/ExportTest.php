<?php namespace WPKG;

use JsonException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class ExportTest extends TestCase
{
    public function testYamlAndJsonKeepTheExpectedRootAndScalarTypes(): void
    {
        $data = ['package' => [['id' => '01', 'name' => 'A: # B', 'reboot' => false, 'revision' => 3, 'empty' => null]]];
        $expected = ['packages' => ['package' => [['id' => '01', 'name' => 'A: # B', 'reboot' => 'false', 'revision' => 3, 'empty' => null]]]];
        $wpkg = new WPKG();
        self::assertEquals($expected, Yaml::parse($wpkg->build($data, 'YAML', 'Packages')));
        self::assertSame($expected, json_decode($wpkg->build($data, 'jSoN', 'Packages'), true, flags: JSON_THROW_ON_ERROR));
        self::assertFalse($wpkg->build($data, 'unknown', 'Packages'));
        self::assertStringContainsString('<config', $wpkg->build([]));
    }

    public function testJsonExplicitlyRejectsInvalidUtf8(): void
    {
        $this->expectException(JsonException::class);
        (new Drivers\JSON())->build(['name' => "\xFF"], 'Hosts');
    }
}
