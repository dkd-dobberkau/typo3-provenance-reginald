<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Unit\Registry;

use CmsProvenance\ProvenanceReginald\Manifest\Publisher;
use CmsProvenance\ProvenanceReginald\Registry\RegistryError;
use CmsProvenance\ProvenanceReginald\Tests\Support\FakeReginald;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReginaldClientTest extends TestCase
{
    private const TOKEN = 'reg_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    private const MANIFEST = 'https://example.org/.well-known/mx-cogs.json';

    #[Test]
    public function registerSendsBearerAndBody(): void
    {
        $fake = new FakeReginald([FakeReginald::json(200, ['listing_url' => 'https://reginald.allabout.network/x'])]);

        $result = $fake->client($this)->register(new Publisher('example', 'Example Ltd', 'example.org'), self::MANIFEST, self::TOKEN);

        self::assertSame(['listing_url' => 'https://reginald.allabout.network/x'], $result);
        $request = $fake->requests[0];
        self::assertSame('https://reginald.allabout.network/api/v1/register', $request['uri']);
        self::assertSame('POST', $request['method']);
        self::assertSame('Bearer ' . self::TOKEN, $request['options']['headers']['Authorization']);
        self::assertSame('application/json', $request['options']['headers']['Content-Type']);
        self::assertFalse($request['options']['http_errors']);
        self::assertSame(30, $request['options']['timeout']);
        self::assertSame([
            'namespace' => 'example',
            'name' => 'Example Ltd',
            'domain' => 'example.org',
            'manifest_url' => self::MANIFEST,
            'plugin' => 'typo3-provenance-reginald',
        ], json_decode($request['options']['body'], true));
    }

    #[Test]
    public function registerSendsContactOnlyWhenSet(): void
    {
        $fake = new FakeReginald([FakeReginald::json(200, [])]);

        $fake->client($this)->register(new Publisher('example', 'Example Ltd', 'example.org', 'team@example.org'), self::MANIFEST, self::TOKEN);

        self::assertSame('team@example.org', json_decode($fake->requests[0]['options']['body'], true)['contact']);
    }

    #[Test]
    public function statusSendsBearer(): void
    {
        $fake = new FakeReginald([FakeReginald::json(200, ['status' => 'active'])]);

        self::assertSame(['status' => 'active'], $fake->client($this)->status(self::TOKEN));
        self::assertSame('https://reginald.allabout.network/api/v1/publisher/status', $fake->requests[0]['uri']);
        self::assertSame('GET', $fake->requests[0]['method']);
        self::assertSame(15, $fake->requests[0]['options']['timeout']);
    }

    #[Test]
    public function unauthorizedBecomesRegistryError(): void
    {
        $fake = new FakeReginald([FakeReginald::json(401, ['error' => 'Authentication required. Provide a Bearer token.'])]);

        $this->expectException(RegistryError::class);
        $this->expectExceptionMessage('Authentication required. Provide a Bearer token. (HTTP 401)');
        $fake->client($this)->status(self::TOKEN);
    }

    /**
     * @return array<string, array{0: Response|\Throwable}>
     */
    public static function failures(): array
    {
        return [
            'unauthorized' => [FakeReginald::json(401, ['error' => 'Invalid token ' . self::TOKEN])],
            'html body' => [new Response(200, ['Content-Type' => 'text/html'], '<!DOCTYPE html><p>Hi</p>')],
            'server error without body' => [new Response(502)],
            'transport' => [new ConnectException('Could not reach host with ' . self::TOKEN, new Request('GET', 'https://reginald.allabout.network/'))],
        ];
    }

    #[Test]
    #[DataProvider('failures')]
    public function failuresBecomeRegistryErrorWithoutToken(Response|\Throwable $answer): void
    {
        $fake = new FakeReginald([$answer]);
        try {
            $fake->client($this)->status(self::TOKEN);
            self::fail('No RegistryError');
        } catch (RegistryError $error) {
            self::assertStringNotContainsString(self::TOKEN, $error->getMessage());
            self::assertNotSame('', $error->getMessage());
        }
    }
}
