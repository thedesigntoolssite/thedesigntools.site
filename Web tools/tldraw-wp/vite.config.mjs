import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  base: './',
  build: {
    target: 'es2020',
    cssCodeSplit: false,
    sourcemap: false,
    rollupOptions: {
      output: {
        entryFileNames: 'tdt-whiteboard-main.[hash].js',
        chunkFileNames: 'tdt-whiteboard-[name].[hash].js',
        assetFileNames: 'tdt-whiteboard-main.[hash][extname]',
      },
    },
  },
})