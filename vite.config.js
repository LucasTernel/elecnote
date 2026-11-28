import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// En dev, /api/*.php est servi par `php -S` (voir le script "dev" de package.json)
export default defineConfig({
  plugins: [react()],
  server: { proxy: { '/api': 'http://localhost:8000' } },
})
