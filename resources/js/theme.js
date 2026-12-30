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

// The patterns behind the boxes, in the Colours window. Some are drawn with
// gradients (patterns.css); the rest (drawn: true) are little pictures,
// DRAWN below, made in the theme's colours each time it changes. (Their
// names are kept by ThemeController too.) The first is the one there is
// until another is picked.
export const PATTERNS = [
  { name: 'leaves', label: 'Leaves', drawn: true },
  { name: 'flowers', label: 'Flowers', drawn: true },
  { name: 'hearts', label: 'Hearts', drawn: true },
  { name: 'stars', label: 'Stars', drawn: true },
  { name: 'pawprints', label: 'Paw prints', drawn: true },
  { name: 'snowflakes', label: 'Snowflakes', drawn: true },
  { name: 'raindrops', label: 'Raindrops', drawn: true },
  { name: 'clouds', label: 'Clouds', drawn: true },
  { name: 'bubbles', label: 'Bubbles', drawn: true },
  { name: 'rings', label: 'Rings', drawn: true },
  { name: 'honeycomb', label: 'Honeycomb', drawn: true },
  { name: 'waves', label: 'Waves', drawn: true },
  { name: 'triangles', label: 'Triangles', drawn: true },
  { name: 'diamonds', label: 'Diamonds', drawn: true },
  { name: 'plus', label: 'Plus signs', drawn: true },
  { name: 'bricks', label: 'Bricks', drawn: true },
  { name: 'polka', label: 'Polka dots' },
  { name: 'confetti', label: 'Confetti' },
  { name: 'grid', label: 'Grid' },
  { name: 'stripes', label: 'Stripes' },
  { name: 'backstripes', label: 'Stripes, other way' },
  { name: 'pinstripes', label: 'Pinstripes' },
  { name: 'checks', label: 'Checks' },
  { name: 'plaid', label: 'Plaid' },
  { name: 'crosshatch', label: 'Crosshatch' },
  { name: 'zigzag', label: 'Zigzag' },
  { name: 'scales', label: 'Scales' },
  { name: 'plain', label: 'Plain' },
]
export const DEFAULT_PATTERN = PATTERNS[0].name

