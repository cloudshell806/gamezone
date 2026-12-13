/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './views/**/*.php',
    './admin/**/*.php',
    './api/**/*.php',
    './assets/js/**/*.js',
    './*.php',
  ],
  theme: {
    extend: {
      colors: {
        night: {
          950: '#07090f',
          900: '#0b0e16',
          800: '#10141f',
          700: '#121826',
          600: '#161d2e',
        },
        neon: {
          DEFAULT: '#39ff14',
          dim: '#00e676',
        },
        arcane: {
          DEFAULT: '#a855f7',
          deep: '#7c3aed',
        },
      },
      fontFamily: {
        head: ['"Chakra Petch"', 'Segoe UI', 'system-ui', 'sans-serif'],
        body: ['Inter', 'Segoe UI', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        neon: '0 0 24px rgba(57, 255, 20, 0.35)',
        arcane: '0 0 24px rgba(168, 85, 247, 0.4)',
      },
    },
  },
  plugins: [],
  corePlugins: {
    // main.css owns the base reset so Tailwind utilities layer cleanly on top
    preflight: false,
  },
  // Utilities always available to JS-generated markup and future templates
  safelist: [
    'flex', 'inline-flex', 'grid', 'block', 'hidden', 'inline',
    'items-center', 'justify-between', 'justify-center', 'justify-start',
    'flex-col', 'flex-wrap', 'flex-1',
    'gap-1', 'gap-2', 'gap-3', 'gap-4', 'gap-6',
    'mt-1', 'mt-2', 'mt-4', 'mt-6', 'mb-2', 'mb-4', 'mb-6',
    'p-2', 'p-3', 'p-4', 'p-6', 'px-4', 'py-2', 'px-6', 'py-3',
    'text-xs', 'text-sm', 'text-base', 'text-lg', 'text-xl', 'text-2xl',
    'font-medium', 'font-semibold', 'font-bold',
    'text-left', 'text-center', 'text-right',
    'rounded-lg', 'rounded-xl', 'rounded-full',
    'w-full', 'h-full', 'max-w-xl', 'max-w-3xl', 'mx-auto',
    'truncate', 'overflow-hidden', 'whitespace-nowrap',
    'relative', 'absolute', 'sticky', 'z-10', 'z-50',
    'border', 'border-t', 'bg-night-700', 'text-neon', 'text-arcane', 'text-white',
  ],
};
