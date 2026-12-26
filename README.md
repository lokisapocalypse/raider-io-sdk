# Raider.IO SDK for PHP

[![CI](https://github.com/lokisapocalypse/raider-io-sdk/actions/workflows/ci.yml/badge.svg?branch=development)](https://github.com/lokisapocalypse/raider-io-sdk/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/fusani/raider-io)](https://packagist.org/packages/fusani/raider-io)
[![License](https://img.shields.io/packagist/l/fusani/raider-io)](LICENSE)

A small PHP client for the [Raider.IO API](https://raider.io/api), which has World of Warcraft Mythic+ and raid
data for characters and guilds.

## Requirements

- PHP 8.5 or later
- Guzzle 8.2 or later (installed with the package)

## Installation

```bash
composer require fusani/raider-io
```

## Usage

`ServiceFactory` builds the services, with a Guzzle adapter pointed at the API:

```php
use Fusani\RaiderIO\Region;
use Fusani\RaiderIO\ServiceFactory;

$characters = (new ServiceFactory())->createCharacterService();

$profile = $characters->getMythicPlusScores('Naowh', 'Tarren Mill', Region::EU);

echo $profile['name'];                                             // Naowh
echo $profile['mythic_plus_scores_by_season'][0]['scores']['all']; // the current season's Mythic+ score
echo count($profile['mythic_plus_best_runs']);                     // the character's best run in each dungeon
```

Responses come back as the API's JSON, decoded into arrays. See the
[Raider.IO API documentation](https://raider.io/api) for their fields.

### Services and methods

| Service     | Method                                                          | Endpoint              |
|-------------|-----------------------------------------------------------------|-----------------------|
| `Character` | `getProfile(string $character, string $realm, Region $region, array $fields = []): array` | `/characters/profile` |
| `Character` | `getMythicPlusScores(string $character, string $realm, Region $region, string $season = 'current', array $fields = Character::DEFAULT_FIELDS): array` | `/characters/profile` |
| `Guild` | `getProfile(string $guild, string $realm, Region $region, array $fields = []): array` | `/guilds/profile` |
| `MythicPlus` | `getAffixes(Region $region, Language $language = Language::English): array` | `/mythic-plus/affixes` |
| `MythicPlus` | `getStaticData(Expansion $expansion): array` | `/mythic-plus/static-data` |
| `MythicPlus` | `getScoreTiers(string $season = 'current'): array` | `/mythic-plus/score-tiers` |
| `MythicPlus` | `getRuns(string $season = 'current', ?Region $region = null, string $dungeon = 'all', string $affixes = 'all', int $page = 0): array` | `/mythic-plus/runs` |
| `MythicPlus` | `getRunDetails(string $season, int $id): array` | `/mythic-plus/run-details` |
| `Raiding` | `getStaticData(Expansion $expansion): array` | `/raiding/static-data` |
| `Raiding` | `getRaidRankings(string $raid, Difficulty $difficulty, ?Region $region = null, ?string $realm = null, int $limit = 50, int $page = 0): array` | `/raiding/raid-rankings` |
| `Raiding` | `getBossRankings(string $raid, string $boss, Difficulty $difficulty, ?Region $region = null, ?string $realm = null): array` | `/raiding/boss-rankings` |
| `Raiding` | `getProgression(string $raid, Difficulty $difficulty, ?Region $region = null): array` | `/raiding/progression` |
| `Raiding` | `getHallOfFame(string $raid, Difficulty $difficulty, ?Region $region = null): array` | `/raiding/hall-of-fame` |

`getProfile()` returns the character's profile with the [profile fields](https://raider.io/api) in `$fields`, such as
`gear`, `guild`, `raid_progression`, `mythic_plus_ranks` or `mythic_plus_scores_by_season:current`, each under its own
key. With no fields it returns only the basic profile (name, race, class, spec, realm and so on). The API leaves out
fields it doesn't know, without an error. Give each field as its own string: a field that isn't a string, or has an
empty name between colons or a character other than a letter, digit, underscore, hyphen or colon, throws an
`InvalidArgumentException`. So does a field name given twice, since the API keeps only the last one: join its options
with colons instead (`mythic_plus_scores_by_season:current:previous`).

```php
$profile = $characters->getProfile('Naowh', 'Tarren Mill', Region::EU, ['gear', 'guild', 'raid_progression']);

echo $profile['gear']['item_level_equipped'];
```

`getMythicPlusScores()` returns the character's profile with its Mythic+ score for a season, in
`mythic_plus_scores_by_season`, and its best run in each dungeon, in `mythic_plus_best_runs`:

- `$season` is `current`, `previous` or a season slug such as `season-mn-1`. Join several with colons
  (`current:previous`) to get an entry for each. A season the API doesn't know gives an empty list. A season with an
  empty name between colons, or with a character other than a letter, digit, underscore or hyphen, throws an
  `InvalidArgumentException`.
- `$fields` replaces the other [profile fields](https://raider.io/api) requested. The score is always requested. To add
  fields to the defaults, pass `[...Character::DEFAULT_FIELDS, 'gear']`. The API leaves out fields it doesn't know,
  without an error. Give each field as its own string: a field that isn't a string, has an empty name between
  colons or a character other than a letter, digit, underscore, hyphen or colon, or is a `mythic_plus_scores_by_season`
  field (ask for seasons with `$season` instead), throws an `InvalidArgumentException`.

```php
use Fusani\RaiderIO\Character;

$profile = $characters->getMythicPlusScores('Naowh', 'Tarren Mill', Region::EU, 'previous', [
    ...Character::DEFAULT_FIELDS,
    'mythic_plus_recent_runs',
]);
```

`Guild::getProfile()` returns a guild's profile: its `name`, `faction`, `region`, `realm` and `profile_url`, plus the
[profile fields](https://raider.io/api) in `$fields`, each under its own key. `raid_progression` gives each raid's
`summary` (such as `8/8 M`) and bosses killed by difficulty, `raid_rankings` its world, region and realm rank by
difficulty, and `members` a list with each member's guild `rank` and `character`. Options follow the field name after
colons, such as `raid_progression:current-tier`. The fields are checked as `Character::getProfile()` checks them, and an
unknown guild or realm throws a `NotFoundException`.

```php
$guild = (new ServiceFactory())->createGuildService()->getProfile('Echo', 'Tarren Mill', Region::EU, [
    'raid_progression:current-tier',
    'members',
]);

echo count($guild['members']); // the guild's roster size
```

`getAffixes()` returns the week's Mythic+ affixes in a region: their combined `title`, a `leaderboard_url` for the
week's runs, and `affix_details`, a list with each affix's `id`, `name`, `description`, `icon`, `icon_url` and
`wowhead_url`. `$language` sets the language of the names and descriptions (sent as the API's `locale`):

```php
use Fusani\RaiderIO\Language;

$affixes = (new ServiceFactory())->createMythicPlusService()->getAffixes(Region::EU, Language::German);

echo $affixes['title']; // e.g. Xal'ataths Handel: Pulsare, Verstärkt, Tyrannisch, Xal'ataths List
```

`getStaticData()` returns an expansion's Mythic+ `seasons` and `dungeons`. Each season has its `slug` (the value
`getMythicPlusScores()` takes as `$season`), `name`, `short_name`, `is_main_season`, its `starts` and `ends` time in
each region and the `dungeons` in its rotation. A season that's still running has a far-future placeholder in `ends`
(such as `2030-01-01T00:00:00Z`), not a real end date. Each dungeon has its `id`, `challenge_mode_id`, `slug`, `name`,
`short_name` and `keystone_timer_seconds`.

The seasons come in no promised order, and include side seasons such as `season-mn-1-break-the-meta`, so pick a season
by its fields rather than its position:

```php
use Fusani\RaiderIO\Expansion;

$data = (new ServiceFactory())->createMythicPlusService()->getStaticData(Expansion::Midnight);

$main = array_filter($data['seasons'], fn (array $season): bool => $season['is_main_season']);

echo implode(', ', array_column($main, 'slug')); // e.g. season-mn-2, season-mn-1
```

`getScoreTiers()` returns the score tiers Raider.IO colors Mythic+ scores by, highest score first. Each tier has the
lowest `score` in it and its color as `rgbHex`, `rgbDecimal`, `rgbFloat` and `rgbInteger`, so a score takes the color of
the first tier it reaches. A score below the last tier has no color. It takes `current` (the default) or a season slug
such as `season-mn-1`. The API answers an unknown slug with a server error, which throws a `RaiderIOException`.
`previous`, which the API doesn't take here, and a season that isn't a single name of lower-case letters, digits,
underscores and hyphens throw an `InvalidArgumentException`.

```php
$tiers = (new ServiceFactory())->createMythicPlusService()->getScoreTiers();

$score = 3100;
$color = '#ffffff'; // for a score below the last tier
foreach ($tiers as $tier) {
    if ($score >= $tier['score']) {
        $color = $tier['rgbHex']; // the color Raider.IO shows the score in
        break;
    }
}
```

`getRuns()` returns a page of a season's Mythic+ leaderboard: 20 runs in `rankings`, each with its `rank`, `score` and
`run` (the `dungeon`, `mythic_level`, `clear_time_ms`, `completed_at`, `num_chests`, `weekly_modifiers` and the
`roster` of characters). All its arguments are optional. `$season` is `current` (the default) or a season slug, as for
`getScoreTiers()`. `$region` is a `Region`, or null (the default) for the whole world. `$dungeon` is `all` (the
default) or a dungeon slug from `getStaticData()`, and `$affixes` is `all` (the default) or an affix slug such as
`fortified`. `$page` counts from 0; without an access key the API stops at page 100. An unknown dungeon or affix throws
a `RaiderIOException`, and a negative page an `InvalidArgumentException`.

```php
$runs = (new ServiceFactory())->createMythicPlusService()->getRuns(region: Region::EU, dungeon: 'den-of-nalorakk');

foreach ($runs['rankings'] as $ranking) {
    echo $ranking['rank'], ': +', $ranking['run']['mythic_level'], ' (', $ranking['score'], ")\n";
}
```

`getRunDetails()` returns one run in full: the same fields as a run from `getRuns()`, plus its `score`, `videos`,
`logged_details` and a `roster` with each character's gear and talents. It takes the run's season slug and its id, which
`getRuns()` gives in `run.season` and `run.keystone_run_id`. Both are required: run ids are numbered within a season,
so the same id in another season is a different run. `current`, `previous`, a season that isn't a single name of
lower-case letters, digits, underscores and hyphens and an id below 1 throw an `InvalidArgumentException`, and a run
that doesn't exist a `NotFoundException`.

```php
$mythicPlus = (new ServiceFactory())->createMythicPlusService();
$listed = $mythicPlus->getRuns()['rankings'][0]['run'];

$run = $mythicPlus->getRunDetails($listed['season'], $listed['keystone_run_id']);
foreach ($run['roster'] as $member) {
    echo $member['character']['name'], "\n";
}
```

`Raiding::getStaticData()` returns an expansion's `raids`. Each raid has its `id`, `slug`, `name`, `short_name`,
`icon` (missing for Legion's raids), its `starts` and `ends` time in each region and its `encounters`, each boss with
its `id`, `slug` and `name`. The raids come in no promised order and include raids that haven't opened yet, with future
`starts` times. In the expansion that's still running, the latest raid has a far-future placeholder in `ends` (such as
`2030-01-01T00:00:00Z`), not a real end date.

Besides the raids themselves, the list can have combined tiers, such as `tier-mn-1`, and later versions of earlier
raids, such as Shadowlands' `fated-*` and Dragonflight's `awakened-*`. Their bosses also appear under the original
raid, so count each boss once by its `slug` if you add them up.

```php
use Fusani\RaiderIO\Expansion;

$data = (new ServiceFactory())->createRaidingService()->getStaticData(Expansion::Midnight);

foreach ($data['raids'] as $raid) {
    echo $raid['name'], ': ', count($raid['encounters']), " bosses\n";
}
```

`getRaidRankings()` returns a page of a raid's guild rankings on a difficulty, in `raidRankings`. Each guild has its
`rank` in these rankings, its `regionRank`, its `guild` (`name`, `faction`, `realm`, `region` and `path`), the bosses
it killed in `encountersDefeated` (each with its `slug`, `firstDefeated` and `lastDefeated`) and `encountersPulled`.
`$raid` is a raid's slug from `getStaticData()`, or a tier's such as `tier-mn-1`. `$region` is a `Region`, or null (the
default) for the whole world, and `$realm` a realm's name or slug to rank only its guilds and those of the realms
connected to it. `$limit` is how many guilds a page has, from 1 to 200 (50 by default), and `$page` counts from 0. A
raid that hasn't opened yet, or a page past the end, gives an empty list. A raid that isn't a single name of
lower-case letters, digits, underscores and hyphens, an empty realm or one given without a region, a limit outside 1
to 200 and a negative page throw an `InvalidArgumentException`, an unknown realm a `NotFoundException` and an
unknown raid a `RaiderIOException`.

```php
use Fusani\RaiderIO\Difficulty;

$rankings = (new ServiceFactory())->createRaidingService()
    ->getRaidRankings('the-unbinding-of-kithix', Difficulty::Mythic, Region::EU, 'Tarren Mill');

foreach ($rankings['raidRankings'] as $ranking) {
    echo $ranking['rank'], ': ', $ranking['guild']['name'], "\n";
}
```

`getBossRankings()` returns the top 50 guilds to kill one of a raid's bosses on a difficulty, in `bossRankings`, with
no further pages (up to 50 for a realm). Each guild has its `rank`, `regionRank` and `guild`, as in `getRaidRankings()`,
its kills of the boss in `encountersDefeated` (each with its `slug`, `firstDefeated` and `lastDefeated`), its
`itemLevelAvg` and whether it has `streamers`, `recruitmentProfiles` or a video (`doesVideoExist`). `$boss` is a boss's
slug from the raid's `encounters` in `getStaticData()`, and `$raid`, `$region` and `$realm` work as they do in
`getRaidRankings()`. A raid that hasn't opened yet gives an empty list. A raid or boss that isn't a single name of
lower-case letters, digits, underscores and hyphens, and an empty realm or one given without a region, throw an
`InvalidArgumentException`, a boss the raid doesn't have or an unknown realm a `NotFoundException` and an unknown raid
a `RaiderIOException`.

```php
$rankings = (new ServiceFactory())->createRaidingService()
    ->getBossRankings('the-unbinding-of-kithix', 'kithix', Difficulty::Mythic, Region::US);

foreach ($rankings['bossRankings'] as $ranking) {
    echo $ranking['rank'], ': ', $ranking['guild']['name'], "\n";
}
```

`getProgression()` returns how far guilds have got through a raid on a difficulty, in `progression`: an entry for each
number of bosses killed, from 1 to the raid's last boss. Each entry has that number in `progress`, how many guilds have
killed that many bosses and no more in `totalGuilds`, and up to three of those guilds in `guilds`, each with its
`defeatedAt` and `guild`, as in `getBossRankings()`. For the last boss, they're the first three guilds to kill it.
`$raid` and `$region` work as they do in `getRaidRankings()`, but the API takes no realm. A raid that hasn't opened yet
gives entries with no guilds. A raid that isn't a single name of lower-case letters, digits, underscores and hyphens
throws an `InvalidArgumentException`, and an unknown raid a `RaiderIOException`.

```php
$progression = (new ServiceFactory())->createRaidingService()
    ->getProgression('the-unbinding-of-kithix', Difficulty::Mythic, Region::EU);

foreach ($progression['progression'] as $entry) {
    echo $entry['progress'], ' bosses: ', $entry['totalGuilds'], " guilds\n";
}
```

`getHallOfFame()` returns a raid's hall of fame on a difficulty, in `hallOfFame`. Its `bossKills` has an entry for each
of the raid's bosses, in order, with the boss's slug in `boss`, its name and icons in `bossSummary`, when it was first
killed in `firstDefeatedAt`, and in `defeatedBy`, how many guilds have killed it in `totalCount` and the first three in
`guilds`, each with its `defeatedAt` and `guild`, as in `getBossRankings()`. Its `winningGuilds` lists the first three
guilds to finish the raid, each with its `rank` and `guild`. `$raid` and `$region` work as they do in
`getProgression()`, and the API takes no realm. A raid that hasn't opened yet gives its bosses with a null
`firstDefeatedAt` and no guilds, and an empty `winningGuilds`. A raid that isn't a single name of lower-case letters,
digits, underscores and hyphens throws an `InvalidArgumentException`, and an unknown raid a `RaiderIOException`.

```php
$hallOfFame = (new ServiceFactory())->createRaidingService()
    ->getHallOfFame('the-unbinding-of-kithix', Difficulty::Mythic);

foreach ($hallOfFame['hallOfFame']['bossKills'] as $kill) {
    $first = $kill['defeatedBy']['guilds'][0]['guild']['name'] ?? 'no one';
    echo $kill['bossSummary']['name'], ': first killed by ', $first, "\n";
}
```

`Difficulty` has a case for each raid difficulty Raider.IO ranks: `Normal`, `Heroic` and `Mythic`. Raid Finder isn't
ranked.

`Expansion` has a case for each expansion with Mythic+ seasons and raids on Raider.IO: `Legion`, `BattleForAzeroth`,
`Shadowlands`, `Dragonflight`, `TheWarWithin` and `Midnight`. The Mythic+ static data endpoint answers an unknown
expansion with empty lists and no error, so the enum keeps a wrong id from going unnoticed. Earlier expansions are left
out: Warlords of Draenor (`5`) and older had Challenge Modes, not Mythic+, so their ids return a few dungeons and no
seasons, and the raiding endpoint doesn't take them.

`Language` has a case for each language Raider.IO translates into: `English`, `Russian`, `Korean`,
`SimplifiedChinese`, `Portuguese`, `Italian`, `French`, `Spanish`, `German` and `TraditionalChinese`.

`Region` has a case for each region Raider.IO supports: `US`, `EU`, `KR`, `TW` and `CN`. A realm can be its name
(`Tarren Mill`) or its slug (`tarren-mill`).

### Options

`ServiceFactory` takes optional arguments:

```php
use Fusani\RaiderIO\ServiceFactory;
use GuzzleHttp\Client;

$factory = new ServiceFactory(
    version: 'v1',
    client: new Client(['proxy' => 'tcp://localhost:8125']),
    timeout: 10.0,
    connectTimeout: 5.0,
    accessKey: getenv('RAIDER_IO_ACCESS_KEY') ?: null,
);
```

| Argument         | Default             | What it does                                                         |
|------------------|---------------------|----------------------------------------------------------------------|
| `version`        | `'v1'`              | The API version.                                                     |
| `client`         | a new Guzzle client | The Guzzle client to send requests with, e.g. one with middleware or a proxy. |
| `timeout`        | `10.0`              | Seconds to wait for a whole request, or `0` to wait forever.         |
| `connectTimeout` | `5.0`               | Seconds to wait to connect, or `0` to wait forever.                  |
| `accessKey`      | `null`              | A Raider.IO API key, for a higher rate limit. `null` or `''` sends none. |

The timeouts are sent with every request, so they apply to a client you pass in as well.

Some raiding requests can take longer than the default `timeout` the first time they're made, and are fast once
Raider.IO has the answer cached. In December 2026, first requests for `getHallOfFame()` took 15 to 43 seconds, and
`getRaidRankings()` for one realm took 9 to 12. If you use them, give the raiding service a factory of its own with a
longer timeout, so your other requests still fail quickly:

```php
$raiding = (new ServiceFactory(timeout: 60.0))->createRaidingService();
```

### API key

Raider.IO gives registered applications an API key with a higher rate limit than anonymous requests. Pass it as
`accessKey`, and it's sent with every request as the `access_key` query parameter. Keep it out of your code: read it
from an environment variable or your framework's config. An invalid key makes every request throw a
`RaiderIOException` with a code of `403`.

The key is kept out of exceptions, so it doesn't end up in logs or error trackers: the Guzzle exception a
`RaiderIOException` chains (`getPrevious()`) has the key taken out of its request's URL, and a connection failure's
message shows `access_key=[hidden]`. An error response's Guzzle exception still has the response, for headers such as
`Retry-After`.

## Error handling

Every failed request throws a `Fusani\RaiderIO\Exception\RaiderIOException`. Its code is the HTTP status, or `0` when
no response came back (a connection failure or timeout), and its message includes the API's own error message when
there is one. Two subclasses cover the errors you'd usually handle on their own:

- `NotFoundException` when the character, realm or Mythic+ run doesn't exist;
- `RateLimitException` when Raider.IO responds with 429 Too Many Requests.

```php
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use Fusani\RaiderIO\Exception\RateLimitException;

try {
    $profile = $characters->getMythicPlusScores('Naowh', 'Tarren Mill', Region::EU);
} catch (NotFoundException $e) {
    // no such character or realm
} catch (RateLimitException $e) {
    // slow down and try again later
} catch (RaiderIOException $e) {
    // anything else: a 5xx, a timeout, a connection failure
}
```

## Running the tests

```bash
composer install
composer test         # the unit tests, with no network access
composer test:live    # calls the real Raider.IO API
```

`composer test:live` uses the API key in the `RAIDER_IO_ACCESS_KEY` environment variable, if it's set.

## Upgrading from 0.x

1.0 has breaking changes: it needs PHP 8.5, takes a `Region` enum instead of a string, and throws exceptions instead
of returning error arrays. See [the changelog](CHANGELOG.md) for the full list and how to upgrade.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the development setup, the coding standard and the release process.

## License

MIT. See [LICENSE](LICENSE).
