<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\services;

/**
 * Turns what Craft knows about the installation into the CMS Observer's report payload
 * (POST /api/v1/sites/report). Pure: CraftEnvironment collects the input.
 */
final class ReportBuilder
{
    /**
     * @param array{coreVersion: string, phpVersion: string, dbVersion: string, dbPlatform: ?string, clientVersion: string, applicationContext: ?string} $versions
     * @param array<string, array<string, mixed>> $pluginInfo Plugins::getAllPluginInfo(), keyed by handle
     * @param list<string|null> $siteUrls base URLs of all sites
     *
     * @return array<string, mixed>
     */
    public function build(array $versions, array $pluginInfo, array $siteUrls): array
    {
        return $versions + [
            'domains' => $this->domains($siteUrls),
            'packages' => array_map($this->package(...), array_keys($pluginInfo), $pluginInfo),
        ];
    }

    /**
     * @param array<string, mixed> $info
     *
     * @return array{name: string, type: string, title: string, version: string, active: bool, composerName: ?string}
     */
    private function package(string $handle, array $info): array
    {
        return [
            'name' => $handle,
            'type' => 'plugin',
            // the Observer rejects an empty title or version (422)
            'title' => self::text($info['name'] ?? null) ?? $handle,
            'version' => self::text($info['version'] ?? null) ?? '0.0.0',
            'active' => ($info['isEnabled'] ?? false) === true,
            'composerName' => self::text($info['packageName'] ?? null),
        ];
    }

    /**
     * Hosts of all sites, lowercase, unique and sorted; sites without an absolute base URL have none.
     *
     * @param list<string|null> $siteUrls
     *
     * @return list<string>
     */
    private function domains(array $siteUrls): array
    {
        $hosts = array_filter(array_map(
            static fn(?string $url): ?string => is_string($host = parse_url((string)$url, PHP_URL_HOST)) ? strtolower($host) : null,
            $siteUrls,
        ), static fn(?string $host): bool => $host !== null);
        $hosts = array_unique($hosts);
        sort($hosts);

        return $hosts;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
