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
        if (preg_match('/\A[a-z0-9_-]+\z/', $raid) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '"%s" isn\'t a raid: give one raid slug, such as the-unbinding-of-kithix.',
                $raid
            ));
        }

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

        $params = [
            'raid' => $raid,
            'difficulty' => $difficulty->value,
            'region' => $region === null ? 'world' : $region->value,
        ];

        if ($realm !== null) {
            $params['realm'] = trim($realm);
        }

        return $this->adapter->get('/raiding/raid-rankings', [...$params, 'limit' => $limit, 'page' => $page]);
    }
}
