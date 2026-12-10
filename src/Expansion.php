<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

/**
 * The expansions Raider.IO has Mythic+ data for, backed by the id the api expects as `expansion_id`.
 */
enum Expansion: int
{
    case Legion = 6;
    case BattleForAzeroth = 7;
    case Shadowlands = 8;
    case Dragonflight = 9;
    case TheWarWithin = 10;
    case Midnight = 11;
}
