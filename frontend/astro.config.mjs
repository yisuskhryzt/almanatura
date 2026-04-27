import { defineConfig } from 'astro/config';

export default defineConfig({
  // Modo de salida estático (compatible con cPanel)
  output: 'static',
  
  // Ubicación de salida
  outDir: '../backend/public',
  
  // Configuración del servidor
  server: {
    port: 3000,
    host: true,
  },
  
  // Internacionalización
  i18n: {
    defaultLocale: 'es',
    locales: ['es'],
  },

  // Configuración Vite para CSS
  vite: {
    ssr: {
      external: [],
    },
    css: {
      postcss: './postcss.config.js',
    },
  },
});

