<?php
declare(strict_types=1);
namespace Dharma\Component\DharmaShop\Administrator\Image;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\Event;
\defined('_JEXEC') or die;

/** No catalog queries. A disabled plugin leaves the safe original URL available. */
final class ImageUrl
{
    private static array $resolved = [];
    private static array $sizes = [];
    public static function absolute(string $path): string
    {
        $path = trim(explode('#', $path, 2)[0]);
        if ($path === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $path)) return '';
        if (preg_match('~^https?://~i', $path)) {
            $encoded = preg_replace_callback('/\s/', static fn (array $m): string => rawurlencode($m[0]), $path);
            return filter_var($encoded, FILTER_VALIDATE_URL) ? $encoded : '';
        }
        if (str_starts_with($path, '//') || str_contains($path, ':') || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) return '';
        $segments = array_map(static fn (string $seg): string => rawurlencode(rawurldecode($seg)), explode('/', ltrim($path, '/')));
        return rtrim(Uri::root(), '/') . '/' . implode('/', $segments);
    }
    public static function resolve(string $source, string $context): string
    {
        $source = self::absolute($source);
        if ($source === '' || !preg_match('/^[a-z][a-z0-9_.-]{0,79}$/D', $context)) return $source;
        $key = $context . "\0" . $source;
        if (isset(self::$resolved[$key])) return self::$resolved[$key];
        $request = new ImageRequest($source, $context);
        try {
            PluginHelper::importPlugin('dharmashop');
            Factory::getApplication()->getDispatcher()->dispatch('onDharmaShopImagePrepare', new Event('onDharmaShopImagePrepare',
                ['request'=>$request, 'settings'=>clone ComponentHelper::getParams('com_dharmashop')]));
        } catch (\Throwable $error) {
            Log::add('Image context ' . $context . ': ' . get_class($error), Log::WARNING, 'com_dharmashop');
        }
        self::$sizes[$key] = [max(0, $request->width), max(0, $request->height)];
        return self::$resolved[$key] = self::absolute($request->url) ?: $source;
    }

    /** Размеры изображения для контекста: [ширина, высота] или [0, 0], если неизвестны (SVG, внешний адрес, плагин нарезки выключен). */
    public static function size(string $source, string $context): array
    {
        self::resolve($source, $context);

        return self::$sizes[$context . "\0" . self::absolute($source)] ?? [0, 0];
    }

    /** Атрибуты ` width="…" height="…"` для тега `img` (резерв места под изображение, меньше сдвигов макета); пусто, если размеры неизвестны. */
    public static function attrs(string $source, string $context): string
    {
        [$width, $height] = self::size($source, $context);

        return $width > 0 && $height > 0 ? ' width="' . $width . '" height="' . $height . '"' : '';
    }
}
