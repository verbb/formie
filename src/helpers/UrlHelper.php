<?php
namespace verbb\formie\helpers;

use Craft;
use craft\helpers\UrlHelper as CraftUrlHelper;

class UrlHelper extends CraftUrlHelper
{
    // Static Methods
    // =========================================================================

    /**
     * Appends the current request's query parameters to a URL as encoded literal values.
     *
     * Redirect URLs are later rendered as object templates so tokens like `{id}` resolve. Craft's
     * `url()` decodes braces in query values, so request parameters are encoded here (RFC 3986)
     * to keep them literal text that can never form a template tag.
     */
    public static function appendRequestQueryString($url)
    {
        $url = (string)$url;
        $request = Craft::$app->getRequest();

        if ($url === '' || !$request->getIsSiteRequest()) {
            return $url;
        }

        $params = $request->getQueryParams();
        $generalConfig = Craft::$app->getConfig()->getGeneral();

        $exclude = array_filter([
            'action',
            $generalConfig->pathParam,
            $generalConfig->tokenParam,
            $request->csrfParam,
            'x-craft-preview',
            'x-craft-live-preview',
        ]);

        foreach ($exclude as $key) {
            unset($params[$key]);
        }

        if (!$params) {
            return $url;
        }

        $fragment = null;

        if (($hashPos = strrpos($url, '#')) !== false) {
            $fragment = substr($url, $hashPos + 1);
            $url = substr($url, 0, $hashPos);
        }

        $existingParams = [];
        $existingQuery = '';
        $baseUrl = $url;

        if (($queryPos = strpos($url, '?')) !== false) {
            $existingQuery = substr($url, $queryPos + 1);
            parse_str($existingQuery, $existingParams);
            $baseUrl = substr($url, 0, $queryPos);
        }

        // Explicit redirect parameters take precedence and stay byte-for-byte intact, so placeholders
        // such as `{id}` in the configured URL can still be resolved afterwards.
        $params = array_diff_key($params, $existingParams);

        $params = array_filter($params, function($value) {
            return $value !== null && $value !== '';
        });

        $requestQuery = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        $query = implode('&', array_filter([$existingQuery, $requestQuery], function($value) {
            return $value !== '';
        }));

        $result = $baseUrl;

        if ($query !== '') {
            $result .= '?' . $query;
        }

        if ($fragment !== null) {
            $result .= '#' . $fragment;
        }

        return $result;
    }
}
