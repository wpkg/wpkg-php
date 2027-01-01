<?php namespace WPKG;

use PHPUnit\Framework\TestCase;

final class ProfilesTest extends TestCase
{
    public function testLookupDistinguishesTheFirstEntryFromNotFound(): void
    {
        $profiles = new Profiles();
        self::assertSame([], $profiles->getProfile());
        self::assertFalse($profiles->getProfile('desktop'));
        self::assertSame($profiles, $profiles->setProfile((new Profile())->with('id', 'desktop')->with('packages', 'editor')));
        self::assertSame(0, $profiles->getProfile('desktop'));
        self::assertFalse($profiles->getProfile('missing'));
        self::assertSame(['profile' => [['id' => 'desktop', 'packages' => 'editor']]], $profiles->getProfile());
    }
}
