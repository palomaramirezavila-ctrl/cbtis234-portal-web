import { defineConfig } from 'vite'

// En desarrollo (npm run dev) las llamadas a /api se redirigen al PHP de XAMPP.
// Así el navegador ve un solo origen y las cookies de sesión funcionan sin CORS.
// Si tu carpeta en htdocs se llama distinto, cambia la variable o este valor.
const PHP_HOST = process.env.PHP_HOST || 'http://localhost'
const PHP_PATH = process.env.PHP_PATH || '/cbtis234-web'

export default defineConfig({
  server: {
    proxy: {
      '/api': {
        target: PHP_HOST,
        changeOrigin: true,
        rewrite: (path) => PHP_PATH + path,
      },
    },
  },
})
