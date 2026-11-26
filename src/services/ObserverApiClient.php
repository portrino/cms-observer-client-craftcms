<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\services;

use craft\helpers\App;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends the report to the CMS Observer configured by CMS_OBSERVER_API_URL and CMS_OBSERVER_TOKEN.
 */
final class ObserverApiClient
{
    // long enough for a report with many plugins, short enough not to hang a cron job
    private const TIMEOUT_SECONDS = 10;

    /**
     * @param \Closure(string): (string|null) $env reads an environment variable, App::env() by default
     */
    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly ?\Closure $env = null,
    ) {
    }

    /**
     * @param array<string, mixed> $report
     *
     * @throws \RuntimeException when the client isn't configured or the Observer doesn't accept the report
     */
    public function pushReport(array $report): void
    {
        $apiUrl = $this->setting('CMS_OBSERVER_API_URL');
        $token = $this->setting('CMS_OBSERVER_TOKEN');
        if ($apiUrl === '' || $token === '') {
            throw new \RuntimeException('CMS Observer client is not configured: set the environment variables CMS_OBSERVER_API_URL and CMS_OBSERVER_TOKEN.', 1764115200);
        }
        // the token and the version inventory must never travel in cleartext
        if (strtolower((string) parse_url($apiUrl, PHP_URL_SCHEME)) !== 'https') {
            throw new \RuntimeException(sprintf('CMS Observer API URL must use https, got "%s".', $apiUrl), 1764115201);
        }

        try {
            $response = $this->httpClient->request('POST', rtrim($apiUrl, '/') . '/api/v1/sites/report', [
                RequestOptions::HEADERS => [
                    'Authorization' => 'Bearer ' . $token,
                    // without it the Observer answers a validation error (422) with an HTML page
                    'Accept' => 'application/json',
                ],
                RequestOptions::JSON => $report,
                RequestOptions::TIMEOUT => self::TIMEOUT_SECONDS,
                // following a redirect would hand the bearer token to wherever it points
                RequestOptions::ALLOW_REDIRECTS => false,
                // the status is checked below, with the Observer's reason
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Sending the report to the CMS Observer failed: ' . $e->getMessage(), 1764115202, $e);
        }

        if ($response->getStatusCode() !== 202) {
            throw new \RuntimeException(sprintf('CMS Observer rejected the report (HTTP %d): %s', $response->getStatusCode(), $this->reason($response, $token)), 1764115203);
        }
    }

    /**
     * "message" says why a 409 was rejected (the reported domains don't match the project's URL),
     * "detail" names the invalid field of a 422.
     */
    private function reason(ResponseInterface $response, string $token): string
    {
        $body = (array) json_decode((string) $response->getBody(), true);
        $reason = $body['message'] ?? $body['detail'] ?? null;

        // never show the token, even if the response echoes it
        return is_string($reason) && trim($reason) !== '' ? str_replace($token, '***', trim($reason)) : $response->getReasonPhrase();
    }

    private function setting(string $name): string
    {
        $value = $this->env !== null ? ($this->env)($name) : App::env($name);

        return is_string($value) ? trim($value) : '';
    }
}
