import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import laravel from 'laravel-vite-plugin'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/js/main.ts'],
      refresh: ['resources/views/spa.blade.php'],
    }),
    vue({
      template: {
        // Keep asset URLs in templates as written; laravel-vite-plugin resolves them.
        transformAssetUrls: { base: null, includeAbsolute: false },
      },
    }),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  // Inside the Docker "node" service the dev server listens on every address, and the browser
  // reaches it on VITE_HMR_HOST (the VPS name or localhost).
  server: process.env.VITE_DEV_SERVER === 'docker'
    ? { host: '0.0.0.0', port: 5173, strictPort: true, hmr: { host: process.env.VITE_HMR_HOST ?? 'localhost' }, watch: { usePolling: true } }
    : undefined,
  build: {
    // One chunk per module page is fine; warn only on really large chunks.
    chunkSizeWarningLimit: 600,
  },
})
