<?php namespace WPKG;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LanguagesTest extends TestCase
{
    public function testBuiltInLanguagesLoadWithTheirTranslations(): void
    {
        $languages = new Languages();
        self::assertSame(['english', 'french', 'german', 'italian', 'russian', 'spanish'], $languages->getLanguages());
        self::assertSame($languages->load(), $languages->load(''));
        self::assertSame($languages->load('english'), $languages->load()[0]);
        self::assertCount(6, $languages->load());
        self::assertNotEmpty($languages->load('russian')['strings']);
        self::assertSame(['lcid' => 'test', 'strings' => []], (new Languages(__DIR__ . '/fixtures'))->load('fixture-language'));
        self::assertSame($languages, $languages->setPath(__DIR__));
        self::assertSame(__DIR__, $languages->getPath());
    }

    #[DataProvider('invalidNames')]
    public function testRejectsInvalidOrMissingNames(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Languages(__DIR__ . '/fixtures'))->load($name);
    }

    public static function invalidNames(): iterable
    {
        yield ['../LanguagesTest'];
        yield ['missing'];
        yield ["fixture-language\n"];
    }
}
