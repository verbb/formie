<?php
namespace verbb\formie\helpers;

use verbb\formie\Formie;

use Craft;
use craft\helpers\UrlHelper as CraftUrlHelper;

class UrlHelper extends CraftUrlHelper
{
    // Static Methods
    // =========================================================================

    public static function siteActionUrl(string $path = '', array|string|null $params = null, ?string $scheme = null, ?bool $showScriptName = null): string
    {
        // Swap the domain to resolve to the current site for front-end requests.
        // Note that this should only be done for other domains, hence the check for host changes.
        // Otherwise, sub-directory installs would be affected.
        // https://github.com/verbb/formie/issues/2479
        $url = static::actionUrl($path, $params, $scheme, $showScriptName);

        return static::swapCpHostForSiteHost($url);
    }

    /**
     * Returns the site action URL for an endpoint visitors post to.
     *
     * Craft puts every action URL on the control panel route in headless mode, where Formie's form
     * lookups are limited to forms the current user can manage, so guests get "Invalid form handle".
     */
    public static function frontEndActionUrl(string $path = '', array|string|null $params = null, ?string $scheme = null, ?bool $showScriptName = null): string
    {
        $generalConfig = Craft::$app->getConfig()->getGeneral();
        $headlessMode = $generalConfig->headlessMode;
        $generalConfig->headlessMode = false;

        try {
            $url = static::actionUrl($path, $params, $scheme, $showScriptName);
        } finally {
            $generalConfig->headlessMode = $headlessMode;
        }

        return static::onRequestedSiteOrigin($url);
    }

    /**
     * Moves a URL built on `@web` to the current site's domain when the page was requested on that domain.
     *
     * Craft builds action URLs on `@web`, so a multi-site install that sets it to the primary site's URL renders forms
     * on other domains with cross-origin endpoints, which browsers block. Only swaps when Craft is answering on the
     * site's own host, so decoupled front ends, internal hosts and headless sites keep their URLs.
     */
    public static function onRequestedSiteOrigin(string $url): string
    {
        $request = Craft::$app->getRequest();

        if (!$request->getIsSiteRequest() || Craft::$app->getConfig()->getGeneral()->headlessMode) {
            return $url;
        }

        $web = parse_url((string)Craft::getAlias('@web', false));
        $site = parse_url(static::baseSiteUrl());
        $webHost = $web['host'] ?? null;
        $siteHost = $site['host'] ?? null;

        // With `@web` in a subfolder, index.php isn't at the root of the site's domain.
        if (!$webHost || !$siteHost || trim($web['path'] ?? '', '/') !== '') {
            return $url;
        }

        $webAuthority = $webHost . (isset($web['port']) ? ':' . $web['port'] : '');
        $siteAuthority = $siteHost . (isset($site['port']) ? ':' . $site['port'] : '');

        if (strcasecmp($webAuthority, $siteAuthority) === 0 || strcasecmp($siteHost, (string)$request->getHostName()) !== 0) {
            return $url;
        }

        // Craft gives the URL the request's scheme, which can differ from `@web`'s.
        if (!preg_match('#^https?://' . preg_quote($webAuthority, '#') . '(?=/|$)#i', $url, $match)) {
            return $url;
        }

        return ($site['scheme'] ?? 'https') . '://' . $siteAuthority . substr($url, strlen($match[0]));
    }

    /**
     * Replaces the CP host with the site host only when the URL host matches the CP host exactly.
     *
     * Nested subdomains like `my-project.staging.example.com` must not be corrupted when the CP
     * host is `staging.example.com` (blind `str_replace` would yield `my-project.my-project…`).
     */
    public static function swapCpHostForSiteHost(string $url, ?string $baseCpUrlHost = null, ?string $baseSiteUrlHost = null): string
    {
        $baseSiteUrlHost ??= parse_url(static::baseSiteUrl())['host'] ?? '';
        $baseCpUrlHost ??= parse_url(static::baseCpUrl())['host'] ?? '';
        $urlHost = parse_url($url)['host'] ?? '';

        if ($baseCpUrlHost && $baseSiteUrlHost && $urlHost === $baseCpUrlHost && $baseCpUrlHost !== $baseSiteUrlHost) {
            return str_replace($baseCpUrlHost, $baseSiteUrlHost, $url);
        }

        return $url;
    }

    /**
     * Appends the current request's query string params to a URL as literal values.
     *
     * Unlike Craft's `UrlHelper::url()`, `{` and `}` are encoded so values cannot be
     * interpreted as reference/object-template syntax if the URL is parsed again later.
     */
    public static function appendRequestQueryString(string $url): string
    {
        $request = Craft::$app->getRequest();

        if (!$request->getIsSiteRequest()) {
            return $url;
        }

        $queryParams = static::getRedirectQueryParams();

        if ($queryParams === []) {
            return $url;
        }

        return static::appendQueryParams($url, $queryParams);
    }

    public static function appendQueryParams(string $url, array $queryParams): string
    {
        $fragment = null;

        if (($hashPos = strrpos($url, '#')) !== false) {
            $fragment = substr($url, $hashPos + 1);
            $url = substr($url, 0, $hashPos);
        }

        $existingParams = [];
        $baseUrl = $url;

        if (($queryPos = strpos($url, '?')) !== false) {
            parse_str(substr($url, $queryPos + 1), $existingParams);
            $baseUrl = substr($url, 0, $queryPos);
        }

        // Request params first; params already on the redirect URL take precedence.
        $mergedParams = array_merge($queryParams, $existingParams);

        if ($mergedParams === []) {
            return $baseUrl . ($fragment !== null ? '#' . $fragment : '');
        }

        $query = http_build_query($mergedParams, '', '&', PHP_QUERY_RFC3986);
        $result = $baseUrl . '?' . $query;

        if ($fragment !== null) {
            $result .= '#' . $fragment;
        }

        return $result;
    }

    /**
     * Returns query string params from the current request that are safe to append to redirect URLs.
     *
     * @return array<string, mixed>
     */
    public static function getRedirectQueryParams(): array
    {
        $request = Craft::$app->getRequest();

        return static::filterRedirectQueryParams($request->getIsConsoleRequest() ? [] : $request->getQueryParams());
    }

    public static function filterRedirectQueryParams(array $params): array
    {
        $allowed = Formie::$plugin->getSettings()->completionQueryAllowlist;
        $result = [];

        foreach ($allowed as $key) {
            // Even explicitly added keys cannot smuggle credentials or nested input.
            if (!is_string($key) || preg_match('/token|csrf|formie|craft|password|authorization|^action$|^redirect$/i', $key)) {
                continue;
            }

            if (array_key_exists($key, $params) && is_scalar($params[$key]) && !preg_match('/[\x00-\x1f\x7f]/', (string)$params[$key])) {
                $result[$key] = (string)$params[$key];
            }
        }

        return $result;
    }
}
