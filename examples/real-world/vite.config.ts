import { defineConfig } from 'vite';

export default defineConfig({
  base: '/site/templates/build/',
  build: {
    outDir: 'site/templates/build',
    manifest: true,
    rollupOptions: {
      input: {
        app: 'site/templates/assets/js/app.ts',
        styles: 'site/templates/assets/css/app.css',
        charterMap: 'site/templates/assets/js/charter-map.ts',
      },
    },
  },
  server: {
    host: '127.0.0.1',
    port: 5173,
    strictPort: true,
    cors: true,
  },
});
