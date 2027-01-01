<?php namespace WPKG;

use PHPUnit\Framework\TestCase;

final class ProfileTest extends TestCase
{
    public function testProfileCanHoldRepeatedReferences(): void
    {
        $profile = new Profile();
        self::assertSame([], $profile->getCurrent());
        self::assertFalse($profile->getParam('id'));
        self::assertSame($profile, $profile->with('id', 'desktop')->with('packages', ['a', 'b'])->with('depends', 'default')->with('typo', true));
        self::assertSame(['a', 'b'], $profile->getParam('packages'));
        self::assertSame(['id' => 'desktop', 'packages' => ['a', 'b'], 'depends' => 'default'], $profile->getParam());
        self::assertFalse($profile->getParam('typo'));
    }
}
