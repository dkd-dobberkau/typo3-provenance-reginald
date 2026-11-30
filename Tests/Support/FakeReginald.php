<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Support;

use CmsProvenance\ProvenanceReginald\Registry\ReginaldClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Answers the client's requests in order and records them.
 */
final class FakeReginald
{
    /** @var list<array{uri: string, method: string, options: array<string, mixed>}> */
    public array $requests = [];

    /**
     * @param list<ResponseInterface|\Throwable> $answers
     */
    public function __construct(private array $answers) {}

    public static function json(int $status, array $body): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    public function client(TestCase $test): ReginaldClient
    {
        $requestFactory = (fn() => $this->createStub(RequestFactory::class))->call($test);
        $requestFactory->method('request')->willReturnCallback(function (string $uri, string $method = 'GET', array $options = []): ResponseInterface {
            $this->requests[] = ['uri' => $uri, 'method' => $method, 'options' => $options];
            $answer = array_shift($this->answers) ?? throw new \LogicException('Unexpected request ' . $uri);
            if ($answer instanceof \Throwable) {
                throw $answer;
            }

            return $answer;
        });

        return new ReginaldClient($requestFactory);
    }
}
