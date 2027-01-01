<?php namespace WPKG;

use PHPUnit\Framework\TestCase;

final class HostTest extends TestCase
{
    public function testFluentAttributesAndUnknownKeys(): void
    {
        $host = new Host();
        self::assertSame([], $host->getParam());
        self::assertFalse($host->getParam('name'));
        self::assertSame($host, $host->with('name', 'workstation')->with('profile-id', 'default')->with('ignored', 'value'));
        self::assertSame('workstation', $host->getParam('name'));
        self::assertSame(['name' => 'workstation', 'profile-id' => 'default'], $host->getCurrent());
        self::assertFalse($host->getParam('ignored'));
    }
}
