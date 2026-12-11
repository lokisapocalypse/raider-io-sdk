<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Fields::class)]
class FieldsTest extends TestCase
{
    /**
     * Checks that well-formed fields, with and without options, pass.
     *
     * @return void
     */
    public function testCheckAcceptsPlainFields(): void
    {
        $this->expectNotToPerformAssertions();

        Fields::check([]);
        Fields::check(['members', 'raid_progression:current-tier', 'raid_encounters:tier-mn-1:mythic']);
    }

    /**
     * Checks that a malformed field is rejected.
     *
     * @param string $field the malformed field
     * @return void
     */
    #[DataProvider('malformedFieldProvider')]
    public function testCheckRejectsMalformedField(string $field): void
    {
        $this->expectException(InvalidArgumentException::class);

        Fields::check(['members', $field]);
    }

    /**
     * Lists fields that are empty or would be split into other fields.
     *
     * @return array<string, array{string}> the fields, by what's wrong with them
     */
    public static function malformedFieldProvider(): array
    {
        return [
            'empty' => [''],
            'comma' => ['members,raid_rankings'],
            'trailing colon' => ['raid_progression:'],
            'leading colon' => [':members'],
            'double colon' => ['raid_encounters::mythic'],
            'space' => [' members'],
            'trailing newline' => ["members\n"],
            'non-breaking space' => ["members\u{00A0}"],
            'ampersand' => ['members&access_key=x'],
        ];
    }

    /**
     * Checks that a field that isn't a string is rejected, with its type in the message.
     *
     * @return void
     */
    public function testCheckRejectsNonStringField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Fields must be strings, not int.');

        Fields::check(['members', 42]);
    }

    /**
     * Checks that fields with different names pass the repeat check.
     *
     * @return void
     */
    public function testCheckNoRepeatsAcceptsDifferentNames(): void
    {
        $this->expectNotToPerformAssertions();

        Fields::checkNoRepeats(['members', 'raid_progression:current-tier', 'raid_rankings:current-tier']);
    }

    /**
     * Checks that a field name asked for twice is rejected, since the api would keep only the last one.
     *
     * @param list<string> $fields the fields with a repeated name
     * @return void
     */
    #[DataProvider('repeatedFieldProvider')]
    public function testCheckNoRepeatsRejectsRepeatedName(array $fields): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('field is asked for more than once: give it once, with all its options');

        Fields::checkNoRepeats($fields);
    }

    /**
     * Lists field lists that ask for the same field name more than once.
     *
     * @return array<string, array{list<string>}> the field lists, by how the name repeats
     */
    public static function repeatedFieldProvider(): array
    {
        return [
            'same field' => [['members', 'raid_rankings', 'members']],
            'different options' => [['raid_progression:current-tier', 'raid_progression:previous-tier']],
            'different case' => [['members', 'MEMBERS']],
        ];
    }

    /**
     * Checks that a field's name is given without its options and in lower case.
     *
     * @return void
     */
    public function testName(): void
    {
        $this->assertSame('members', Fields::name('members'));
        $this->assertSame('raid_progression', Fields::name('RAID_Progression:current-tier'));
    }
}
