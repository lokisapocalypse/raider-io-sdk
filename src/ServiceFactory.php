<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\GuzzleAdapter;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;

/**
 * Builds the api services with the adapters they need.
 */
class ServiceFactory
{
    protected string $url;

    protected ?ClientInterface $client;

    protected float $timeout;

    protected float $connectTimeout;

    protected ?string $accessKey;

    /**
     * Builds a factory for the given version of the api.
     *
     * @param string $version which version of the api to use
     * @param ClientInterface|null $client the Guzzle client to send requests with, e.g. one with middleware or a
     *     proxy, or null for a default one
     * @param float $timeout the seconds to wait for a whole request, or 0 to wait forever
     * @param float $connectTimeout the seconds to wait to connect, or 0 to wait forever
     * @param string|null $accessKey the Raider.IO api key to send with every request, for its higher rate limit, or
     *     null or an empty string for none
     */
    public function __construct(
        string $version = 'v1',
        ?ClientInterface $client = null,
        float $timeout = GuzzleAdapter::DEFAULT_TIMEOUT,
        float $connectTimeout = GuzzleAdapter::DEFAULT_CONNECT_TIMEOUT,
        #[\SensitiveParameter] ?string $accessKey = null
    ) {
        $this->url = 'https://raider.io/api/' . $version;
        $this->client = $client;
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
        $this->accessKey = $accessKey;
    }

    /**
     * Shows the object's properties to var_dump() and debuggers, with the access key masked.
     *
     * @return array<string, mixed> the properties, with `[hidden]` in place of a key
     */
    public function __debugInfo(): array
    {
        /** @var array<string, mixed> $properties */
        $properties = get_object_vars($this);
        if ($this->accessKey !== null) {
            $properties['accessKey'] = '[hidden]';
        }

        return $properties;
    }

    /**
     * Creates the character service, with a Guzzle adapter for the api.
     *
     * @return Character the character service
     * @throws InvalidArgumentException if a timeout is negative
     */
    public function createCharacterService(): Character
    {
        return new Character($this->createAdapter());
    }

    /**
     * Creates the guild service, with a Guzzle adapter for the api.
     *
     * @return Guild the guild service
     * @throws InvalidArgumentException if a timeout is negative
     */
    public function createGuildService(): Guild
    {
        return new Guild($this->createAdapter());
    }

    /**
     * Creates the Mythic+ service, with a Guzzle adapter for the api.
     *
     * @return MythicPlus the Mythic+ service
     * @throws InvalidArgumentException if a timeout is negative
     */
    public function createMythicPlusService(): MythicPlus
    {
        return new MythicPlus($this->createAdapter());
    }

    /**
     * Creates the raiding service, with a Guzzle adapter for the api.
     *
     * @return Raiding the raiding service
     * @throws InvalidArgumentException if a timeout is negative
     */
    public function createRaidingService(): Raiding
    {
        return new Raiding($this->createAdapter());
    }

    /**
     * Creates a Guzzle adapter for the api with the factory's url, client, timeouts and access key.
     *
     * @return GuzzleAdapter the adapter
     * @throws InvalidArgumentException if a timeout is negative
     */
    private function createAdapter(): GuzzleAdapter
    {
        return new GuzzleAdapter(
            $this->url,
            $this->client,
            $this->timeout,
            $this->connectTimeout,
            $this->accessKey
        );
    }
}
