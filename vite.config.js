import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const devHost = process.env.VITE_DEV_HOST || '127.0.0.1';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        sourcemap: false,
        chunkSizeWarningLimit: 700,
        rollupOptions: {
            output: {
                manualChunks: {
                    inertia: ['@inertiajs/react', 'react', 'react-dom'],
                    ui: ['bootstrap', 'lucide-react'],
                },
            },
        },
    },
    server: {
        host: devHost,
        hmr: {
            host: devHost,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
