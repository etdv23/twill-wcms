import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import path from 'node:path';

export default defineConfig({
    build: {
        outDir: 'dist',
        emptyOutDir: true
    },
    plugins: [
        laravel({
            input: ['resources/css/tailwind.css'],
            hotFile: 'public/etdv/twill-wcms/hot',
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: [
                '**/storage/framework/views/**',
                '**/vendor/**'],
        },
    },
});
