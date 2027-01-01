<?php

declare(strict_types=1);

namespace Modules\Link\Services;

final class UrlParameterMerger
{
    /**
     * Merge UTM and custom query parameters onto a destination URL while preserving
     * existing query parameters and URL fragments (#anchor).
     *
     * @param  array<string, string>  $params
     */
    public function merge(string $url, array $params): string
    {
        $clean = [];
        foreach ($params as $key => $value) {
            $k = trim((string) $key);
            $v = trim((string) $value);
            if ($k !== '' && $v !== '') {
                $clean[$k] = $v;
            }
        }

        if ($clean === []) {
            return $url;
        }

        $fragment = '';
        $hashPos = strpos($url, '#');
        if ($hashPos !== false) {
            $fragment = substr($url, $hashPos);
            $url = substr($url, 0, $hashPos);
        }

        $existingQuery = [];
        $queryPos = strpos($url, '?');
        if ($queryPos !== false) {
            parse_str(substr($url, $queryPos + 1), $parsed);
            foreach ($parsed as $k => $v) {
                if (is_string($k) && is_string($v)) {
                    $existingQuery[$k] = $v;
                }
            }
            $url = substr($url, 0, $queryPos);
        }

        $merged = array_merge($existingQuery, $clean);

        return $url.'?'.http_build_query($merged, '', '&', PHP_QUERY_RFC3986).$fragment;
    }
}
