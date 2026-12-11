<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use InvalidArgumentException;

/**
 * Service for the Raider.IO guild endpoints.
 */
class Guild
{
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
     * Gets a guild's Raider.IO profile with the profile fields the caller asks for.
     *
     * With no fields the api returns only the basic profile: name, faction, region, realm and profile url. Fields the
     * api doesn't know are left out of the response without an error.
     *
     * @param string $guild the guild whose information we need
     * @param string $realm the realm the guild lives on
     * @param Region $region the region the realm lives on
     * @param list<string> $fields the profile fields to request, such as `raid_progression`, `raid_rankings`, `members`
     *     or `raid_progression:current-tier`, each a field name and its options joined with colons
     * @return array<mixed> the guild profile with the requested fields
     * @throws InvalidArgumentException if a field isn't a string, or isn't names joined with colons, each made only of
     *     letters, digits, underscores and hyphens, or two fields have the same name
     * @throws NotFoundException if the api can't find the guild or realm
     * @throws RaiderIOException if the request fails or the api responds with another error
     */
    public function getProfile(string $guild, string $realm, Region $region, array $fields = []): array
    {
        Fields::check($fields);
        Fields::checkNoRepeats($fields);

        $params = [
            'region' => $region->value,
            'realm' => $realm,
            'name' => $guild,
        ];

        if ($fields !== []) {
            $params['fields'] = implode(',', $fields);
        }

        return $this->adapter->get(
            '/guilds/profile',
            $params
        );
    }
}
