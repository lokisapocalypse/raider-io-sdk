# Changelog

All notable changes to this package are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/). [CONTRIBUTING.md](CONTRIBUTING.md) says what counts as a breaking change.

## [Unreleased]

### Changed

- The README and the PHPDoc of `Raiding::getHallOfFame()` and `Raiding::getRaidRankings()` now say that these requests can take longer than the default 10-second timeout when Raider.IO doesn't have the answer cached, and suggest a longer `timeout` for the raiding service. The default hasn't changed.

## [1.1.0] - 2026-12-12

### Added

- `Raiding::getHallOfFame()` returns a raid's hall of fame on a `Difficulty`, in the whole world (the default) or a `Region`: for each boss, in order, when it was first killed, how many guilds have killed it and the first three to do it, with the first three guilds to finish the raid. It takes the raid's slug from `Raiding::getStaticData()`. The API takes no realm. It throws an `InvalidArgumentException` for a raid that isn't a single name of lower-case letters, digits, underscores and hyphens, and a `RaiderIOException` for an unknown raid. A raid that hasn't opened yet gives its bosses with no kills or guilds, and an empty `winningGuilds`.

- `Raiding::getProgression()` returns how far guilds have got through a raid on a `Difficulty`, in the whole world (the default) or a `Region`: for each number of bosses killed, how many guilds have got that far and no further and up to three of them, with the first three to kill the last boss. It takes the raid's slug from `Raiding::getStaticData()`. The API takes no realm. It throws an `InvalidArgumentException` for a raid that isn't a single name of lower-case letters, digits, underscores and hyphens, and a `RaiderIOException` for an unknown raid. A raid that hasn't opened yet gives entries with no guilds.

- `Raiding::getBossRankings()` returns the top 50 guilds to kill one of a raid's bosses on a `Difficulty`, in the whole world (the default), a `Region` or, with `$realm`, one realm and the realms connected to it. It takes the raid's slug and the boss's slug from `Raiding::getStaticData()`. The API gives no further pages. It throws an `InvalidArgumentException` for a raid or boss that isn't a single name of lower-case letters, digits, underscores and hyphens, and an empty realm or one given without a region, and a `NotFoundException` for a boss the raid doesn't have or an unknown realm. A raid that hasn't opened yet gives an empty list.

- `Raiding::getRaidRankings()` returns a page of a raid's guild rankings on a `Difficulty` (the new enum: `Normal`, `Heroic` or `Mythic`), in the whole world (the default), a `Region` or, with `$realm`, one realm and the realms connected to it. It takes the raid's slug from `Raiding::getStaticData()`, an optional `$limit` of guilds a page (1 to 200, 50 by default) and `$page` (counting from 0). It throws an `InvalidArgumentException` for a raid that isn't a single name of lower-case letters, digits, underscores and hyphens, an empty realm or one given without a region, a limit outside 1 to 200 and a negative page, and a `NotFoundException` for an unknown realm. A raid that hasn't opened yet gives an empty list.

- `Raiding::getStaticData()` returns an expansion's raids, each with its slug, name, start and end time in each region and its bosses' ids, slugs and names. It takes an `Expansion`, as `MythicPlus::getStaticData()` does. Build the service with `ServiceFactory::createRaidingService()`.

- `Guild::getProfile()` returns a guild's profile with any [profile fields](https://raider.io/api), such as `raid_progression`, `raid_rankings` or `members`, given as a list in `$fields`, or only the basic profile with no fields. Build the service with `ServiceFactory::createGuildService()`. Its fields are checked as `Character::getProfile()`'s are: a field that isn't a string, has an empty name between colons or a character other than a letter, digit, underscore, hyphen or colon, or is given twice throws an `InvalidArgumentException`, and an unknown guild or realm throws a `NotFoundException`.

