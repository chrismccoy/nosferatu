/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './template-parts/**/*.php',
    './template-pages/**/*.php',
    './inc/**/*.php',
    './assets/js/*.js',
  ],
  // WordPress adds .sticky to sticky posts; the utility would make them position: sticky.
  blocklist: ['sticky'],
  // Classes printed by WordPress core, so they never appear in theme files.
  safelist: [
    'comment',
    'children',
    'bypostauthor',
    'fn',
    'says',
    'reply',
    'avatar',
    'required',
    'submit',
    'nav-links',
    'edit-link',
    'logged-in-as',
    'comment-notes',
    'screen-reader-text',
    { pattern: /^comment-/ },
    { pattern: /^wp-caption/ },
    { pattern: /^align(left|right|center|none)$/ },
    { pattern: /^token$/ },
  ],
  theme: {
    // Matches the design's 40, 48, 62 and 75rem breakpoints.
    screens: {
      sm: '640px',
      md: '768px',
      lg: '992px',
      xl: '1200px',
    },
    extend: {
      colors: {
        drac: {
          bg: '#282a36',
          panel: '#343746',
          deep: '#21222c',
          line: '#44475a',
          comment: '#6272a4',
          fg: '#f8f8f2',
          dim: '#a4aed4',
          dimmer: '#dde1f2',
          lilac: '#d9c2fc',
          rose: '#ff8a8a',
          cyan: '#8be9fd',
          green: '#50fa7b',
          orange: '#ffb86c',
          pink: '#ff79c6',
          purple: '#bd93f9',
          red: '#ff5555',
          yellow: '#f1fa8c',
        },
      },
      fontFamily: {
        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
        gothic: ['Texturina', 'Georgia', 'serif'],
      },
      fontSize: {
        status: '.8125rem',
        base: ['.875rem', '1.65'],
        doc: ['.9375rem', '1.75'],
        quote: '1.0625rem',
        h3: '1.1875rem',
        reply: '1.375rem',
        h2: '1.5rem',
        hero: 'clamp(1.75rem, 3.2vw, 2.375rem)',
      },
      maxWidth: {
        frame: '80rem',
        content: '76ch',
      },
      gridTemplateColumns: {
        layout: 'minmax(0, 1fr) 20rem',
      },
      borderRadius: {
        hero: '22px',
        pane: '18px',
        widget: '14px',
        field: '12px',
        button: '10px',
      },
      zIndex: {
        status: '5',
        header: '6',
      },
      containers: {
        'list-sm': '34rem',
        'list-md': '58rem',
        'list-lg': '66rem',
      },
      keyframes: {
        drip: {
          '0%': { opacity: '0', transform: 'scale(.2)' },
          '22%': { opacity: '1', transform: 'scale(1)' },
          '40%': { opacity: '1', transform: 'translateY(0)' },
          '100%': { opacity: '0', transform: 'translateY(4.5rem)' },
        },
        'drip-small': {
          '0%': { opacity: '0', transform: 'scale(.2)' },
          '25%': { opacity: '1', transform: 'scale(1)' },
          '45%': { opacity: '1', transform: 'translateY(0)' },
          '100%': { opacity: '0', transform: 'translateY(2.75rem)' },
        },
        blink: {
          '50%': { opacity: '0' },
        },
      },
    },
  },
  plugins: [require('@tailwindcss/container-queries')],
};
