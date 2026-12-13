import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

// React "islands" mounted inside the Blade layout (Bootstrap + public/css/toonlanka.css).
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/studio.jsx', 'resources/js/story-reader.jsx', 'resources/js/chapter-editor.jsx', 'resources/js/chapter-reader.jsx',
                'resources/js/story-reviews.jsx', 'resources/js/profile-settings.jsx'],
            refresh: true,
        }),
        react(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
