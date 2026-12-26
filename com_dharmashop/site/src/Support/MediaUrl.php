<?php
declare(strict_types=1);

namespace Dharma\Component\DharmaShop\Site\Support;

use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

final class MediaUrl
{
    /** Убирает служебный хвост Media Joomla, разрешает только локальный путь и HTTP(S). */
    public static function absolute(string $path): string
    {
        $path = trim(explode('#', $path, 2)[0]);
        if ($path === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $path)) {
            return '';
        }
        if (preg_match('~^https?://~i', $path)) {
            $encoded = preg_replace_callback('/\s/', static fn (array $m): string => rawurlencode($m[0]), $path);

            return filter_var($encoded, FILTER_VALIDATE_URL) ? $encoded : '';
        }
        if (str_starts_with($path, '//') || str_contains($path, ':') || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) {
            return '';
        }

        $segments = array_map(static fn (string $seg): string => rawurlencode(rawurldecode($seg)), explode('/', ltrim($path, '/')));

        return rtrim(Uri::root(), '/') . '/' . implode('/', $segments);
    }
}
