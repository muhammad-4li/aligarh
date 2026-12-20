import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

// Separate from vite.config.ts so tests do not load the Laravel plugin.
export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  test: {
    environment: 'jsdom',
    include: ['resources/js/**/*.test.ts'],
    setupFiles: ['resources/js/test/setup.ts'],
    restoreMocks: true,
  },
})
