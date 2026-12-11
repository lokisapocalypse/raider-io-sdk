<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Guild::class)]
#[UsesClass(Fields::class)]
#[UsesClass(Region::class)]
class GuildTest extends TestCase
{
    /**
     * Checks that with no fields the basic profile is requested, with no fields parameter, and that the response is
     * returned as it is.
     *
     * @return void
     */
    public function testGetProfile(): void
    {
        $response = ['name' => 'Horde Heroes', 'faction' => 'horde'];

        $guild = new Guild($this->expectRequest([], $response));

        $this->assertSame($response, $guild->getProfile('Horde Heroes', 'Area 52', Region::US));
    }

    /**
     * Checks that the caller's fields are requested in order, joined with commas.
     *
     * @return void
     */
    public function testGetProfileWithFields(): void
    {
        $guild = new Guild(
            $this->expectRequest(['fields' => 'raid_progression:current-tier,raid_rankings,members'])
        );

        $guild->getProfile(
            'Horde Heroes',
            'Area 52',
            Region::US,
            ['raid_progression:current-tier', 'raid_rankings', 'members'],
        );
    }

    /**
     * Checks that a malformed field is rejected before any request is made.
     *
     * @return void
     */
    public function testGetProfileRejectsMalformedField(): void
    {
        $guild = new Guild($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        $guild->getProfile('Horde Heroes', 'Area 52', Region::US, ['members,raid_rankings']);
    }

    /**
     * Checks that a field that isn't a string is rejected before any request is made.
     *
     * @return void
     */
    public function testGetProfileRejectsNonStringField(): void
    {
        $guild = new Guild($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        /** @phpstan-ignore argument.type (the wrong type is what's being tested) */
        $guild->getProfile('Horde Heroes', 'Area 52', Region::US, ['members', 42]);
    }

    /**
     * Checks that a field name asked for twice is rejected before any request is made, since the api would keep only
     * the last one.
     *
     * @return void
     */
    public function testGetProfileRejectsRepeatedField(): void
    {
        $guild = new Guild($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        $guild->getProfile(
            'Horde Heroes',
            'Area 52',
            Region::US,
            ['raid_progression:current-tier', 'raid_progression:previous-tier'],
        );
    }

    /**
     * Builds a mock adapter that fails the test if any request is made.
     *
     * @return Adapter the mock adapter
     */
    private function expectNoRequest(): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        return $adapter;
    }

    /**
     * Builds a mock adapter that expects one guild profile request for Horde Heroes on Area 52 with the given
     * parameters besides the guild, realm and region.
     *
     * @param array<string, string> $params the other parameters the request should have
     * @param array<mixed> $response what the adapter returns
     * @return Adapter the mock adapter
     */
    private function expectRequest(array $params, array $response = []): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->once())
            ->method('get')
            ->with('/guilds/profile', [
                'region' => 'us',
                'realm' => 'Area 52',
                'name' => 'Horde Heroes',
                ...$params,
            ])
            ->willReturn($response);

        return $adapter;
    }
}
