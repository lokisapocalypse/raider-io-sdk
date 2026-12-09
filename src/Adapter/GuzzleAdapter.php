<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Adapter;

use Fusani\RaiderIO\Exception\RaiderIOException;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Uri;
use InvalidArgumentException;

/**
 * Adapter that makes its requests with Guzzle.
 */
class GuzzleAdapter implements Adapter
{
    public const DEFAULT_TIMEOUT = 10.0;

    public const DEFAULT_CONNECT_TIMEOUT = 5.0;

    protected string $baseUrl;

    protected ClientInterface $client;

    protected float $timeout;

    protected float $connectTimeout;

    protected ?string $accessKey;

    /**
     * Builds an adapter whose base url is the scheme, host and path of the given url.
     *
     * The timeouts are sent with every request, so they apply to a client passed in as well. So is the access key, as
     * the `access_key` query parameter, when there is one.
     *
     * @param string $url the url where the requests will be made
     * @param ClientInterface|null $client the Guzzle client to send requests with, or null for a default one
     * @param float $timeout the seconds to wait for a whole request, or 0 to wait forever
     * @param float $connectTimeout the seconds to wait to connect, or 0 to wait forever
     * @param string|null $accessKey the Raider.IO api key to send with every request, or null or an empty string for
     *     none
     * @throws InvalidArgumentException if the url has no scheme or host, or a timeout is negative
     */
    public function __construct(
        string $url,
        ?ClientInterface $client = null,
        float $timeout = self::DEFAULT_TIMEOUT,
        float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        #[\SensitiveParameter] ?string $accessKey = null
    ) {
        // break the url down
        $parts = parse_url($url);

        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new InvalidArgumentException(sprintf('"%s" is not an absolute url.', $url));
        }

        if ($timeout < 0 || $connectTimeout < 0) {
            throw new InvalidArgumentException('Timeouts can\'t be negative.');
        }

        // build the base url
        $this->baseUrl = sprintf(
            '%s://%s%s',
            $parts['scheme'],
            $parts['host'],
            $parts['path'] ?? ''
        );

        $this->client = $client ?? new Client();
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
        $this->accessKey = $accessKey === '' ? null : $accessKey;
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
     * Returns the url that request paths are appended to.
     *
     * @return string the base url
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Changes the url that request paths are appended to.
     *
     * @param string $url the new base url
     * @return self this adapter
     */
    public function changeBaseUrl(string $url): self
    {
        $this->baseUrl = $url;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @param string $path the path where the request will be made
     * @param array<string, string|int|float|bool|null> $params the query string parameters
     * @return array<mixed> the decoded response
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function get(string $path, array $params): array
    {
        return $this->request('GET', $path, $params);
    }

    /**
     * Sends a request to the base url plus the path, with the params and the access key, if there is one, as the query
     * string, and the timeouts, and decodes the response.
     *
     * The key is added here, from the property, so it's never an argument in an exception's stack trace.
     *
     * @param string $method the HTTP method
     * @param string $path the path appended to the base url
     * @param array<string, string|int|float|bool|null> $params the query string parameters
     * @return array<mixed> the decoded response
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    protected function request(string $method, string $path, array $params): array
    {
        $query = $this->accessKey === null ? $params : [...$params, 'access_key' => $this->accessKey];
        $options = [
            'timeout' => $this->timeout,
            'connect_timeout' => $this->connectTimeout,
        ];

        try {
            $response = $this->client->request($method, $this->baseUrl . $path . '?' . http_build_query($query), $options);
        } catch (BadResponseException $e) {
            // Guzzle throws on 4xx and 5xx responses
            throw RaiderIOException::fromResponse($e->getResponse(), $this->withoutAccessKey($e));
        } catch (GuzzleException $e) {
            // no usable response: connection failures, timeouts, too many redirects
            throw RaiderIOException::fromTransferFailure($this->withoutAccessKey($e));
        }

        return $this->decode((string) $response->getBody());
    }

    /**
     * Keeps the access key out of a Guzzle exception, whose message and request have the url with the key in it.
     * Without a key, it returns the exception as it is. With one, it rebuilds an error response's exception as the
     * same class, with `access_key=[hidden]` in its message and the key left out of its request's url, and with its
     * response, so callers can still read headers such as Retry-After. Any other failure becomes a TransferException
     * with the key hidden the same way.
     *
     * @param GuzzleException $exception the exception Guzzle threw
     * @return GuzzleException the exception, without the key
     */
    protected function withoutAccessKey(#[\SensitiveParameter] GuzzleException $exception): GuzzleException
    {
        if ($this->accessKey === null) {
            return $exception;
        }

        $message = str_replace(
            'access_key=' . urlencode($this->accessKey),
            'access_key=[hidden]',
            $exception->getMessage()
        );

        if ($exception instanceof BadResponseException) {
            $request = $exception->getRequest();
            $request = $request->withUri(Uri::withoutQueryValue($request->getUri(), 'access_key'));

            return new ($exception::class)($message, $request, $exception->getResponse());
        }

        $request = $exception instanceof TransferException ? $exception->getRequest() : null;
        $request = $request?->withUri(Uri::withoutQueryValue($request->getUri(), 'access_key'));

        return new TransferException($message, $request ?? new Request('GET', $this->baseUrl));
    }

    /**
     * Decodes a JSON response body into an array.
     *
     * @param string $body the response body
     * @return array<mixed> the decoded body, or an empty array if it isn't a JSON object or array
     */
    protected function decode(string $body): array
    {
        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }
}
