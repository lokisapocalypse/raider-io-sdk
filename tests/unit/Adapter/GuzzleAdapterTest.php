<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Adapter;

use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use Fusani\RaiderIO\Exception\RateLimitException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Throwable;

#[CoversClass(GuzzleAdapter::class)]
#[UsesClass(RaiderIOException::class)]
class GuzzleAdapterTest extends TestCase
{
    /** @var list<RequestInterface> */
    protected array $requests = [];

    protected MockHandler $handler;

    /**
     * Builds an adapter whose Guzzle client returns the given responses instead of calling the network.
     *
     * @param list<Response|Throwable> $responses the responses to return, or exceptions to throw, in order
     * @param string $url the url where the requests will be made
     * @param float $timeout the seconds to wait for a whole request
     * @param float $connectTimeout the seconds to wait to connect
     * @param string|null $accessKey the api key to send with every request, or null for none
     * @return GuzzleAdapter
     */
    protected function adapterReturning(
        array $responses,
        string $url = 'https://raider.io/api/v1',
        float $timeout = GuzzleAdapter::DEFAULT_TIMEOUT,
        float $connectTimeout = GuzzleAdapter::DEFAULT_CONNECT_TIMEOUT,
        ?string $accessKey = null
    ): GuzzleAdapter {
        $this->handler = new MockHandler($responses);

        $stack = HandlerStack::create($this->handler);
        $stack->push(Middleware::mapRequest(function (RequestInterface $request): RequestInterface {
            $this->requests[] = $request;
            return $request;
        }));

        return new GuzzleAdapter($url, new Client(['handler' => $stack]), $timeout, $connectTimeout, $accessKey);
    }

    /**
     * Checks that the base url keeps the scheme, host and path but drops the query string.
     *
     * @return void
     */
    public function testConstructBuildsBaseUrl(): void
    {
        $adapter = new GuzzleAdapter('https://raider.io/api/v1?ignored=1');

        $this->assertSame('https://raider.io/api/v1', $adapter->getBaseUrl());
    }

    /**
     * Checks that a url without a path gives a base url without one.
     *
     * @return void
     */
    public function testConstructWithoutPath(): void
    {
        $adapter = new GuzzleAdapter('https://raider.io');

        $this->assertSame('https://raider.io', $adapter->getBaseUrl());
    }

    /**
     * Checks that a url without a scheme or host is rejected.
     *
     * @return void
     */
    public function testConstructRejectsRelativeUrl(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GuzzleAdapter('/api/v1');
    }

    /**
     * Checks that a negative timeout is rejected.
     *
     * @return void
     */
    public function testConstructRejectsNegativeTimeout(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GuzzleAdapter('https://raider.io/api/v1', null, -1.0);
    }

    /**
     * Checks that a negative connect timeout is rejected.
     *
     * @return void
     */
    public function testConstructRejectsNegativeConnectTimeout(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GuzzleAdapter('https://raider.io/api/v1', null, 10.0, -1.0);
    }

    /**
     * Checks that the base url can be changed after the adapter is built.
     *
     * @return void
     */
    public function testChangeBaseUrl(): void
    {
        $adapter = new GuzzleAdapter('https://raider.io/api/v1');

        $this->assertSame($adapter, $adapter->changeBaseUrl('https://example.com/api'));
        $this->assertSame('https://example.com/api', $adapter->getBaseUrl());
    }

    /**
     * Checks that a GET request goes through the client passed in, to the base url plus the path, with the params
     * as the query string, and returns the decoded JSON body.
     *
     * @return void
     */
    public function testGetSuccess(): void
    {
        $adapter = $this->adapterReturning([new Response(200, [], '{"name":"Thrall"}')]);

        $result = $adapter->get('/characters/profile', ['region' => 'us', 'name' => 'Thrall']);

        $this->assertSame(['name' => 'Thrall'], $result);
        $this->assertSame('GET', $this->requests[0]->getMethod());
        $this->assertSame(
            'https://raider.io/api/v1/characters/profile?region=us&name=Thrall',
            (string) $this->requests[0]->getUri()
        );
    }

