import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Proxy the API in development so the session cookie is first-party.
const backend = 'http://localhost:8000';

export default defineConfig({
  plugins: [react()],
  server: { proxy: { '/api': backend, '/storage': backend } },
});
