<?php namespace WPKG;

use PHPUnit\Framework\TestCase;

final class HostsTest extends TestCase
{
    public function testCollectionLookupsUseOnlyTheName(): void
    {
        $hosts = new Hosts();
        self::assertSame([], $hosts->getHost());
        self::assertFalse($hosts->getHost('missing'));
        self::assertSame($hosts, $hosts->setHost((new Host())->with('name', 'first')->with('profile-id', 'default')));
        $hosts->setHost((new Host())->with('name', '0'));
        self::assertSame(0, $hosts->getHost('first'));
        self::assertSame(1, $hosts->getHost('0'));
        self::assertFalse($hosts->getHost('FIRST'));
        self::assertSame(['host' => [['name' => 'first', 'profile-id' => 'default'], ['name' => '0']]], $hosts->getHost());
    }
}
