<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time move of images saved by older versions (storage/app/public/{avatars,stories,covers,
 * chapters,branding}, served through the storage:link symlink) into public/uploads/, and rewrite
 * the stored paths. Safe to run again: files already moved are skipped, originals are kept.
 */
class MoveUploads extends Command
{
    protected $signature = 'toonlanka:move-uploads';

    protected $description = 'Copy older storage/ images into public/uploads and update the database paths';

    private const FOLDER_MAP = [
        'avatars' => 'avatars',
        'stories' => 'covers',
        'covers' => 'covers',
        'chapters' => 'chapters',
        'branding' => 'site',
    ];

    private int $moved = 0;

    private int $missing = 0;

    public function handle(): int
    {
        $updated = 0;

        foreach (DB::table('users')->whereNotNull('avatar')->where('avatar', 'not like', 'uploads/%')->where('avatar', 'not like', 'http%')->get(['id', 'avatar']) as $u) {
            if ($new = $this->moveLegacy($u->avatar)) {
                DB::table('users')->where('id', $u->id)->update(['avatar' => $new]);
                $updated++;
            }
        }

        foreach (DB::table('stories')->whereNotNull('cover_image')->where('cover_image', 'not like', 'uploads/%')->where('cover_image', 'not like', 'http%')->get(['id', 'cover_image']) as $s) {
            if ($new = $this->moveLegacy($s->cover_image)) {
                DB::table('stories')->where('id', $s->id)->update(['cover_image' => $new]);
                $updated++;
            }
        }

        $columns = array_values(array_filter(['content', 'content_en', 'content_si'], fn ($c) => \Schema::hasColumn('chapters', $c)));
        DB::table('chapters')->orderBy('id')->select(array_merge(['id'], $columns))->chunk(100, function ($rows) use ($columns, &$updated) {
            foreach ($rows as $row) {
                $changes = [];
                foreach ($columns as $col) {
                    $html = (string) $row->{$col};
                    if (! str_contains($html, '/storage/')) {
                        continue;
                    }
                    $new = preg_replace_callback(
                        '~(?:https?://[^/"\'\s<>]+)?(?:/[^"\'\s<>]*?)?/storage/((?:stories|chapters)/[A-Za-z0-9_\-]+\.(?:jpe?g|png|webp|gif))~i',
                        fn ($m) => ($path = $this->moveLegacy($m[1])) ? '/'.$path : $m[0],
                        $html
                    );
                    if ($new !== $html) {
                        $changes[$col] = $new;
                    }
                }
                if ($changes) {
                    DB::table('chapters')->where('id', $row->id)->update($changes);
                    $updated++;
                }
            }
        });

        if (\Schema::hasTable('site_settings')) {
            $settings = [];
            foreach (['logo_path', 'favicon_path'] as $key) {
                $value = DB::table('site_settings')->where('key', $key)->value('value');
                if ($value && ! str_starts_with($value, 'uploads/') && ($new = $this->moveLegacy($value))) {
                    $settings[$key] = $new;
                }
            }
            if ($settings) {
                SiteSetting::put($settings);
                $updated += count($settings);
            }
        }

        $this->info("Copied {$this->moved} file(s) into ".Uploads::root().", updated {$updated} record(s).");
        if ($this->missing) {
            $this->warn("{$this->missing} older picture(s) were not found on this server and were left as they were.");
        }

        return self::SUCCESS;
    }

    /** "stories/1_x.jpg" (or "storage/stories/1_x.jpg") -> "uploads/covers/1_x.jpg", copying the file. */
    private function moveLegacy(string $value): ?string
    {
        $value = preg_replace('~^/?storage/~', '', ltrim(trim($value), '/'));
        if (! preg_match('~^(avatars|stories|covers|chapters|branding)/([A-Za-z0-9_\-]+\.(jpe?g|png|webp|gif|ico|svg))$~i', $value, $m)) {
            return null;
        }
        if (strtolower($m[3]) === 'svg') {
            return null; // SVG uploads are no longer accepted (they can carry scripts)
        }

        $source = collect([\Illuminate\Support\Facades\Storage::disk('public')->path($value), public_path('storage/'.$value)])->first(fn ($p) => is_file($p));
        if (! $source) {
            $this->missing++;

            return null;
        }

        $folder = self::FOLDER_MAP[strtolower($m[1])];
        $target = Uploads::dir($folder).DIRECTORY_SEPARATOR.$m[2];
        if (! is_file($target)) {
            copy($source, $target);
            @chmod($target, 0644);
            $this->moved++;
        }

        return "uploads/{$folder}/{$m[2]}";
    }
}