    /**
     * Checks that the region param is only sent in the query string, and doesn't change the base url between
     * requests.
     *
     * @return void
     */
    public function testGetRegionDoesNotChangeBaseUrl(): void
    {
        $adapter = $this->adapterReturning(
            [new Response(200, [], '{}'), new Response(200, [], '{}')],
            'https://us.example.com/api'
        );

        $adapter->get('/characters/profile', ['region' => 'eu']);
        $adapter->get('/characters/profile', ['region' => 'kr']);

        $this->assertSame('https://us.example.com/api', $adapter->getBaseUrl());
        $this->assertSame(
            'https://us.example.com/api/characters/profile?region=eu',
            (string) $this->requests[0]->getUri()
        );
        $this->assertSame(
            'https://us.example.com/api/characters/profile?region=kr',
            (string) $this->requests[1]->getUri()
        );
    }

    /**
     * Checks that requests are sent with the default timeouts.
     *
     * @return void
     */
    public function testRequestsUseDefaultTimeouts(): void
    {
        $adapter = $this->adapterReturning([new Response(200, [], '{}')]);

        $adapter->get('/characters/profile', []);

        $options = $this->handler->getLastOptions();
        $this->assertSame(10.0, $options['timeout']);
        $this->assertSame(5.0, $options['connect_timeout']);
    }

    /**
     * Checks that requests are sent with the timeouts the adapter is built with.
     *
     * @return void
     */
    public function testRequestsUseGivenTimeouts(): void
    {
        $adapter = $this->adapterReturning([new Response(200, [], '{}')], 'https://raider.io/api/v1', 30.0, 2.5);

        $adapter->get('/test', []);

        $options = $this->handler->getLastOptions();
        $this->assertSame(30.0, $options['timeout']);
        $this->assertSame(2.5, $options['connect_timeout']);
    }

    /**
     * Checks that a 404 response throws a NotFoundException with the status as its code and the api's message.
     *
     * @return void
     */
    public function testGetNotFound(): void
    {
        $adapter = $this->adapterReturning([
            new Response(404, [], '{"statusCode":404,"error":"Not Found","message":"Could not find character"}'),
        ]);

        try {
            $adapter->get('/characters/profile', []);
            $this->fail('Expected a NotFoundException.');
        } catch (NotFoundException $e) {
            $this->assertSame(404, $e->getCode());
            $this->assertSame('Raider.IO responded with 404 Not Found: Could not find character', $e->getMessage());
            $this->assertNotNull($e->getPrevious());
        }
    }

    /**
     * Checks that the 400 the live api sends for an unknown character throws a NotFoundException.
     *
     * @return void
     */
    public function testGetUnknownCharacter(): void
    {
        $adapter = $this->adapterReturning([
            new Response(
                400,
                [],
                '{"statusCode":400,"error":"Bad Request","message":"Could not find requested character"}'
            ),
        ]);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionCode(400);

        $adapter->get('/characters/profile', []);
    }

    /**
     * Checks that a 429 response throws a RateLimitException.
     *
     * @return void
     */
    public function testGetRateLimited(): void
    {
        $adapter = $this->adapterReturning([new Response(429)]);

        $this->expectException(RateLimitException::class);
        $this->expectExceptionCode(429);

        $adapter->get('/characters/profile', []);
    }

    /**
     * Checks that a connection failure throws a RaiderIOException with a code of 0.
     *
     * @return void
     */
    public function testGetConnectionFailure(): void
    {
        $adapter = $this->adapterReturning([
            new ConnectException('Connection refused', new Request('GET', 'https://raider.io/api/v1')),
        ]);

        try {
            $adapter->get('/characters/profile', []);
            $this->fail('Expected a RaiderIOException.');
        } catch (RaiderIOException $e) {
            $this->assertSame(RaiderIOException::class, $e::class);
            $this->assertSame(0, $e->getCode());
            $this->assertSame('Raider.IO request failed: Connection refused', $e->getMessage());
            $this->assertInstanceOf(ConnectException::class, $e->getPrevious());
        }
    }

    /**
     * Checks that the access key is sent as the `access_key` query parameter with every request.
     *
     * @return void
     */
    public function testGetSendsAccessKey(): void
    {
        $adapter = $this->adapterReturning(
            [new Response(200, [], '{}'), new Response(200, [], '{}')],
            accessKey: 'abc123'
        );

        $adapter->get('/characters/profile', ['region' => 'us']);
        $adapter->get('/mythic-plus/affixes', []);

        $this->assertSame(
            'https://raider.io/api/v1/characters/profile?region=us&access_key=abc123',
            (string) $this->requests[0]->getUri()
        );
        $this->assertSame(
            'https://raider.io/api/v1/mythic-plus/affixes?access_key=abc123',
            (string) $this->requests[1]->getUri()
        );
    }

