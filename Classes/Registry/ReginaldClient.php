<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Registry;

use CmsProvenance\ProvenanceReginald\Manifest\Publisher;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * The write API of the REGINALD registry (https://reginald.allabout.network/api.html).
 * The token comes from the caller and is only ever sent as a Bearer header.
 */
final readonly class ReginaldClient
{
    public const BASE_URL = 'https://reginald.allabout.network';
    public const PLUGIN = 'typo3-provenance-reginald';

    public function __construct(
        private RequestFactory $requestFactory,
    ) {}

    /**
     * Tells the registry where the manifest is; the registry crawls it.
     *
     * @return array<mixed> the decoded answer
     */
    public function register(Publisher $publisher, string $manifestUrl, string $token): array
    {
        $body = array_filter([
            'namespace' => $publisher->namespace,
            'name' => $publisher->name,
            'domain' => $publisher->domain,
            'manifest_url' => $manifestUrl,
            'contact' => $publisher->contact,
            'plugin' => self::PLUGIN,
        ], static fn(string $value): bool => $value !== '');

        return $this->send('POST', '/api/v1/register', $token, 30, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<mixed> subscription and listing status
     */
    public function status(string $token): array
    {
        return $this->send('GET', '/api/v1/publisher/status', $token, 15);
    }

    /**
     * @return array<mixed>
     */
    private function send(string $method, string $path, string $token, int $timeout, ?string $body = null): array
    {
        $options = [
            'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
            'http_errors' => false,
            'timeout' => $timeout,
        ];
        if ($body !== null) {
            $options['headers']['Content-Type'] = 'application/json';
            $options['body'] = $body;
        }

        try {
            $response = $this->requestFactory->request(self::BASE_URL . $path, $method, $options);
        } catch (GuzzleException $exception) {
            throw new RegistryError($this->redact('Registry not reachable: ' . $exception->getMessage(), $token), 1796030001, $exception);
        }

        return $this->decode($response, $token);
    }

    /**
     * @return array<mixed>
     */
    private function decode(ResponseInterface $response, string $token): array
    {
        $status = $response->getStatusCode();
        $data = json_decode((string)$response->getBody(), true);
        if ($status < 200 || $status >= 300) {
            $reason = is_array($data) && is_string($data['error'] ?? null) ? $data['error'] : 'Registry request failed';
            throw new RegistryError($this->redact($reason . ' (HTTP ' . $status . ')', $token), 1796030002);
        }
        if (!is_array($data)) {
            throw new RegistryError('Registry answered with something other than JSON (HTTP ' . $status . ')', 1796030003);
        }

        return $data;
    }

    private function redact(string $message, string $token): string
    {
        return $token === '' ? $message : str_replace($token, '[token]', $message);
    }
}
