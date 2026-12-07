<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Helper upload file.
 * Poster, logo, dan foto profil disimpan di disk publik (storage/app/public).
 * Berkas sensitif (SIK, SK, sertifikat, lampiran pendaftaran) di disk lokal privat
 * dan dilayani lewat FileController (otorisasi per peran).
 */
class Files
{
    public const PUBLIC_FOLDERS = ['poster', 'logo', 'avatar'];

    public static function disk(): string
    {
        return config('filesystems.uploads', 'public');
    }

    public static function diskFor(string $folder): string
    {
        if (self::disk() === 's3') {
            return 's3';
        }

        return in_array($folder, self::PUBLIC_FOLDERS, true) ? 'public' : 'local';
    }

    public static function diskForPath(?string $path): string
    {
        if (! $path || str_starts_with($path, 'mivent_assets/') || str_starts_with($path, 'http')) {
            return 'public';
        }
        foreach (['local', 'public', self::disk()] as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    return $disk;
                }
            } catch (\Throwable) {
                //
            }
        }
        $folder = explode('/', $path)[0] ?? '';

        return self::diskFor($folder);
    }

    /** Simpan file ke folder tertentu, kembalikan path relatif. */
    public static function store(?UploadedFile $file, string $folder): ?string
    {
        if (! $file) {
            return null;
        }
        $disk = self::diskFor($folder);

        $path = $file->store($folder, [
            'disk' => $disk,
            'visibility' => $disk === 'public' ? 'public' : 'private',
        ]);
        if ($path) {
            self::rememberName($path, $file->getClientOriginalName());
        }

        return $path;
    }

    /** Simpan nama asli untuk sebuah path (nama dibersihkan, ekstensi dipastikan ada). */
    public static function rememberName(string $path, ?string $original): void
    {
        $nama = self::cleanName((string) $original, $path);
        if ($nama === '' || ! self::namesTableReady()) {
            return;
        }
        DB::table('file_originals')->updateOrInsert(['path' => $path], ['original_name' => $nama, 'updated_at' => now(), 'created_at' => now()]);
    }

    /**
     * Nama tampilan + unduhan: nama asli bila tercatat; jika tidak, label yang mudah dibaca
     * + ekstensi dari path (mis. "Sertifikat LKMM-TD FMIPA.pdf").
     */
    public static function displayName(?string $path, ?string $fallbackLabel = null): string
    {
        if (! $path) {
            return '';
        }
        if (self::namesTableReady()) {
            $asli = DB::table('file_originals')->where('path', $path)->value('original_name');
            if ($asli) {
                return $asli;
            }
        }
        $label = trim((string) $fallbackLabel) !== '' ? $fallbackLabel : 'Berkas';

        return self::cleanName($label, $path);
    }

    /** Pastikan nama aman untuk header & berakhiran ekstensi berkas sebenarnya. */
    public static function cleanName(string $name, string $path): string
    {
        $name = trim(str_replace(['/', '\\', '"', "\r", "\n", "\0"], ' ', basename(str_replace('\\', '/', $name))));
        $name = preg_replace('/\s+/', ' ', $name) ?? '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === '' && self::exists($path)) {
            $ext = self::extFromMime((string) self::mime($path));
        }
        $base = pathinfo($name, PATHINFO_FILENAME);
        $punya = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== '' && $punya !== $ext && ! ($ext === 'jpeg' && $punya === 'jpg') && ! ($ext === 'jpg' && $punya === 'jpeg')) {
            $base = $name;
        } elseif ($punya !== '') {
            $ext = $punya;
        }
        $base = Str::limit(trim($base), 150, '');
        if ($base === '') {
            $base = 'berkas';
        }

        return $ext !== '' ? $base.'.'.$ext : $base;
    }

    private static function extFromMime(string $mime): string
    {
        return match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/zip' => 'zip',
            default => '',
        };
    }

    private static ?bool $tabelSiap = null;

    private static function namesTableReady(): bool
    {
        try {
            return self::$tabelSiap ??= Schema::hasTable('file_originals');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Reset cache (dipakai setelah migrasi saat testing). */
    public static function flushCache(): void
    {
        self::$tabelSiap = null;
    }

    /** URL publik dari path. Path yang diawali "mivent_assets/" dianggap aset statis di /public. */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'mivent_assets/') || str_starts_with($path, 'http')) {
            return str_starts_with($path, 'http') ? $path : asset($path);
        }
        $disk = self::diskForPath($path);
        if ($disk === 'public' || $disk === 's3') {
            return Storage::disk($disk)->url($path);
        }

        return null;
    }

    public static function exists(?string $path): bool
    {
        if (! $path || str_starts_with($path, 'mivent_assets/') || str_starts_with($path, 'http')) {
            return (bool) $path;
        }

        return Storage::disk(self::diskForPath($path))->exists($path);
    }

    public static function mime(?string $path): ?string
    {
        if (! $path || ! self::exists($path)) {
            return null;
        }

        return Storage::disk(self::diskForPath($path))->mimeType($path) ?: null;
    }

    /**
     * Sajikan berkas. $downloadName = label/nama tampilan; ekstensi selalu dipastikan.
     * Unduh: Content-Disposition attachment; Lihat: inline. Content-Type mengikuti isi berkas.
     */
    public static function response(string $path, ?string $downloadName = null, bool $download = false): StreamedResponse
    {
        abort_unless(self::exists($path), 404);
        $disk = Storage::disk(self::diskForPath($path));
        $name = self::displayName($path, $downloadName);
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';

        return $disk->response($path, $name, ['Content-Type' => $mime], $download ? 'attachment' : 'inline');
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'mivent_assets/')) {
            Storage::disk(self::diskForPath($path))->delete($path);
            if (self::namesTableReady()) {
                DB::table('file_originals')->where('path', $path)->delete();
            }
        }
    }
}
