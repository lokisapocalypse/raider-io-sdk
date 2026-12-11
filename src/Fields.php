<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use InvalidArgumentException;

/**
 * Checks the profile fields the character and guild services send, so a malformed field can't be read as an empty
 * field or split into other fields, and a repeated one can't lose its options without an error.
 *
 * @internal
 */
final class Fields
{
    /**
     * Checks that each field is a string, and a field name and its options joined with colons, made only of letters,
     * digits, underscores and hyphens.
     *
     * @param array<mixed> $fields the fields the caller asked for
     * @return void
     * @throws InvalidArgumentException if a field isn't a string, or has an empty name or any other character
     */
    public static function check(array $fields): void
    {
        foreach ($fields as $field) {
            if (!is_string($field)) {
                throw new InvalidArgumentException(sprintf('Fields must be strings, not %s.', get_debug_type($field)));
            }

            if (!self::hasPlainNames($field)) {
                throw new InvalidArgumentException(sprintf(
                    '"%s" isn\'t a field: give each field as its own string, using only letters, digits, '
                        . 'underscores, hyphens and colons.',
                    $field
                ));
            }
        }
    }

    /**
     * Checks that no two fields have the same name: the api keeps only the last of them, so the others' options would
     * be lost without an error.
     *
     * @param array<string> $fields the fields the caller asked for, already checked by check()
     * @return void
     * @throws InvalidArgumentException if two fields have the same name
     */
    public static function checkNoRepeats(array $fields): void
    {
        $seen = [];
        foreach ($fields as $field) {
            $name = self::name($field);
            if (isset($seen[$name])) {
                throw new InvalidArgumentException(sprintf(
                    'The "%s" field is asked for more than once: give it once, with its options joined with colons '
                        . '(mythic_plus_scores_by_season:current:previous).',
                    $name
                ));
            }

            $seen[$name] = true;
        }
    }

    /**
     * Gives a field's name, without its options, in lower case, as the api matches it.
     *
     * @param string $field the field, already checked by check()
     * @return string the field's name
     */
    public static function name(string $field): string
    {
        return strtolower(explode(':', $field)[0]);
    }

    /**
     * Tells whether a string is one or more names joined with colons, each name non-empty and made only of letters,
     * digits, underscores and hyphens, so it goes in the fields parameter as it is.
     *
     * @param string $value the field or season to check
     * @return bool whether it's safe to send
     */
    public static function hasPlainNames(string $value): bool
    {
        return preg_match('/\A[A-Za-z0-9_-]+(?::[A-Za-z0-9_-]+)*\z/', $value) === 1;
    }
}
