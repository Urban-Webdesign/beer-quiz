import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import { visualizer } from "rollup-plugin-visualizer";

export default defineConfig({
    plugins: [
        vue(),
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
        // Analýza bundlu: ANALYZE=1 npm run build
        ...(process.env.ANALYZE ? [visualizer({
           filename: './dist/stats.html',
           open: true,
           gzipSize: true,
           brotliSize: true,
        })] : []),
    ],
    build: {
        sourcemap: false,
        cssCodeSplit: true,
    },
});
