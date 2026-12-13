<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_urls_resolve_every_kind_of_stored_value(): void
    {
        $this->assertNull(Uploads::url(null));
        $this->assertNull(Uploads::url(''));
        $this->assertSame('https://lh3.googleusercontent.com/a/x', Uploads::url('https://lh3.googleusercontent.com/a/x'));
        $this->assertSame('http://localhost/uploads/covers/1_2_abcdefgh.jpg', Uploads::url('uploads/covers/1_2_abcdefgh.jpg'));
        $this->assertSame('http://localhost/uploads/covers/1_2_abcdefgh.jpg', Uploads::url('/uploads/covers/1_2_abcdefgh.jpg'));
        $this->assertSame(asset('storage/stories/1_old.jpg'), Uploads::url('stories/1_old.jpg'));
        $this->assertSame(asset('storage/stories/1_old.jpg'), Uploads::url('storage/stories/1_old.jpg'));
    }

    public function test_older_storage_images_are_moved_into_public_uploads(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        foreach (['avatars/5_aaaaaaaaaaaaaaaaaaaaaaaa.png', 'stories/5_bbbbbbbbbbbbbbbbbbbbbbbb.jpg', 'chapters/5_cccccccccccccccccccccccc.png', 'branding/logo.png'] as $p) {
            $disk->put($p, 'img');
        }

        $user = User::factory()->author()->create(['avatar' => 'avatars/5_aaaaaaaaaaaaaaaaaaaaaaaa.png']);
        $story = $user->stories()->create(['title_en' => 'Old', 'status' => 'draft', 'cover_image' => 'stories/5_bbbbbbbbbbbbbbbbbbbbbbbb.jpg']);
        $chapter = $story->chapters()->create([
            'title_en' => 'One', 'status' => 'draft', 'chapter_number' => 1,
            'content_en' => '<p>x</p><img src="http://127.0.0.1:8000/storage/chapters/5_cccccccccccccccccccccccc.png" width="300"><img src="/storage/chapters/5_gone.png">',
        ]);
        SiteSetting::put(['logo_path' => 'branding/logo.png']);

        $this->artisan('toonlanka:move-uploads')->assertSuccessful();

        $this->assertSame('uploads/avatars/5_aaaaaaaaaaaaaaaaaaaaaaaa.png', $user->fresh()->avatar);
        $this->assertSame('uploads/covers/5_bbbbbbbbbbbbbbbbbbbbbbbb.jpg', $story->fresh()->cover_image);
        $html = $chapter->fresh()->content_en;
        $this->assertStringContainsString('src="/uploads/chapters/5_cccccccccccccccccccccccc.png" width="300"', $html);
        $this->assertStringContainsString('src="/storage/chapters/5_gone.png"', $html); // missing file: left alone
        $this->assertSame('uploads/site/logo.png', SiteSetting::current()->logo_path);
        foreach (['avatars/5_aaaaaaaaaaaaaaaaaaaaaaaa.png', 'covers/5_bbbbbbbbbbbbbbbbbbbbbbbb.jpg', 'chapters/5_cccccccccccccccccccccccc.png', 'site/logo.png'] as $p) {
            $this->assertFileExists($this->uploadedFile('uploads/'.$p));
        }

        // Running it again changes nothing.
        $this->artisan('toonlanka:move-uploads')->assertSuccessful();
        $this->assertSame('uploads/covers/5_bbbbbbbbbbbbbbbbbbbbbbbb.jpg', $story->fresh()->cover_image);
    }
}
