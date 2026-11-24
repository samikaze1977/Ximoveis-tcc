import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'

// API Laravel local (iniciar.bat sobe em 127.0.0.1:8000). Para apontar o
// proxy para outro servidor, defina VITE_PROXY_TARGET no .env do front.
const LOCAL_API = 'http://127.0.0.1:8000'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.VITE_PROXY_TARGET || LOCAL_API

  return {
    plugins: [react()],
    server: {
      // Servir a API sob a mesma origem do frontend elimina o CORS em
      // desenvolvimento: o navegador enxerga tudo como localhost:5173.
      proxy: {
        '/api': {
          target,
          changeOrigin: true,
        },
        // As imagens de anúncio são gravadas no disco público do Laravel e
        // guardadas como caminho relativo (/storage/...), então precisam sair
        // pela mesma origem que a página.
        '/storage': {
          target,
          changeOrigin: true,
        },
      },
    },
  }
})
