<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * POST /api/upload-image  (multipart: image, folder)
 *
 *   avatars  -> any signed-in user
 *   covers   -> authors (story covers)
 *   chapters -> authors (pictures inside chapters)
 *   site     -> admins (logo, favicon; signed in at /admin)
 *
 * Returns { success, path, url, width, height }. Forms then save the `path` as plain JSON.
 */
class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['folder' => ['required', Rule::in(Uploads::FOLDERS)]], [
            'folder.in' => 'Unknown upload type.',
        ]);
        $folder = $request->input('folder');
        $owner = $this->owner($request, $folder);

        $mimes = $folder === 'site' ? 'jpeg,jpg,png,webp,gif,ico' : 'jpeg,jpg,png,webp,gif';
        $request->validate([
            'image' => array_filter([
                'required', 'file', $folder === 'site' ? null : 'image', 'mimes:'.$mimes, 'max:'.config('uploads.max_kb', 5120),
            ]),
        ], [
            'image.required' => 'Choose an image to upload.',
            'image.image' => 'Images must be JPG, PNG, WEBP or GIF.',
            'image.mimes' => $folder === 'site' ? 'Use a JPG, PNG, WEBP, GIF or ICO image.' : 'Images must be JPG, PNG, WEBP or GIF.',
            'image.max' => 'Images must be 5 MB or smaller.',
            'image.uploaded' => 'The image could not be uploaded. It may be larger than the server allows.',
        ]);

        $file = $request->file('image');
        if (! isset(Uploads::MIME_EXT[$file->getMimeType()])) {
            return response()->json(['message' => 'Images must be JPG, PNG, WEBP or GIF.', 'errors' => ['image' => ['Images must be JPG, PNG, WEBP or GIF.']]], 422);
        }

        return response()->json(Uploads::store($file, $folder, $owner->id), 201);
    }

    private function owner(Request $request, string $folder): User
    {
        if ($folder === 'site') {
            $admin = Auth::guard('admin')->user();
            abort_unless($admin && $admin->is_admin, 403, 'Only admins can upload site images.');

            return $admin;
        }

        $user = $request->user('sanctum');
        abort_unless($user, 401, 'Please log in to upload images.');
        abort_if(in_array($folder, ['covers', 'chapters'], true) && ! $user->is_author, 403, 'Join as an author to upload story images.');

        return $user;
    }
}
