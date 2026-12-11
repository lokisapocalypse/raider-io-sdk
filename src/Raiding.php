<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\RaiderIOException;

/**
 * Service for the Raider.IO raiding endpoints.
 */
class Raiding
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
     * Gets an expansion's raids and their bosses.
     *
     * The response has `raids`, a list with each raid's `id`, `slug`, `name`, `short_name`, `icon` (missing for Legion's
     * raids), its `starts` and `ends` time in each region and `encounters`, a list with each boss's `id`, `slug` and
     * `name`.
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
}
