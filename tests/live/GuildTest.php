<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Guild;
use Fusani\RaiderIO\Region;
use Fusani\RaiderIO\ServiceFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Calls the real Raider.IO api, to check the SDK still matches it. Run with `composer test:live`.
 */
#[CoversNothing]
#[Group('live')]
class GuildTest extends TestCase
{
    /**
     * A long-standing guild to look up. Its progress and roster change, so only their shape is checked.
     */
    protected const NAME = 'Echo';

    protected const REALM = 'tarren-mill';

    protected const REGION = Region::EU;

    protected Guild $guild;

    /**
     * Builds the guild service the way a consumer of the SDK would, with the api key in the `RAIDER_IO_ACCESS_KEY`
     * environment variable, if it's set.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $accessKey = getenv('RAIDER_IO_ACCESS_KEY');

        $this->guild = (new ServiceFactory(accessKey: $accessKey === false ? null : $accessKey))
            ->createGuildService();
    }

    /**
     * Checks that with no fields a known guild's basic profile comes back, without any of the optional fields.
     *
     * @return void
     */
    public function testGetProfile(): void
    {
        $profile = $this->guild->getProfile(self::NAME, self::REALM, self::REGION);

        $this->assertSame(self::NAME, $profile['name'] ?? null);
        $this->assertSame(self::REGION->value, $profile['region'] ?? null);
        $this->assertSame('Tarren Mill', $profile['realm'] ?? null);
        $this->assertIsString($profile['faction'] ?? null);
        $this->assertArrayNotHasKey('members', $profile);
        $this->assertArrayNotHasKey('raid_progression', $profile);
    }

    /**
     * Checks that each field asked for comes back under its own name, with its raids keyed by slug and its members
     * each with a rank and a character.
     *
     * @return void
     */
    public function testGetProfileWithFields(): void
    {
        $profile = $this->guild->getProfile(
            self::NAME,
            self::REALM,
            self::REGION,
            ['raid_progression', 'raid_rankings', 'members'],
        );

        $this->assertSame(self::NAME, $profile['name'] ?? null);

        $progression = $profile['raid_progression'] ?? null;
        $this->assertIsArray($progression);
        $this->assertNotEmpty($progression);
        foreach ($progression as $slug => $raid) {
            $this->assertIsString($slug);
            $this->assertIsArray($raid);
            $this->assertIsString($raid['summary'] ?? null);
            $this->assertIsInt($raid['total_bosses'] ?? null);
        }

        $rankings = $profile['raid_rankings'] ?? null;
        $this->assertIsArray($rankings);
        $this->assertNotEmpty($rankings);
        foreach ($rankings as $raid) {
            $this->assertIsArray($raid);
            $this->assertIsArray($raid['mythic'] ?? null);
            $this->assertIsInt($raid['mythic']['world'] ?? null);
        }

        $members = $profile['members'] ?? null;
        $this->assertIsList($members);
        $this->assertNotEmpty($members);
        foreach ($members as $member) {
            $this->assertIsArray($member);
            $this->assertIsInt($member['rank'] ?? null);
            $this->assertIsArray($member['character'] ?? null);
            $this->assertIsString($member['character']['name'] ?? null);
        }
    }

    /**
     * Checks that a field's options reach the api: `current-tier` gives only the current raid tier's progress.
     *
     * @return void
     */
    public function testGetProfileWithFieldOptions(): void
    {
        $all = $this->guild->getProfile(self::NAME, self::REALM, self::REGION, ['raid_progression']);
        $current = $this->guild->getProfile(self::NAME, self::REALM, self::REGION, ['raid_progression:current-tier']);

        $this->assertIsArray($all['raid_progression'] ?? null);
        $this->assertIsArray($current['raid_progression'] ?? null);
        $this->assertNotEmpty($current['raid_progression']);
        $this->assertLessThan(count($all['raid_progression']), count($current['raid_progression']));
    }

    /**
     * Checks that the api's response for an unknown guild still gives a NotFoundException.
     *
     * @return void
     */
    public function testUnknownGuild(): void
    {
        $this->expectException(NotFoundException::class);

        $this->guild->getProfile('Notarealguildxyz', self::REALM, self::REGION);
    }

    /**
     * Checks that the api's response for an unknown realm still gives a NotFoundException.
     *
     * @return void
     */
    public function testUnknownRealm(): void
    {
        $this->expectException(NotFoundException::class);

        $this->guild->getProfile(self::NAME, 'notarealrealmxyz', self::REGION);
    }
}
