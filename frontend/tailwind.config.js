/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        'kiosk': {
          'dark': '#080a0f',        // Deep obsidian background
          'dark-accent': '#11141b', // Slightly lighter for cards
          'emerald': '#10b981',     // Neon emerald for success/cash-in
          'rose': '#f43f5e',        // Rose for cash-out/danger
          'slate': '#94a3b8',       // Muted text
        }
      },
      // Nagdagdag tayo ng custom animations para sa QR scanner effect
      animation: {
        'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
      },
      backdropBlur: {
        xs: '2px',
      }
    },
  },
  plugins: [],
}