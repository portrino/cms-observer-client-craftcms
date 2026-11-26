<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Portrino\CmsObserverClient\services\ObserverApiClient;
use Psr\Http\Message\RequestInterface;

final class ObserverApiClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface, options: array<string, mixed>}> */
    private array $sent = [];

    public function testSendsTheReportAsJsonWithoutFollowingRedirects(): void
    {
        $this->client(new Response(202))->pushReport(['coreVersion' => '5.12.4']);

        $request = $this->sent[0]['request'];
        self::assertSame('https://observer.test/api/v1/sites/report', (string) $request->getUri());
        self::assertSame('Bearer secret', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('{"coreVersion":"5.12.4"}', (string) $request->getBody());
        self::assertFalse($this->sent[0]['options']['allow_redirects']);
        self::assertGreaterThan(0, $this->sent[0]['options']['timeout']);
    }

    public function testThrowsWhenNothingIsConfigured(): void
    {
        $this->expectExceptionCode(1764115200);
        $this->client(new Response(202), [])->pushReport([]);
    }

    public function testRefusesToSendTheTokenOverPlainHttp(): void
    {
        try {
            $this->client(new Response(202), ['CMS_OBSERVER_API_URL' => 'http://observer.test', 'CMS_OBSERVER_TOKEN' => 'secret'])->pushReport([]);
            self::fail('Expected an exception for a non-https API URL');
        } catch (\RuntimeException $e) {
            self::assertSame(1764115201, $e->getCode());
        }
        self::assertSame([], $this->sent);
    }

    public function testThrowsWhenTheObserverIsUnreachable(): void
    {
        $this->expectExceptionCode(1764115202);
        $this->client(new ConnectException('Connection refused', new Request('POST', 'https://observer.test')))->pushReport([]);
    }

    public function testShowsTheObserversMessageWithoutTheToken(): void
    {
        $this->expectExceptionMessage('CMS Observer rejected the report (HTTP 409): Report from staging.example.com does not match (token ***)');
        $this->client(new Response(409, [], '{"status":"rejected","message":"Report from staging.example.com does not match (token secret)"}'))->pushReport([]);
    }

    public function testNamesTheInvalidFieldOfAValidationError(): void
    {
        $this->expectExceptionMessage('CMS Observer rejected the report (HTTP 422): packages[3].version: This value should not be blank.');
        $this->client(new Response(422, [], '{"title":"Validation Failed","detail":"packages[3].version: This value should not be blank."}'))->pushReport([]);
    }

    public function testFallsBackToTheReasonPhrase(): void
    {
        $this->expectExceptionMessage('CMS Observer rejected the report (HTTP 500): Internal Server Error');
        $this->client(new Response(500, [], '<html>Error</html>'))->pushReport([]);
    }

    /**
     * @param array<string, string> $env
     */
    private function client(Response|\Throwable $response, array $env = ['CMS_OBSERVER_API_URL' => 'https://observer.test/', 'CMS_OBSERVER_TOKEN' => ' secret ']): ObserverApiClient
    {
        $stack = HandlerStack::create(new MockHandler([$response]));
        $stack->push(Middleware::history($this->sent));

        return new ObserverApiClient(new Client(['handler' => $stack]), static fn (string $name): ?string => $env[$name] ?? null);
    }
}
