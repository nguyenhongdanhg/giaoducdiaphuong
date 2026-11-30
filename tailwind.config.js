/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Be Vietnam Pro"', 'system-ui', 'sans-serif'],
      },
      colors: {
        brand: {
          50: '#eef4ff',
          100: '#d9e6ff',
          200: '#bcd3ff',
          300: '#8eb5ff',
          400: '#598dff',
          500: '#3266ff',
          600: '#1a47f5',
          700: '#1535e1',
          800: '#172db6',
          900: '#1a2c8f',
          950: '#141b57',
        },
        accent: {
          50: '#fff4ed',
          100: '#ffe6d4',
          200: '#ffc7a8',
          300: '#ffa070',
          400: '#ff6f3c',
          500: '#fe4a16',
          600: '#ef3208',
          700: '#c62309',
          800: '#9d1d10',
          900: '#7e1b11',
        },
      },
      animation: {
        'fade-in': 'fadeIn 0.4s ease-out',
        'slide-up': 'slideUp 0.5s ease-out',
        'drift': 'drift 18s ease-in-out infinite alternate',
      },
      keyframes: {
        fadeIn: {
          '0%': { opacity: '0' },
          '100%': { opacity: '1' },
        },
        slideUp: {
          '0%': { opacity: '0', transform: 'translateY(20px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        drift: {
          '0%': { transform: 'translate(0,0)' },
          '100%': { transform: 'translate(40px,30px)' },
        },
      },
    },
  },
  plugins: [],
}
