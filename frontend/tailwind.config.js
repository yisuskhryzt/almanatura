/** @type {import('tailwindcss').Config} */
export default {
  content: ['./src/**/*.{astro,html,js,jsx,md,mdx,svelte,ts,tsx,vue}'],
  theme: {
    extend: {
      // Tipografía optimizada para tercera edad (18px base en lugar de 16px)
      fontSize: {
        xs: '14px',
        sm: '16px',
        base: '18px', // Base más grande que estándar
        lg: '20px',
        xl: '24px',
        '2xl': '28px',
        '3xl': '32px',
      },
      spacing: {
        // Targets de toque de 48x48px (WCAG AAA para accesibilidad)
        'touch': '48px',
      },
      colors: {
        // Paleta AlmaNatura: Natural, Rural, Profesional
        // Verde para naturaleza y crecimiento / Dorado para calidez / Tierra para raíces
        primary: {
          50: '#f0fdf4',   // Verde muy claro
          100: '#dcfce7',
          200: '#bbf7d0',
          300: '#86efac',
          400: '#4ade80',
          500: '#22c55e',  // Verde principal (naturaleza, crecimiento)
          600: '#16a34a',  // Verde oscuro
          700: '#15803d',
          800: '#166534',
          900: '#134e4a',  // Verde profundo para textos
        },
        accent: {
          50: '#fef3c7',   // Dorado suave (tierra, calidez)
          100: '#fde68a',
          200: '#fcd34d',
          300: '#fbbf24',
          400: '#f59e0b',  // Naranja-dorado
          500: '#d97706',
          600: '#b45309',
          700: '#92400e',
          800: '#78350f',
          900: '#451a03',
        },
        earth: {
          50: '#faf5f0',
          100: '#ede9e4',
          200: '#e1ddd5',
          300: '#c9c1b0',
          400: '#9a8f77',
          500: '#8b7766',  // Marrón tierra
          600: '#6b5f4a',
          700: '#574d3d',
          800: '#3f3829',
          900: '#2a251f',
        },
        neutral: {
          50: '#faf5f0',
          100: '#f3ede8',
          200: '#e5ddd4',
          300: '#d0c4b8',
          400: '#999985',
          500: '#6b6354',
          600: '#525049',
          700: '#3e3a33',
          800: '#2a2620',
          900: '#1a171b',
        },
        success: '#10b981',   // Verde secundario
        error: '#ef4444',
        warning: '#f59e0b',   // Dorado/naranja
      },
      minHeight: {
        'touch': '48px',
      },
      minWidth: {
        'touch': '48px',
      },
      // Accesibilidad: focus visible
      outline: {
        focus: '2px solid #16a34a',
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
      },
      boxShadow: {
        sm: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
        base: '0 1px 3px 0 rgb(0 0 0 / 0.1)',
        md: '0 4px 6px -1px rgb(0 0 0 / 0.1)',
        lg: '0 10px 15px -3px rgb(0 0 0 / 0.1)',
        xl: '0 20px 25px -5px rgb(0 0 0 / 0.1)',
      },
    },
  },
  plugins: [],
  safelist: [
    // Permitir clases dinámicas de colores
    {
      pattern: /^(bg|text|border|outline|ring)-(primary|accent|earth|success|error|warning|neutral)/,
    },
    {
      pattern: /^(from|to|via)-(primary|accent|earth|success|error|warning|neutral)/,
    },
  ],
};

