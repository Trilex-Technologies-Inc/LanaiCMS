<?php
/** Local media uploads only. Keep the original for large screens and downloads. */
final class LanaiResponsive
{
    private const WIDTHS = [640, 1280];

    private static function variant(string $file, int $width): string
    {
        return dirname($file).'/w'.$width.'_'.basename($file);
    }

    public static function generate($source, string $file, string $ext): void
    {
        if (!in_array($ext, ['jpg','jpeg','png'], true)) return;
        if ($ext !== 'png' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file, 'IFD0');
            if (($exif['Orientation'] ?? 1) != 1) return;
        }
        $w = imagesx($source);
        $h = imagesy($source);
        foreach (self::WIDTHS as $width) {
            if ($width >= $w) continue;
            $height = max(1, (int)round($h*$width/$w));
            if ($height > 4096) continue;
            $small = imagecreatetruecolor($width, $height);
            if (!$small) continue;
            if ($ext === 'png') {
                imagealphablending($small, false);
                imagesavealpha($small, true);
            }
            $path = self::variant($file, $width);
            $ok = imagecopyresampled($small, $source, 0, 0, 0, 0, $width, $height, $w, $h)
                && ($ext === 'png' ? @imagepng($small, $path) : @imagejpeg($small, $path, 82));
            imagedestroy($small);
            if (!$ok || !is_file($path) || !filesize($path) || filesize($path) >= filesize($file)) {
                if (is_file($path)) @unlink($path);
            }
        }
    }

    public static function remove(string $file): void
    {
        foreach (self::WIDTHS as $width) {
            $variant = self::variant($file, $width);
            if (is_file($variant)) @unlink($variant);
        }
    }

    public static function attributes(string $url, array $cfg): array
    {
        $base = rtrim($cfg['url'] ?? '', '/').'/';
        $path = str_starts_with($url, $base) ? substr($url, strlen($base)) : $url;
        if (empty($cfg['datadir']) || !preg_match('~^datacenter/media/image/[a-f0-9]{24}\.(?:png|jpe?g)$~D', $path)) return [];
        $file = $cfg['datadir'].'/media/image/'.basename($path);
        $size = @getimagesize($file);
        if (!$size) return [];
        $sources = [];
        foreach (self::WIDTHS as $width) {
            if ($size[0] > $width && is_file(self::variant($file, $width))) {
                $sources[] = $base.self::variant($path, $width).' '.$width.'w';
            }
        }
        if ($sources) $sources[] = $base.$path.' '.$size[0].'w';
        return ['width'=>$size[0], 'height'=>$size[1], 'srcset'=>implode(', ', $sources)];
    }
}
