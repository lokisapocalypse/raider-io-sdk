<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

/**
 * The raid difficulties Raider.IO ranks guilds on, backed by the value the api expects as `difficulty`.
 *
 * Raid Finder is left out: the api doesn't rank it.
 */
enum Difficulty: string
{
    case Normal = 'normal';
    case Heroic = 'heroic';
    case Mythic = 'mythic';
}
