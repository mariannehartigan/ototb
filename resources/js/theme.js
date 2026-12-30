// The colour theme (Colours, in the avatar menu). The app's colours
// are the CSS variables --theme-50 ... --theme-900 and a few tints in
// between (layout.css): Material Light Green, made around --theme-500,
// #8BC34A. A theme made from another colour keeps each one's lightness, so
// text and backgrounds stay as easy to read, and takes the new colour's hue
// (each one turned by as much as the new colour is from #8BC34A) and its
// strength (a grey gives grey, a bright colour a bright theme).

// The green theme: each variable's colour (as in layout.css).
export const GREEN = {
  '50': '#F1F8E9', '100': '#DCEDC8', '200': '#C5E1A5', '400': '#9CCC65', '500': '#8BC34A',
  '600': '#7CB342', '700': '#689F38', '800': '#558B2F', '900': '#33691E',
  'fafdf6': '#FAFDF6', 'f9fcf5': '#F9FCF5', 'f7faf4': '#F7FAF4', 'f5f8f1': '#F5F8F1',
  'eef5e6': '#EEF5E6', 'e8f3dc': '#E8F3DC', 'e8f0e0': '#E8F0E0', 'e6f2d8': '#E6F2D8',
  'e1efd2': '#E1EFD2', 'dce8d2': '#DCE8D2', '9cb98a': '#9CB98A', '8baa6e': '#8BAA6E',
  '4a7a28': '#4A7A28', '2a5a1e': '#2A5A1E',
}
export const BASE = GREEN['500']

// Colours to pick from in the Colours window (any other colour can be
// picked too).
export const SUGGESTIONS = [
  { name: 'Green', color: '#8BC34A' },
  { name: 'Forest', color: '#43A047' },
  { name: 'Teal', color: '#26A69A' },
  { name: 'Turquoise', color: '#26C6DA' },
  { name: 'Sky', color: '#42A5F5' },
  { name: 'Blue', color: '#1E63D6' },
  { name: 'Indigo', color: '#5C6BC0' },
  { name: 'Purple', color: '#AB47BC' },
  { name: 'Pink', color: '#EC407A' },
  { name: 'Red', color: '#E53935' },
  { name: 'Orange', color: '#FB8C00' },
  { name: 'Gold', color: '#FFB300' },
  { name: 'Brown', color: '#8D6E63' },
  { name: 'Slate', color: '#607D8B' },
  { name: 'Grey', color: '#9E9E9E' },
]

// ---- sRGB <-> OKLCH ----
const toLinear = c => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
const fromLinear = c => (c <= 0.0031308 ? 12.92 * c : 1.055 * c ** (1 / 2.4) - 0.055)

function hexToOklch(hex) {
  const [r, g, b] = [1, 3, 5].map(i => toLinear(parseInt(hex.slice(i, i + 2), 16) / 255))
  const l = Math.cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b)
  const m = Math.cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b)
  const s = Math.cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b)
  const L = 0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s
  const A = 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s
  const B = 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s
  return { L, C: Math.hypot(A, B), h: Math.atan2(B, A) }
}

// Linear sRGB of an OKLCH colour (may be out of range).
function oklchToLinear({ L, C, h }) {
  const A = C * Math.cos(h), B = C * Math.sin(h)
  const l = (L + 0.3963377774 * A + 0.2158037573 * B) ** 3
  const m = (L - 0.1055613458 * A - 0.0638541728 * B) ** 3
  const s = (L - 0.0894841775 * A - 1.291485548 * B) ** 3
  return [
    4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
    -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
    -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
  ]
}

// The nearest colour a screen can show: less strong, same lightness and hue.
function oklchToHex(color) {
  let C = color.C
  let rgb = oklchToLinear({ ...color, C })
  for (let i = 0; i < 30 && rgb.some(c => c < -0.0001 || c > 1.0001); i++) {
    C *= 0.92
    rgb = oklchToLinear({ ...color, C })
  }
  return '#' + rgb.map(c => Math.round(Math.min(1, Math.max(0, fromLinear(Math.min(1, Math.max(0, c))))) * 255)
    .toString(16).padStart(2, '0')).join('').toUpperCase()
}

// ---- The theme ----

// Every variable's colour in the theme made from one colour.
export function makeTheme(color) {
  if (!/^#[0-9A-Fa-f]{6}$/.test(color ?? '') || color.toUpperCase() === BASE) return { ...GREEN }
  const base = hexToOklch(BASE)
  const picked = hexToOklch(color)
  const turn = picked.h - base.h
  // How strong: as strong as the picked colour, relative to the green (up to
  // a little stronger, so it never glares).
  const strength = Math.min(1.25, picked.C / base.C)
  const theme = {}
  for (const [name, hex] of Object.entries(GREEN)) {
    const c = hexToOklch(hex)
    theme[name] = oklchToHex({ L: c.L, C: c.C * strength, h: c.h + turn })
  }
  return theme
}

const rgbOf = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16)).join(', ')

// Puts a theme on the page (null: the green one).
export function applyTheme(color) {
  const theme = makeTheme(color)
  const root = document.documentElement.style
  for (const [name, hex] of Object.entries(theme)) root.setProperty('--theme-' + name, hex)
  root.setProperty('--theme-400-rgb', rgbOf(theme['400']))
  root.setProperty('--theme-900-rgb', rgbOf(theme['900']))
  setFavicon(theme['100'])
}

// The browser tab's icon: "OT" in black on the theme's lightest colour, like
// public/favicon.png (that one itself for the green theme).
const FAVICON = '/favicon.png?v=2'
let faviconShown = null
function setFavicon(background) {
  if (typeof document === 'undefined' || background === faviconShown) return
  faviconShown = background
  let link = document.querySelector('link[rel="icon"]')
  if (!link) {
    link = document.createElement('link')
    link.rel = 'icon'
    document.head.appendChild(link)
  }
  if (background.toUpperCase() === GREEN['100'].toUpperCase()) {
    link.type = 'image/png'
    link.href = FAVICON
    return
  }
  const size = 64
  const canvas = document.createElement('canvas')
  canvas.width = canvas.height = size
  const g = canvas.getContext('2d')
  g.fillStyle = background
  g.fillRect(0, 0, size, size)
  // The letters as big as in favicon.png: about 83% of the width, their
  // bottom at about 71% of the height.
  let fontSize = size * 0.66
  g.font = `${fontSize}px "Segoe UI", Arial, sans-serif`
  const wide = g.measureText('OT').width
  if (wide > size * 0.83) {
    fontSize *= size * 0.83 / wide
    g.font = `${fontSize}px "Segoe UI", Arial, sans-serif`
  }
  g.fillStyle = '#000000'
  g.textAlign = 'center'
  g.textBaseline = 'alphabetic'
  g.fillText('OT', size / 2, size * 0.71)
  link.type = 'image/png'
  link.href = canvas.toDataURL('image/png')
}

// While the Colours window shows a colour not yet kept (pages loaded
// meanwhile keep showing it).
export const themePreview = { on: false }

// The person's theme on every page (the green one when signed out).
export function followTheme(router, initialPage) {
  applyTheme(initialPage.props.user?.theme_color ?? null)
  router.on('navigate', event => {
    if (!themePreview.on) applyTheme(event.detail.page.props.user?.theme_color ?? null)
  })
}
