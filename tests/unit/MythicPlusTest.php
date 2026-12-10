<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MythicPlus::class)]
#[UsesClass(Region::class)]
#[UsesClass(Language::class)]
#[UsesClass(Expansion::class)]
class MythicPlusTest extends TestCase
{
    /**
     * Checks that the affixes are requested for the region in English by default, and that the response is returned
     * as it is.
     *
     * @return void
     */
    public function testGetAffixes(): void
    {
        $response = ['region' => 'us', 'title' => 'Fortified, Tyrannical', 'affix_details' => []];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/affixes', ['region' => 'us', 'locale' => 'en'], $response)
        );

        $this->assertSame($response, $mythicPlus->getAffixes(Region::US));
    }

    /**
     * Checks that the affixes are requested in the language the caller asks for.
     *
     * @return void
     */
    public function testGetAffixesWithLanguage(): void
    {
        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/affixes', ['region' => 'eu', 'locale' => 'de'])
        );

        $mythicPlus->getAffixes(Region::EU, Language::German);
    }

    /**
     * Checks that the static data is requested with the expansion's id, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetStaticData(): void
    {
        $response = ['seasons' => [['slug' => 'season-mn-1']], 'dungeons' => [['id' => 15093]]];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/static-data', ['expansion_id' => 11], $response)
        );

        $this->assertSame($response, $mythicPlus->getStaticData(Expansion::Midnight));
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