// The little pictures: each one's tile (in its own units, square) and how
// big a tile is on the page (vw). light/mid/strong: the theme's colours
// they're drawn in; paper: the background they're on (for a leaf's vein).
const DRAWN = {
  leaves: { tile: 80, size: 6, draw: ({ light, mid, paper }) => {
    const leaf = (x, y, angle, fill) =>
      `<g transform="translate(${x} ${y}) rotate(${angle})">` +
      `<path d="M0-8C5-4 5 3 0 8C-5 3-5-4 0-8Z" fill="${fill}"/>` +
      `<path d="M0-5.5V5.5" stroke="${paper}" stroke-width="0.9" stroke-linecap="round"/>` +
      `<path d="M0 7.5V11" stroke="${fill}" stroke-width="1.1" stroke-linecap="round"/></g>`
    // (Each kept clear of the tile's edges, so none is cut off where tiles meet.)
    return leaf(14, 15, 35, mid) + leaf(46, 16, -50, light) + leaf(66, 36, 60, mid) +
      leaf(30, 38, 110, light) + leaf(13, 60, -20, light) + leaf(48, 58, 20, mid) + leaf(67, 66, -70, light) +
      leaf(48, 37, -30, light) + leaf(30, 66, 80, mid) + leaf(12, 38, -60, mid)
  } },
  flowers: { tile: 64, size: 3.8, draw: ({ light, mid, strong }) => {
    const flower = (x, y, r, petals, centre) => {
      let out = `<g transform="translate(${x} ${y})">`
      for (let k = 0; k < 5; k++) {
        const a = (k * 72 - 90) * Math.PI / 180
        out += `<circle cx="${(Math.cos(a) * r).toFixed(2)}" cy="${(Math.sin(a) * r).toFixed(2)}" r="${r * 0.8}" fill="${petals}"/>`
      }
      return out + `<circle r="${r * 0.6}" fill="${centre}"/></g>`
    }
    return flower(16, 18, 4, mid, strong) + flower(48, 46, 3, light, mid) + flower(50, 12, 2, light, mid) + flower(14, 52, 2.4, light, mid)
  } },
  hearts: { tile: 48, size: 2.8, draw: ({ light, mid }) => {
    const heart = (x, y, s, fill, angle = 0) =>
      `<path transform="translate(${x} ${y}) rotate(${angle}) scale(${s})" d="M0 4C-7-1-4-8 0-4.5C4-8 7-1 0 4Z" fill="${fill}"/>`
    return heart(12, 13, 1, mid, -12) + heart(36, 37, 0.8, light, 15) + heart(38, 10, 0.5, light) + heart(11, 38, 0.55, mid)
  } },
  stars: { tile: 56, size: 3.2, draw: ({ light, mid }) => {
    const star = (x, y, r, fill, angle = 0) => {
      const points = []
      for (let k = 0; k < 10; k++) {
        const a = (k * 36 - 90 + angle) * Math.PI / 180, d = k % 2 ? r * 0.45 : r
        points.push(`${(x + Math.cos(a) * d).toFixed(2)},${(y + Math.sin(a) * d).toFixed(2)}`)
      }
      return `<polygon points="${points.join(' ')}" fill="${fill}"/>`
    }
    return star(14, 14, 6, mid, 8) + star(42, 40, 5, light, -10) + star(44, 12, 3, light) + star(14, 44, 2.6, mid)
  } },
  pawprints: { tile: 64, size: 3.8, draw: ({ light, mid }) => {
    const paw = (x, y, angle, fill) =>
      `<g transform="translate(${x} ${y}) rotate(${angle})" fill="${fill}">` +
      `<ellipse cx="0" cy="2.5" rx="4.2" ry="3.6"/>` +
      `<ellipse cx="-5" cy="-3" rx="1.6" ry="2.1"/><ellipse cx="-1.8" cy="-6" rx="1.6" ry="2.1"/>` +
      `<ellipse cx="1.8" cy="-6" rx="1.6" ry="2.1"/><ellipse cx="5" cy="-3" rx="1.6" ry="2.1"/></g>`
    return paw(16, 20, -20, mid) + paw(44, 48, 25, light)
  } },
  snowflakes: { tile: 64, size: 3.8, draw: ({ light, mid }) => {
    const flake = (x, y, r, colour) => {
      let out = `<g transform="translate(${x} ${y})" stroke="${colour}" stroke-width="1.1" stroke-linecap="round" fill="none">`
      for (let k = 0; k < 6; k++) {
        out += `<g transform="rotate(${k * 60})"><path d="M0 0V${-r}"/><path d="M0 ${-r * 0.55}l${r * 0.25} ${-r * 0.25}M0 ${-r * 0.55}l${-r * 0.25} ${-r * 0.25}"/></g>`
      }
      return out + '</g>'
    }
    return flake(16, 16, 8, mid) + flake(46, 44, 6, light) + flake(50, 12, 3.5, light) + flake(14, 50, 3.5, mid)
  } },
  raindrops: { tile: 48, size: 2.6, draw: ({ light, mid }) => {
    const drop = (x, y, s, fill) => `<path transform="translate(${x} ${y}) scale(${s})" d="M0-6C2.5-2 4 0 4 2.2A4 4 0 0 1-4 2.2C-4 0-2.5-2 0-6Z" fill="${fill}"/>`
    return drop(10, 12, 1, mid) + drop(34, 20, 0.8, light) + drop(22, 38, 0.9, light) + drop(42, 42, 0.6, mid)
  } },
  clouds: { tile: 80, size: 4.6, draw: ({ light, mid }) => {
    const cloud = (x, y, s, fill) =>
      `<g transform="translate(${x} ${y}) scale(${s})" fill="${fill}">` +
      `<circle cx="-6" cy="1" r="5"/><circle cx="0" cy="-3" r="7"/><circle cx="7" cy="0" r="5.5"/>` +
      `<rect x="-11" y="0" width="23" height="6" rx="3"/></g>`
    return cloud(22, 22, 1, light) + cloud(58, 58, 0.8, mid) + cloud(64, 18, 0.5, light)
  } },
  bubbles: { tile: 64, size: 3.8, draw: ({ light, mid }) => {
    const ring = (x, y, r, colour) => `<circle cx="${x}" cy="${y}" r="${r}" fill="none" stroke="${colour}" stroke-width="1.2"/>`
    return ring(14, 16, 8, mid) + ring(42, 42, 11, light) + ring(50, 12, 4, mid) + ring(20, 48, 3, light) + ring(32, 26, 2, mid)
  } },
  rings: { tile: 32, size: 1.8, draw: ({ light }) =>
    `<circle cx="16" cy="16" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="0" cy="0" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="32" cy="0" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="0" cy="32" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="32" cy="32" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` },
  // (Each tile: a hexagon and the edge down to the one below; side by
  // side, and one above another, they make the whole honeycomb.)
  honeycomb: { tile: 48, size: 2, wide: 28, draw: ({ light }) =>
    `<path d="M14 0L28 8V24L14 32L0 24V8ZM14 32V48" fill="none" stroke="${light}" stroke-width="1.4"/>` },
  waves: { tile: 40, size: 2.4, high: 20, draw: ({ light }) =>
    `<path d="M0 10Q10 2 20 10T40 10" fill="none" stroke="${light}" stroke-width="1.6"/>` },
  triangles: { tile: 56, size: 3.2, draw: ({ light, mid }) => {
    const tri = (x, y, s, fill, angle) => `<path transform="translate(${x} ${y}) rotate(${angle}) scale(${s})" d="M0-5L4.5 3H-4.5Z" fill="${fill}"/>`
    return tri(14, 14, 1.2, mid, 10) + tri(42, 40, 1, light, -25) + tri(44, 12, 0.6, light, 40) + tri(12, 44, 0.7, mid, -5)
  } },
  diamonds: { tile: 32, size: 1.8, draw: ({ light, mid }) =>
    `<path d="M16 6L22 16L16 26L10 16Z" fill="${light}"/>` +
    `<path d="M0 0L32 32M32 0L0 32" stroke="${mid}" stroke-width="0.6" stroke-dasharray="2 2.5" fill="none"/>` },
  plus: { tile: 36, size: 2, draw: ({ light, mid }) =>
    `<path d="M9 5V13M5 9H13" stroke="${mid}" stroke-width="2" stroke-linecap="round"/>` +
    `<path d="M27 23V31M23 27H31" stroke="${light}" stroke-width="2" stroke-linecap="round"/>` },
  bricks: { tile: 40, size: 2.6, high: 20, draw: ({ light }) =>
    `<path d="M0 0.5H40M0 10.5H40M0.5 0.5V10.5M20.5 10.5V20" stroke="${light}" stroke-width="1" fill="none"/>` },
}