- `MythicPlus::getRunDetails()` returns one Mythic+ run in full, with its dungeon, keystone level, times, score, affixes and roster with each character's gear and talents. It takes the run's `$season` slug and `$id`, both required, which `getRuns()` gives in `run.season` and `run.keystone_run_id`: run ids are numbered within a season. It throws an `InvalidArgumentException` for `current` and `previous`, which the API doesn't take here, a season that isn't a single name of lower-case letters, digits, underscores and hyphens, and an id below 1, and a `NotFoundException` for a run that doesn't exist.

- `MythicPlus::getRuns()` returns a page of a season's Mythic+ leaderboard: 20 runs, each with its rank, score, dungeon, keystone level, times, affixes and roster. Its arguments are all optional: `$season` (`current` by default, or a season slug), `$region` (a `Region`, or null for the whole world), `$dungeon` and `$affixes` (`all` by default, or a slug) and `$page` (counting from 0). It throws an `InvalidArgumentException` for `previous`, a season that isn't a single name of lower-case letters, digits, underscores and hyphens, and a negative page.

- `MythicPlus::getScoreTiers()` returns the score tiers Raider.IO colors Mythic+ scores by, highest score first, each with its lowest score and its color. It takes an optional `$season`: `current` (the default) or a season slug such as `season-mn-1`. It throws an `InvalidArgumentException` for `previous`, which the API doesn't take here, and for a season that isn't a single name of lower-case letters, digits, underscores and hyphens. The API answers an unknown slug with a server error.

- `MythicPlus::getStaticData()` returns an expansion's Mythic+ seasons (with their slugs and start and end times in each region, where a running season's end is a far-future placeholder) and dungeons (with their ids, slugs, names and keystone timers). The new `Expansion` enum has a case for each expansion with Mythic+ seasons, Legion to Midnight: the API answers an unknown expansion id with empty lists and no error, so the enum keeps a wrong id from going unnoticed.

- `MythicPlus::getAffixes()` returns the week's Mythic+ affixes in a region, with their names and descriptions in the `Language` given (English by default). Build the service with `ServiceFactory::createMythicPlusService()`. The new `Language` enum has a case for each of the 10 languages Raider.IO translates into: the API answers an unknown locale in English without an error, so the enum keeps a typo from going unnoticed.

- `Character::getMythicPlusScores()` returns the character's Mythic+ score, in `mythic_plus_scores_by_season`. It takes an optional `$season` (`current` by default, `previous`, a season slug such as `season-mn-1`, or several joined with colons) and an optional `$fields` list to request other profile fields in place of the default ones, `Character::DEFAULT_FIELDS`. It throws an `InvalidArgumentException` for a season or field with an empty name between colons or a character other than a letter, digit, underscore, hyphen or colon, and for a field that isn't a string or asks for `mythic_plus_scores_by_season`.

- `Character::getProfile()` returns a character's profile with any [profile fields](https://raider.io/api), such as `gear`, `guild` or `raid_progression`, given as a list in `$fields`, or only the basic profile with no fields. It throws an `InvalidArgumentException` for a field that isn't a string, or has an empty name between colons or a character other than a letter, digit, underscore, hyphen or colon, and for a field name given twice, since the API keeps only the last one. `getMythicPlusScores()` rejects a repeated field name too.

- `ServiceFactory` and `GuzzleAdapter` take an optional `accessKey`, a Raider.IO API key for a higher rate limit, sent with every request as the `access_key` query parameter. The key is kept out of exception messages, the chained Guzzle exception's request and stack trace arguments, and `var_dump()` output.

### Changed

- `Character::getMythicPlusScores()` no longer requests `mythic_plus_alternate_runs`. Since The War Within, every keystone has both Tyrannical and Fortified, and the API no longer returns alternate runs: 1.0.0's responses already have no `mythic_plus_alternate_runs` key, so this isn't a breaking change.

## [1.0.0] - 2026-10-15

1.0.0 is the first stable release: from here on, breaking changes only come in a new major version. It has breaking changes from 0.0.2, so read the upgrade steps below first.

### Upgrading from 0.x

