<?php

namespace App\Services;

/** Deja la foto del plato cuadrada (recorte al centro) de 800x800 y la guarda como JPG liviano. */
class PhotoResizer
{
    public static function squareJpeg(string $source, string $dest, int $size = 800): bool
    {
        if (! function_exists('imagecreatefromstring')) {
            return false;
        }
        $data = @file_get_contents($source);
        $img = $data === false ? false : @imagecreatefromstring($data);
        if (! $img) {
            return false;
        }

        // las fotos del celular vienen "acostadas": se respeta la orientacion EXIF
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($rot !== 0 && ($r = imagerotate($img, $rot, 0))) {
                $img = $r;
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $side = min($w, $h);
        $out = imagecreatetruecolor($size, $size);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $img, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        $tmp = $dest.'.tmp';
        $ok = imagejpeg($out, $tmp, 82) && rename($tmp, $dest);

        return $ok;
    }
}
