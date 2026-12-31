import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    publicDir: 'resources/preview-public',
    build: {
        outDir: 'dist',
        emptyOutDir: true
    },
    plugins: [
        laravel({
            input: ['resources/css/tw.css', 'resources/assets/js/wcms-preview.js'],
            buildDirectory: 'vendor/etdv/twill-wcms',
        }),
        tailwindcss(),
    ],
});
