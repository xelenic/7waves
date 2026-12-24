import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/admin.js',
                'resources/css/kiosk.css',
                'resources/js/kiosk.js',
                'resources/js/draw.js',
                'resources/js/draw-kiosk.js',
                'resources/js/photo.js',
                'resources/js/wheel.js',
            ],
            refresh: true,
            fonts: [
                bunny('Figtree', {
                    weights: [400, 600, 700],
                }),
                bunny('Marcellus', {
                    weights: [400],
                }),
                bunny('Great Vibes', {
                    weights: [400],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
