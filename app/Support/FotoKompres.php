<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Simpan foto unggahan customer dengan auto-kompres:
 * sisi terpanjang maks $maksSisi px, JPEG kualitas 82.
 * Foto kecil yang sudah ringan dibiarkan apa adanya.
 */
class FotoKompres
{
    public static function simpan(UploadedFile $file, string $folder, int $maksSisi = 1600): string
    {
        $isi = @file_get_contents($file->getRealPath());
        $info = $isi !== false ? @getimagesizefromstring($isi) : false;
        if ($info === false || ! function_exists('imagecreatefromstring')) {
            return $file->store($folder, 'local');
        }
        [$lebar, $tinggi] = $info;
        // Sudah kecil dan ringan: simpan asli.
        if (max($lebar, $tinggi) <= $maksSisi && strlen($isi) <= 400 * 1024) {
            return $file->store($folder, 'local');
        }
        $img = @imagecreatefromstring($isi);
        if ($img === false) {
            return $file->store($folder, 'local');
        }
        // Hormati orientasi EXIF (foto HP sering miring).
        if (function_exists('exif_read_data') && in_array($info[2], [IMAGETYPE_JPEG], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $img = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
            $lebar = imagesx($img);
            $tinggi = imagesy($img);
        }
        $skala = min(1, $maksSisi / max($lebar, $tinggi));
        if ($skala < 1) {
            $baru = imagecreatetruecolor((int) round($lebar * $skala), (int) round($tinggi * $skala));
            $putih = imagecolorallocate($baru, 255, 255, 255);
            imagefill($baru, 0, 0, $putih);
            imagecopyresampled($baru, $img, 0, 0, 0, 0, imagesx($baru), imagesy($baru), $lebar, $tinggi);
            imagedestroy($img);
            $img = $baru;
        }
        ob_start();
        imagejpeg($img, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($img);
        if ($jpeg === false || $jpeg === '') {
            return $file->store($folder, 'local');
        }
        $path = trim($folder, '/').'/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    /**
     * Thumbnail pratinjau editor (maks 400px, JPEG q72), dibuat sekali lalu
     * di-cache di disk lokal. Foto asli tetap dipakai undangan publik.
     * Kunci cache memuat mtime+ukuran, jadi foto pengganti otomatis baru.
     */
    public static function thumbnail(string $path, int $maksSisi = 400): ?string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($path) || ! function_exists('imagecreatefromstring')) {
            return null;
        }
        $kunci = sha1($path.'|'.$disk->lastModified($path).'|'.$disk->size($path).'|'.$maksSisi);
        $thumb = 'thumb-cache/'.$kunci.'.jpg';
        if ($disk->exists($thumb)) {
            return $thumb;
        }
        $isi = $disk->get($path);
        $info = $isi !== null ? @getimagesizefromstring($isi) : false;
        if ($info === false) {
            return null;
        }
        [$lebar, $tinggi] = $info;
        if (max($lebar, $tinggi) <= $maksSisi && strlen($isi) <= 80 * 1024) {
            return $path; // sudah ringan, tidak perlu salinan
        }
        $img = @imagecreatefromstring($isi);
        if ($img === false) {
            return null;
        }
        $skala = min(1, $maksSisi / max($lebar, $tinggi));
        $baru = imagecreatetruecolor(max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala)));
        $putih = imagecolorallocate($baru, 255, 255, 255);
        imagefill($baru, 0, 0, $putih);
        imagecopyresampled($baru, $img, 0, 0, 0, 0, imagesx($baru), imagesy($baru), $lebar, $tinggi);
        imagedestroy($img);
        ob_start();
        imagejpeg($baru, null, 72);
        $jpeg = ob_get_clean();
        imagedestroy($baru);
        if ($jpeg === false || $jpeg === '') {
            return null;
        }
        $disk->put($thumb, $jpeg);

        return $thumb;
    }

    /** Hapus thumbnail cache milik foto lama (semua ukuran) saat diganti/dihapus. */
    public static function hapusThumbnail(?string $path): void
    {
        if (! $path) {
            return;
        }
        $disk = Storage::disk('local');
        foreach ([400] as $maksSisi) {
            // mtime/ukuran file lama mungkin sudah hilang; sapu pola kunci tak bisa
            // ditebak, jadi cukup hapus bila file masih ada sebelum dihapus.
            if ($disk->exists($path)) {
                $kunci = sha1($path.'|'.$disk->lastModified($path).'|'.$disk->size($path).'|'.$maksSisi);
                $disk->delete('thumb-cache/'.$kunci.'.jpg');
            }
        }
    }
}
