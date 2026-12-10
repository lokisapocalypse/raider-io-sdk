<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Language::class)]
class LanguageTest extends TestCase
{
    /**
     * Checks that a language is backed by the value the api expects, and can be built back from it.
     *
     * @param Language $language the language
     * @param string $value the value the api uses for it
     * @return void
     */
    #[DataProvider('languageProvider')]
    public function testValue(Language $language, string $value): void
    {
        $this->assertSame($value, $language->value);
        $this->assertSame($language, Language::from($value));
    }

    /**
     * Checks that every language has a value listed for it, so a new one gets checked too.
     *
     * @return void
     */
    public function testEveryLanguageIsListed(): void
    {
        $listed = array_map(fn (array $case): Language => $case[0], self::languageProvider());

        $this->assertSame(Language::cases(), array_values($listed));
    }

    /**
     * Lists each language with the value the api uses for it.
     *
     * @return array<string, array{Language, string}>
     */
    public static function languageProvider(): array
    {
        return [
            'English' => [Language::English, 'en'],
            'Russian' => [Language::Russian, 'ru'],
            'Korean' => [Language::Korean, 'ko'],
            'Simplified Chinese' => [Language::SimplifiedChinese, 'cn'],
            'Portuguese' => [Language::Portuguese, 'pt'],
            'Italian' => [Language::Italian, 'it'],
            'French' => [Language::French, 'fr'],
            'Spanish' => [Language::Spanish, 'es'],
            'German' => [Language::German, 'de'],
            'Traditional Chinese' => [Language::TraditionalChinese, 'tw'],
        ];
    }
}