    /**
     * Checks that an empty access key counts as none, so an unset environment variable doesn't send an empty one.
     *
     * @return void
     */
    public function testGetWithEmptyAccessKey(): void
    {
        $adapter = $this->adapterReturning([new Response(200, [], '{}')], accessKey: '');

        $adapter->get('/characters/profile', ['region' => 'us']);

        $this->assertSame(
            'https://raider.io/api/v1/characters/profile?region=us',
            (string) $this->requests[0]->getUri()
        );
    }

    /**
     * Checks that an error response with an access key keeps its exception class, code and message, and chains a
     * copy of the Guzzle exception with the key hidden in its message and left out of its request, but with its
     * response. Guzzle leaves the query string out of the message itself.
     *
     * @return void
     */
    public function testErrorResponseHidesAccessKey(): void
    {
        $adapter = $this->adapterReturning(
            [new Response(429, ['Retry-After' => '30'], '{"message":"Too many requests"}')],
            accessKey: 'se cr+t/1'
        );

        try {
            $adapter->get('/characters/profile', ['region' => 'us']);
            $this->fail('Expected a RateLimitException.');
        } catch (RateLimitException $e) {
            $this->assertSame(429, $e->getCode());
            $this->assertSame('Raider.IO responded with 429 Too Many Requests: Too many requests', $e->getMessage());

            $previous = $e->getPrevious();
            $this->assertInstanceOf(ClientException::class, $previous);
            $this->assertStringNotContainsString('access_key', $previous->getMessage());
            $this->assertSame(
                'https://raider.io/api/v1/characters/profile?region=us',
                (string) $previous->getRequest()->getUri()
            );
            $this->assertSame('30', $previous->getResponse()->getHeaderLine('Retry-After'));
        }
    }

    /**
     * Checks that a connection failure with an access key hides the key where the message gives the url, and chains a
     * TransferException whose request leaves the key out.
     *
     * @return void
     */
    public function testConnectionFailureHidesAccessKey(): void
    {
        $key = 'se cr+t/1';
        $url = 'https://raider.io/api/v1/characters/profile?' . http_build_query(['access_key' => $key]);
        $adapter = $this->adapterReturning(
            [new ConnectException('cURL error 7: refused for ' . $url, new Request('GET', $url))],
            accessKey: $key
        );

        try {
            $adapter->get('/characters/profile', []);
            $this->fail('Expected a RaiderIOException.');
        } catch (RaiderIOException $e) {
            $this->assertSame(RaiderIOException::class, $e::class);
            $this->assertSame(0, $e->getCode());
            $this->assertSame(
                'Raider.IO request failed: cURL error 7: refused for '
                    . 'https://raider.io/api/v1/characters/profile?access_key=[hidden]',
                $e->getMessage()
            );

            $previous = $e->getPrevious();
            $this->assertInstanceOf(TransferException::class, $previous);
            $this->assertSame(
                'https://raider.io/api/v1/characters/profile',
                (string) $previous->getRequest()->getUri()
            );
        }
    }

    /**
     * Checks that the access key isn't an argument anywhere in a failed request's stack traces, which error trackers
     * record when PHP keeps exception arguments.
     *
     * @return void
     */
    public function testExceptionTracesHideAccessKey(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        $adapter = $this->adapterReturning([new Response(403)], accessKey: 'abc123');

        try {
            $adapter->get('/characters/profile', ['region' => 'us']);
            $this->fail('Expected a RaiderIOException.');
        } catch (RaiderIOException $e) {
            for ($exception = $e; $exception !== null; $exception = $exception->getPrevious()) {
                $trace = json_encode($exception->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $this->assertIsString($trace);
                $this->assertStringContainsString('"region":"us"', $trace);
                $this->assertStringNotContainsString('abc123', $trace);
            }
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previous);
        }
    }

    /**
     * Checks that var_dump() and debuggers show the access key masked.
     *
     * @return void
     */
    public function testDebugInfoHidesAccessKey(): void
    {
        $adapter = $this->adapterReturning([], accessKey: 'abc123');

        $this->assertSame('[hidden]', $adapter->__debugInfo()['accessKey']);
        $this->assertNull($this->adapterReturning([])->__debugInfo()['accessKey']);
    }

    /**
     * Checks that a response body that isn't a JSON object or array is returned as an empty array.
     *
     * @return void
     */
    public function testGetNonJsonBody(): void
    {
        $adapter = $this->adapterReturning([new Response(200, [], 'not json')]);

        $this->assertSame([], $adapter->get('/characters/profile', []));
    }
}
