<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Raiding::class)]
#[UsesClass(Expansion::class)]
class RaidingTest extends TestCase
{
    /**
     * Checks that the static data is requested with the expansion's id, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetStaticData(): void
    {
        $response = ['raids' => [['slug' => 'the-worldcore', 'encounters' => [['slug' => 'midnight-falls']]]]];

        $raiding = new Raiding($this->expectRequest('/raiding/static-data', ['expansion_id' => 11], $response));

        $this->assertSame($response, $raiding->getStaticData(Expansion::Midnight));
    }

    /**
     * Checks that another expansion's id is sent, so the id isn't fixed.
     *
     * @return void
     */
    public function testGetStaticDataForAnotherExpansion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/static-data', ['expansion_id' => 6]));

        $raiding->getStaticData(Expansion::Legion);
    }

    /**
     * Builds an adapter that expects a single request to the path with the given parameters.
     *
     * @param string $path the path the request should go to
     * @param array<string, string|int> $params the query parameters the request should have
     * @param array<mixed> $response what the adapter returns
     * @return Adapter the mocked adapter
     */
    private function expectRequest(string $path, array $params, array $response = []): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->once())
            ->method('get')
            ->with($path, $params)
            ->willReturn($response);

        return $adapter;
    }
}
