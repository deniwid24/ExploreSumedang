import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 'resources/css/style.css', 'resources/js/app.js', 'resources/css/mahasiswa.css', 'resources/js/mahasiswa.js',
                'resources/css/explore.css', 'resources/css/explore-home.css', 'resources/css/explore-kategori.css', 'resources/css/explore-bino.css',
                'resources/css/explore-kerajinan.css', 'resources/css/explore-kuliner-detail.css', 'resources/css/explore-wisata.css', 'resources/css/explore-penginapan.css',
                'resources/css/explore-oleh-oleh.css', 'resources/css/explore-jasa-lokal.css', 'resources/css/explore-kuliner.css', 'resources/css/explore-about.css',
                'resources/css/explore-v2.css', 'resources/js/explore-v2.js',
                'resources/css/explore-partner-register.css', 'resources/js/explore-partner-register.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        fs: {
            deny: ['.env', '.env.*', '*.{crt,pem,key,p12,pfx,cer,der}', '.npmrc', '.yarnrc.yml', '**/.git/**', '**/resources/images/oleh-oleh-catalog/preview/**', '**/resources/images/jasa-lokal-catalog/preview/**', '**/resources/images/kuliner-catalog/preview/**'],
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
