<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    /** Each test saves uploads in its own temporary folder, never in public/uploads. */
    protected string $uploadsRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploadsRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tl-uploads-'.bin2hex(random_bytes(6));
        config(['uploads.path' => $this->uploadsRoot, 'uploads.url' => 'http://localhost/uploads']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploadsRoot);
        parent::tearDown();
    }

    /**
     * Switching users inside one test: clear Sanctum's cached user first, or it keeps returning the
     * previous one (each real HTTP request starts fresh, so this only matters in tests).
     */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->app['auth']->guard('sanctum')->forgetUser();

        return parent::actingAs($user, $guard);
    }

    /** Absolute path of a stored "uploads/..." value inside the test folder. */
    protected function uploadedFile(string $path): string
    {
        return $this->uploadsRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, substr($path, strlen('uploads/')));
    }
}
