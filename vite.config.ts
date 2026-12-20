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
  build: {
    // One chunk per module page is fine; warn only on really large chunks.
    chunkSizeWarningLimit: 600,
  },
})