// A little picture's tile as a background image, in a theme's colours.
function drawnImage(name, theme) {
  const { tile, wide = tile, high = tile, draw } = DRAWN[name]
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${high}" viewBox="0 0 ${wide} ${high}">` +
    draw({ light: theme['100'], mid: theme['200'], strong: theme['400'], paper: theme.fafdf6 }) + '</svg>'
  return `url("data:image/svg+xml,${encodeURIComponent(svg)}")`
}

// How big a little picture's tile is (vw, across and down), for the page
// and the Colours window's tiles.
export function drawnSize(name) {
  const { tile, wide = tile, high = tile, size } = DRAWN[name]
  return `${size}vw ${(size * high / wide).toFixed(3)}vw`
}

// Puts a pattern behind the boxes (null: the first one). A little picture:
// patterns.css's html.drawnPattern rule shows --pattern-shown, at
// --pattern-size (each picture is --pattern-<name>, set by applyTheme).
export function applyPattern(name) {
  const known = PATTERNS.find(p => p.name === name) ?? PATTERNS[0]
  const root = document.documentElement
  root.dataset.pattern = known.name
  root.classList.toggle('drawnPattern', Boolean(known.drawn))
  if (known.drawn) {
    root.style.setProperty('--pattern-shown', `var(--pattern-${known.name})`)
    root.style.setProperty('--pattern-size', drawnSize(known.name))
  }
}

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
  for (const name of Object.keys(DRAWN)) root.setProperty(`--pattern-${name}`, drawnImage(name, theme))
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

// The person's theme, and pattern, on every page (the green one and leaves
// when signed out).
export function followTheme(router, initialPage) {
  applyTheme(initialPage.props.user?.theme_color ?? null)
  applyPattern(initialPage.props.user?.background_pattern ?? null)
  router.on('navigate', event => {
    if (themePreview.on) return
    applyTheme(event.detail.page.props.user?.theme_color ?? null)
    applyPattern(event.detail.page.props.user?.background_pattern ?? null)
  })
}
