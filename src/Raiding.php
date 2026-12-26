<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use InvalidArgumentException;

/**
 * Service for the Raider.IO raiding endpoints.
 */
class Raiding
{
    // the most guilds the api gives in a page of rankings
    public const MAX_RANKINGS_LIMIT = 200;

    // a way to connect to the api
    protected Adapter $adapter;

    /**
     * Builds the service with the adapter it uses to call the api.
     *
     * @param Adapter $adapter an adapter for interfacing with the api
     */
    public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }

    /**
     * Gets an expansion's raids and their bosses.
     *
     * The response has `raids`, a list with each raid's `id`, `slug`, `name`, `short_name`, `icon` (missing for
     * Legion's raids), its `starts` and `ends` time in each region and `encounters`, a list with each boss's `id`,
     * `slug` and `name`.
     *
     * The raids come in no promised order. Besides the raids themselves, the list can have combined tiers, such as
     * `tier-mn-1`, and later versions of earlier raids, such as Shadowlands' `fated-*` and Dragonflight's `awakened-*`,
     * whose bosses also appear under the original raid. It includes raids that haven't opened yet, with future `starts`
     * times. In the expansion that's still running, the latest raid has a far-future placeholder in `ends`, not a real
     * end date.
     *
     * @param Expansion $expansion the expansion whose raids we need
     * @return array<mixed> the expansion's raids
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function getStaticData(Expansion $expansion): array
    {
        return $this->adapter->get('/raiding/static-data', ['expansion_id' => $expansion->value]);
    }

    /**
     * Gets a page of a raid's guild rankings on a difficulty, in the world, a region or one realm.
     *
     * The response has `raidRankings`, a list with each guild's `rank`, `regionRank`, `guild` (its `name`, `faction`,
     * `realm`, `region` and `path`), `encountersDefeated` (each boss's `slug`, `firstDefeated` and `lastDefeated`),
     * `encountersPulled` and `guildPrivacy`. `rank` is the guild's place in these rankings and `regionRank` its place
     * in its region. A raid that hasn't opened yet, or a page past the end, gives an empty list.
     *
     * A realm's rankings can take longer than the default 10-second timeout when Raider.IO doesn't have them cached, so
     * give ServiceFactory a longer one, such as 60 seconds.
     *
     * @param string $raid the raid's slug, such as `the-unbinding-of-kithix`, or a tier's, such as `tier-mn-1`, from
     *     getStaticData()
     * @param Difficulty $difficulty the difficulty to rank guilds on
     * @param Region|null $region the region whose guilds we need, or null for the whole world
     * @param string|null $realm a realm's name or slug, to rank only its guilds and those of the realms connected to
     *     it, or null for the whole region. It needs a region. Spaces around it are left out.
     * @param int $limit how many guilds a page has, from 1 to 200
     * @param int $page the page of guilds, counting from 0
     * @return array<mixed> the page of guilds
     * @throws InvalidArgumentException if the raid isn't a single name made only of lower-case letters, digits,
     *     underscores and hyphens, if the realm is empty or given without a region, if the limit is outside 1 to 200
     *     or if the page is negative
     * @throws NotFoundException if the api can't find the realm in the region
     * @throws RaiderIOException if the request fails or the api responds with an error, such as for an unknown raid
     */
    public function getRaidRankings(
        string $raid,
        Difficulty $difficulty,
        ?Region $region = null,
        ?string $realm = null,
        int $limit = 50,
        int $page = 0
    ): array {
        $this->checkSlug($raid, 'raid', 'the-unbinding-of-kithix');
        $this->checkRealm($region, $realm);

        if ($limit < 1 || $limit > self::MAX_RANKINGS_LIMIT) {
            throw new InvalidArgumentException(sprintf(
                'The limit has to be from 1 to %d, not %d.',
                self::MAX_RANKINGS_LIMIT,
                $limit
            ));
        }

        if ($page < 0) {
            throw new InvalidArgumentException(sprintf(
                'The page can\'t be negative: pages count from 0, not %d.',
                $page
            ));
        }

        return $this->adapter->get('/raiding/raid-rankings', [
            'raid' => $raid,
            'difficulty' => $difficulty->value,
            ...$this->placeParams($region, $realm),
            'limit' => $limit,
            'page' => $page,
        ]);
    }

    /**
     * Gets the top 50 guilds to kill one of a raid's bosses on a difficulty, in the world, a region or one realm.
     *
     * The response has `bossRankings`, a list with each guild's `rank`, `regionRank`, `guild` (its `name`, `faction`,
     * `realm`, `region`, `subregion` and `path`), `encountersDefeated` (the boss's `slug`, `firstDefeated` and
     * `lastDefeated`, one entry per kill), `doesVideoExist`, `streamers`, `recruitmentProfiles` and `itemLevelAvg`.
     * `rank` is the guild's place in these rankings and `regionRank` its place in its region. The api gives only the
     * top 50, with no further pages, and up to 50 for a realm. A raid that hasn't opened yet gives an empty list.
     *
     * @param string $raid the raid's slug, such as `the-unbinding-of-kithix`, or a tier's, such as `tier-mn-1`, from
     *     getStaticData()
     * @param string $boss the boss's slug, such as `kithix`, from the raid's `encounters` in getStaticData()
     * @param Difficulty $difficulty the difficulty to rank guilds on
     * @param Region|null $region the region whose guilds we need, or null for the whole world
     * @param string|null $realm a realm's name or slug, to rank only its guilds and those of the realms connected to
     *     it, or null for the whole region. It needs a region. Spaces around it are left out.
     * @return array<mixed> the top guilds
     * @throws InvalidArgumentException if the raid or boss isn't a single name made only of lower-case letters,
     *     digits, underscores and hyphens, or if the realm is empty or given without a region
     * @throws NotFoundException if the api can't find the boss in the raid or the realm in the region
     * @throws RaiderIOException if the request fails or the api responds with an error, such as for an unknown raid
     */
    public function getBossRankings(
        string $raid,
        string $boss,
        Difficulty $difficulty,
        ?Region $region = null,
        ?string $realm = null
    ): array {
        $this->checkSlug($raid, 'raid', 'the-unbinding-of-kithix');
        $this->checkSlug($boss, 'boss', 'kithix');
        $this->checkRealm($region, $realm);

        return $this->adapter->get('/raiding/boss-rankings', [
            'raid' => $raid,
            'boss' => $boss,
            'difficulty' => $difficulty->value,
            ...$this->placeParams($region, $realm),
        ]);
    }

    /**
     * Gets how far guilds have got through a raid on a difficulty, in the world or a region.
     *
     * The response has `progression`, a list with an entry for each number of bosses killed, from 1 to the raid's
     * last boss, in order. Each entry has `progress` (that number of bosses), `totalGuilds` (how many guilds have
     * killed that many bosses and no more) and `guilds`, up to three of those guilds, each with `defeatedAt` (when it
     * got that far), `guild` (its `name`, `faction`, `realm`, `region`, `subregion` and `path`), `streamers` and
     * `recruitmentProfiles`. For the last boss, they're the first three guilds to kill it. A raid that hasn't opened
     * yet gives entries with no guilds.
     *
     * @param string $raid the raid's slug, such as `the-unbinding-of-kithix`, or a tier's, such as `tier-mn-1`, from
     *     getStaticData()
     * @param Difficulty $difficulty the difficulty to count progress on
     * @param Region|null $region the region whose guilds we need, or null for the whole world
     * @return array<mixed> the raid's progression
     * @throws InvalidArgumentException if the raid isn't a single name made only of lower-case letters, digits,
     *     underscores and hyphens
     * @throws RaiderIOException if the request fails or the api responds with an error, such as for an unknown raid
     */
    public function getProgression(string $raid, Difficulty $difficulty, ?Region $region = null): array
    {
        $this->checkSlug($raid, 'raid', 'the-unbinding-of-kithix');

        return $this->adapter->get('/raiding/progression', [
            'raid' => $raid,
            'difficulty' => $difficulty->value,
            ...$this->placeParams($region, null),
        ]);
    }

    /**
     * Gets a raid's hall of fame on a difficulty, in the world or a region: the first guilds to kill each boss and the
     * first to finish the raid.
     *
     * The response has `hallOfFame`, with `bossKills` and `winningGuilds`. `bossKills` has an entry for each of the
     * raid's bosses, in order, each with `boss` (its slug), `bossSummary` (its `name`, `slug`, `ordinal` and icons),
     * `firstDefeatedAt`, `bossKillVideo`, `defeatedBy` (`totalCount`, how many guilds have killed it, and `guilds`, the
     * first three, each with `defeatedAt`, `guild` (its `name`, `faction`, `realm`, `region`, `subregion` and
     * `path`), `streamers`, `doesVideoExist` and `recruitmentProfiles`) and `attemptedBy`. `winningGuilds` lists the
     * first three guilds to finish the raid, each with `rank` and `guild`. A raid that hasn't opened yet gives its
     * bosses with a null `firstDefeatedAt`, no guilds and an empty `winningGuilds`.
     *
     * This often takes longer than the default 10-second timeout when Raider.IO doesn't have the answer cached, so give
     * ServiceFactory a longer one, such as 60 seconds.
     *
     * @param string $raid the raid's slug, such as `the-unbinding-of-kithix`, or a tier's, such as `tier-mn-1`, from
     *     getStaticData()
     * @param Difficulty $difficulty the difficulty to count kills on
     * @param Region|null $region the region whose guilds we need, or null for the whole world
     * @return array<mixed> the raid's hall of fame
     * @throws InvalidArgumentException if the raid isn't a single name made only of lower-case letters, digits,
     *     underscores and hyphens
     * @throws RaiderIOException if the request fails or the api responds with an error, such as for an unknown raid
     */
    public function getHallOfFame(string $raid, Difficulty $difficulty, ?Region $region = null): array
    {
        $this->checkSlug($raid, 'raid', 'the-unbinding-of-kithix');

        return $this->adapter->get('/raiding/hall-of-fame', [
            'raid' => $raid,
            'difficulty' => $difficulty->value,
            ...$this->placeParams($region, null),
        ]);
    }

    /**
     * Checks that a raid or boss is a single slug, since the api reads a comma, colon or upper-case letter as part of
     * an unknown name.
     *
     * @param string $slug the slug to check
     * @param string $kind what the slug names, `raid` or `boss`, for the message
     * @param string $example a slug of that kind, for the message
     * @return void
     * @throws InvalidArgumentException if the slug isn't a single name made only of lower-case letters, digits,
     *     underscores and hyphens
     */
    private function checkSlug(string $slug, string $kind, string $example): void
    {
        if (preg_match('/\A[a-z0-9_-]+\z/', $slug) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '"%s" isn\'t a %s: give one %s slug, such as %s.',
                $slug,
                $kind,
                $kind,
                $example
            ));
        }
    }

    /**
     * Checks that a realm, if there is one, isn't empty and comes with a region, since the api only finds a realm
     * within one.
     *
     * @param Region|null $region the region, or null for the whole world
     * @param string|null $realm the realm's name or slug, or null for the whole region
     * @return void
     * @throws InvalidArgumentException if the realm is empty or given without a region
     */
    private function checkRealm(?Region $region, ?string $realm): void
    {
        if ($realm !== null && trim($realm) === '') {
            throw new InvalidArgumentException(
                'The realm can\'t be empty: give its name or slug, or null for them all.'
            );
        }

        if ($realm !== null && $region === null) {
            throw new InvalidArgumentException(sprintf(
                'The realm "%s" needs a region: the api only finds a realm within one.',
                $realm
            ));
        }
    }

    /**
     * Builds the `region` parameter, `world` for no region, and the `realm` one if there's a realm, trimmed.
     *
     * @param Region|null $region the region, or null for the whole world
     * @param string|null $realm the realm's name or slug, already checked, or null for the whole region
     * @return array<string, string> the parameters
     */
    private function placeParams(?Region $region, ?string $realm): array
    {
        $params = ['region' => $region === null ? 'world' : $region->value];
        if ($realm !== null) {
            $params['realm'] = trim($realm);
        }

        return $params;
    }
}
