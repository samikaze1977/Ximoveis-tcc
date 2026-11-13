import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

const LARAVEL_DEV_SERVER = 'https://api.homelinkbr.com.br'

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
      // As imagens de anúncio são gravadas no disco público do Laravel e
      // guardadas como caminho relativo (/storage/...), então precisam sair
      // pela mesma origem que a página.
      '/storage': {
        target: LARAVEL_DEV_SERVER,
        changeOrigin: true,
      },
    },
  },
})
