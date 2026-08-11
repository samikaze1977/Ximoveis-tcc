import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// `php artisan serve` rodando a partir de backend/Ximoveis-tcc-main.
const LARAVEL_DEV_SERVER = 'http://127.0.0.1:8000'

export default defineConfig({
  plugins: [react()],
  server: {
    // Servir a API sob a mesma origem do frontend elimina o CORS em
    // desenvolvimento: o navegador enxerga tudo como localhost:5173.
    proxy: {
      '/api': {
        target: LARAVEL_DEV_SERVER,
        changeOrigin: true,
      },
    },
  },
})
