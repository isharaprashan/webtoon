<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Every uploaded image lives in public/uploads/{avatars|covers|chapters|site}/ and is served
 * directly by the web server (no storage:link symlink).
 *
 * The database stores the relative path, e.g. "uploads/covers/7_1734000000_ab12cd34.jpg".
 * Files are named "{ownerId}_{time}_{random8}.{ext}" so the app can check that a path sent
 * with a form (avatar, cover) was uploaded by the same person.
 */
class Uploads
{
    public const FOLDERS = ['avatars', 'covers', 'chapters', 'site'];

    public const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    // New names are {owner}_{time}_{random8}; files moved from older versions keep {owner}_{random24}.
    private const NAME = '[0-9]+_[A-Za-z0-9_]+\.(?:jpe?g|png|webp|gif|ico)';

    /** Absolute filesystem folder that holds uploads/ (no trailing slash). */
    public static function root(): string
    {
        return rtrim(config('uploads.path') ?: public_path('uploads'), '/\\');
    }

    /** Make sure uploads/{folder} exists and the web server can read it. */
    public static function dir(string $folder): string
    {
        self::assertFolder($folder);
        $dir = self::root().DIRECTORY_SEPARATOR.$folder;
        File::ensureDirectoryExists($dir, 0755);
        // mkdir() modes are reduced by the host's umask, so set them explicitly.
        @chmod(self::root(), 0755);
        @chmod($dir, 0755);
        self::protectRoot();

        return $dir;
    }

    /** Save an uploaded image and describe it: path, url, width, height. */
    public static function store(UploadedFile $file, string $folder, int $ownerId): array
    {
        $ext = self::MIME_EXT[$file->getMimeType()] ?? null;
        if (! $ext) {
            throw new RuntimeException('Unsupported image type.');
        }

        $name = self::newName($ownerId, $ext);
        $file->move(self::dir($folder), $name);

        return self::describe("uploads/{$folder}/{$name}");
    }

    /** Save raw image bytes (e.g. pictures from a Word document). Returns the relative path. */
    public static function storeBytes(string $bytes, string $folder, int $ownerId, string $ext): string
    {
        $name = self::newName($ownerId, $ext);
        $full = self::dir($folder).DIRECTORY_SEPARATOR.$name;
        if (file_put_contents($full, $bytes) === false) {
            throw new RuntimeException('Could not save the image.');
        }
        @chmod($full, 0644);

        return "uploads/{$folder}/{$name}";
    }

    public static function describe(string $path): array
    {
        $full = self::fullPath($path);
        @chmod($full, 0644);
        $size = $full && is_file($full) ? (@getimagesize($full) ?: [null, null]) : [null, null];

        return ['success' => true, 'path' => $path, 'url' => self::url($path), 'width' => $size[0], 'height' => $size[1]];
    }

    /**
     * Public URL for a stored value:
     *  - https://... (e.g. Google profile photos) as-is
     *  - uploads/... -> {base}/uploads/...
     *  - legacy storage paths (stories/x.jpg, storage/...) -> /storage/...
     */
    public static function url(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $value)) {
            return $value;
        }
        $value = ltrim($value, '/');
        if (str_starts_with($value, 'uploads/')) {
            $base = config('uploads.url') ?: asset('uploads');

            return rtrim($base, '/').'/'.substr($value, 8);
        }
        if (str_starts_with($value, 'storage/')) {
            return asset($value);
        }

        return asset('storage/'.$value);
    }

    /** Filesystem path of a managed "uploads/..." value, or null. */
    public static function fullPath(?string $path): ?string
    {
        $path = ltrim((string) $path, '/');
        if (! preg_match('~^uploads/(avatars|covers|chapters|site)/'.self::NAME.'$~', $path)) {
            return null;
        }

        return self::root().DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, substr($path, 8));
    }

    public static function exists(?string $path): bool
    {
        $full = self::fullPath($path);

        return $full !== null && is_file($full);
    }

    /** True when $path is an existing upload in $folder made by $ownerId. */
    public static function isOwnedUpload(?string $path, string $folder, int $ownerId): bool
    {
        return (bool) preg_match('~^uploads/'.preg_quote($folder, '~').'/'.$ownerId.'_[0-9]+_[a-z0-9]{8}\.[a-z]{3,4}$~', (string) $path)
            && self::exists($path);
    }

    /** Delete a stored image: a managed upload, or a legacy file on the "public" disk. URLs are ignored. */
    public static function delete(?string $value): void
    {
        $value = ltrim(trim((string) $value), '/');
        if ($value === '' || preg_match('~^https?://~i', $value) || str_contains($value, '..')) {
            return;
        }
        if (str_starts_with($value, 'uploads/')) {
            $full = self::fullPath($value);
            if ($full && is_file($full)) {
                @unlink($full);
            }

            return;
        }
        Storage::disk('public')->delete(preg_replace('~^storage/~', '', $value));
    }

    /** Remove every upload made by this owner (account deletion). */
    public static function deleteOwnedBy(int $ownerId): void
    {
        foreach (self::FOLDERS as $folder) {
            foreach (glob(self::root().DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR.$ownerId.'_*') ?: [] as $file) {
                if (preg_match('~^'.$ownerId.'_[A-Za-z0-9_]+\.(?:jpe?g|png|webp|gif|ico)$~', basename($file))) {
                    @unlink($file);
                }
            }
        }
    }

    /** Never run scripts from the uploads folder (only images are saved there anyway). */
    private static function protectRoot(): void
    {
        $file = self::root().DIRECTORY_SEPARATOR.'.htaccess';
        if (! is_file($file)) {
            @file_put_contents($file, implode("\n", [
                '# ToonLanka uploads: images only, never run scripts from here.',
                '<FilesMatch "\.(?i:php\d?|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp|html?|svg)$">',
                '    <IfModule mod_authz_core.c>',
                '        Require all denied',
                '    </IfModule>',
                '    <IfModule !mod_authz_core.c>',
                '        Order allow,deny',
                '        Deny from all',
                '    </IfModule>',
                '</FilesMatch>',
                '',
            ]));
            @chmod($file, 0644);
        }
    }

    private static function newName(int $ownerId, string $ext): string
    {
        return $ownerId.'_'.time().'_'.Str::lower(Str::random(8)).'.'.$ext;
    }

    private static function assertFolder(string $folder): void
    {
        if (! in_array($folder, self::FOLDERS, true)) {
            throw new RuntimeException("Unknown upload folder [{$folder}].");
        }
    }
}
