<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

/**
 * The languages Raider.IO translates names and descriptions into, backed by the value the api expects as `locale`.
 */
enum Language: string
{
    case English = 'en';
    case Russian = 'ru';
    case Korean = 'ko';
    case SimplifiedChinese = 'cn';
    case Portuguese = 'pt';
    case Italian = 'it';
    case French = 'fr';
    case Spanish = 'es';
    case German = 'de';
    case TraditionalChinese = 'tw';
}