1. Upgrade to PHP 8.5 or later. The package now needs Guzzle 8.2 or later, so if your project requires Guzzle 6 or 7 directly, raise that too.
2. Pass a `Region` to `getMythicPlusScores()` instead of a string: `getMythicPlusScores('Naowh', 'Tarren Mill', 'eu')` becomes `getMythicPlusScores('Naowh', 'Tarren Mill', Region::EU)`, with `use Fusani\RaiderIO\Region;`. For a region string from user input or config, use `Region::from($region)`, which throws a `ValueError` for an unknown region, or `Region::tryFrom($region)`, which returns `null`.
3. Replace checks of the returned array for `success` and `statusCode` with a `try`/`catch`. A failed request throws a `Fusani\RaiderIO\Exception\RaiderIOException` and never returns an error array. Catch `NotFoundException` for an unknown character or realm and `RateLimitException` for a 429, and read the HTTP status from `$e->getCode()`. A connection failure or timeout, which 0.0.2 let through as a Guzzle exception, is a `RaiderIOException` with a code of 0.
4. Stop using `Fusani\RaiderIO\Client` and `Fusani\RaiderIO\Adapter\AdapterStub`, which are removed. `Client` did nothing; build services with `ServiceFactory`. In tests, mock the `Adapter` interface, or pass `ServiceFactory` a Guzzle client with a `MockHandler`.
5. If you wrote your own `Adapter`: the interface no longer declares a constructor, `post()` or `put()`, so those are up to you. Give `get()` the signature `get(string $path, array $params): array`, and have it throw a `RaiderIOException` on failure instead of returning an error array.
6. Requests now time out after 10 seconds, or 5 seconds to connect. To wait longer, pass `timeout` and `connectTimeout` to `ServiceFactory`; `0` waits forever, as 0.0.2 did.

### Added

- `Region` enum for the US, EU, Korea, Taiwan and China regions.
- Typed exceptions in `Fusani\RaiderIO\Exception`: `RaiderIOException`, and `NotFoundException` and `RateLimitException` extending it. The exception code is the HTTP status, or 0 when no response came back, and the message includes the API's own error message when it sends one.
- `ServiceFactory` takes an optional Guzzle `ClientInterface`, for adding middleware, a proxy or other options, and optional `$timeout` and `$connectTimeout` arguments in seconds.
- `declare(strict_types=1)` and native types throughout, with PHPStan at level max.
- This changelog, a contributing guide with the release process, a README and the MIT license.
- Package metadata on Packagist: the license, a description, keywords, the homepage and the author.

### Changed

- **Breaking:** requires PHP `^8.5` and Guzzle `^8.2` (0.0.2 allowed PHP 7.0 and used Guzzle 6).
- **Breaking:** `Character::getMythicPlusScores()` takes a `Region` instead of a string: `$characters->getMythicPlusScores('Naowh', 'Tarren Mill', Region::EU)`.
- **Breaking:** errors throw a `RaiderIOException` instead of returning `false` or an array with `success` and `statusCode`. An unknown character or realm throws a `NotFoundException`, and a 429 throws a `RateLimitException`.
- **Breaking:** the `Adapter` interface has no constructor and only a `get()` method.

### Removed

- **Breaking:** `Client` and `Adapter\AdapterStub`.
- **Breaking:** `Adapter::post()` and `Adapter::put()`. The Raider.IO API is read-only.

### Fixed

- Requests time out after 10 seconds (5 seconds to connect) instead of waiting forever when Raider.IO stalls.
- An adapter no longer rewrites its base url for a region, so later requests aren't sent to the wrong host.

## [0.0.2] - 2021-08-04

Earlier versions have no changelog.

[Unreleased]: https://github.com/lokisapocalypse/raider-io-sdk/compare/1.1.0...development
[1.1.0]: https://github.com/lokisapocalypse/raider-io-sdk/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/lokisapocalypse/raider-io-sdk/compare/0.0.2...1.0.0
[0.0.2]: https://github.com/lokisapocalypse/raider-io-sdk/releases/tag/0.0.2
