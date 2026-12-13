<?php

return [
    /*
    | Where uploaded images are saved. Default: public/uploads inside Laravel (served directly,
    | no storage:link symlink needed). On cPanel hosting where the site's web folder is
    | public_html (not Laravel's public/), set UPLOADS_PATH=/home/USER/public_html/uploads.
    */
    'path' => env('UPLOADS_PATH') ?: null,

    // Public base URL of that folder. Default: {APP_URL or current host}/uploads
    'url' => env('UPLOADS_URL') ?: null,

    'max_kb' => 5120,
];
