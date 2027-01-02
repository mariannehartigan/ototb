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

// What everyone has until they pick something else in Colours (and what
// Restore default goes back to): Olive, with Solid behind the boxes.
export const DEFAULT_COLOR = '#827717'

// Colours to pick from in the Colours window (any other colour can be
// picked too).
export const SUGGESTIONS = [
  // (Four to a row in the Colours window: the neutrals first, then each
  // colour's row, starting with a very muted one of it.)
  { name: 'Black', color: '#212121' },
  { name: 'Charcoal', color: '#424242' },
  { name: 'Pewter', color: '#6E7378' },
  { name: 'Grey', color: '#9E9E9E' },

  { name: 'Stone', color: '#9A938A' },
  { name: 'Taupe', color: '#8B7E74' },
  { name: 'Brown', color: '#8D6E63' },
  { name: 'Sand', color: '#C2A878' },

  { name: 'Sage', color: '#8F9779' },
  { name: 'Olive', color: '#827717' },
  { name: 'Lime', color: '#C0CA33' },
  { name: 'Green', color: '#8BC34A' },

  { name: 'Eucalyptus', color: '#8FA39A' },
  { name: 'Mint', color: '#81C784' },
  { name: 'Forest', color: '#43A047' },
  { name: 'Teal', color: '#26A69A' },

  { name: 'Slate', color: '#607D8B' },
  { name: 'Turquoise', color: '#26C6DA' },
  { name: 'Sky', color: '#42A5F5' },
  { name: 'Blue', color: '#1E63D6' },

  { name: 'Heather', color: '#958FA6' },
  { name: 'Indigo', color: '#5C6BC0' },
  { name: 'Lavender', color: '#9575CD' },
  { name: 'Purple', color: '#AB47BC' },

  { name: 'Mauve', color: '#A38E9A' },
  { name: 'Pink', color: '#EC407A' },
  { name: 'Plum', color: '#7B1F5E' },
  { name: 'Burgundy', color: '#8E2442' },

  { name: 'Clay', color: '#A8918A' },
  { name: 'Coral', color: '#FF7043' },
  { name: 'Red', color: '#E53935' },
  { name: 'Orange', color: '#FB8C00' },

  { name: 'Wheat', color: '#AFA58A' },
  { name: 'Gold', color: '#FFB300' },
  { name: 'Mustard', color: '#C9A227' },
  { name: 'Amber', color: '#FFA000' },
]

// The patterns behind the boxes, in the Colours window. Some are drawn with
// gradients (patterns.css); the rest (drawn: true) are little pictures,
// DRAWN below, made in the theme's colours each time it changes. (Their
// names are kept by ThemeController too.) First, the two with no pattern:
// Solid (the theme's pale colour) and Plain (white). (DEFAULT_PATTERN: the
// one there is until another is picked.)
export const PATTERNS = [
  { name: 'solid', label: 'Solid' },
  { name: 'plain', label: 'Plain' },
  { name: 'leaves', label: 'Leaves', drawn: true },
  { name: 'flowers', label: 'Flowers', drawn: true },
  { name: 'hearts', label: 'Hearts', drawn: true },
  { name: 'stars', label: 'Stars', drawn: true },
  { name: 'pawprints', label: 'Dog paws', drawn: true },
  { name: 'catpaws', label: 'Cat paws', drawn: true },
  { name: 'butterflies', label: 'Butterflies', drawn: true },
  { name: 'birds', label: 'Birds', drawn: true },
  { name: 'dollars', label: 'Dollar signs', drawn: true },
  { name: 'coins', label: 'Coins', drawn: true },
  { name: 'suns', label: 'Suns', drawn: true },
  { name: 'moons', label: 'Moons', drawn: true },
  { name: 'sparkles', label: 'Sparkles', drawn: true },
  { name: 'notes', label: 'Music notes', drawn: true },
  { name: 'clovers', label: 'Clovers', drawn: true },
  { name: 'trees', label: 'Trees', drawn: true },
  { name: 'apples', label: 'Apples', drawn: true },
  { name: 'cherries', label: 'Cherries', drawn: true },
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
  { name: 'argyle', label: 'Argyle', drawn: true },
  { name: 'quatrefoil', label: 'Quatrefoil', drawn: true },
  { name: 'herringbone', label: 'Herringbone', drawn: true },
  { name: 'chevrons', label: 'Chevrons', drawn: true },
  { name: 'tiles', label: 'Tiles', drawn: true },
  { name: 'polka', label: 'Polka dots' },
  { name: 'pindots', label: 'Pin dots' },
  { name: 'confetti', label: 'Confetti', drawn: true },
  { name: 'grid', label: 'Grid' },
  { name: 'stripes', label: 'Stripes' },
  { name: 'backstripes', label: 'Stripes, other way' },
  { name: 'pinstripes', label: 'Pinstripes' },
  { name: 'checks', label: 'Checks' },
  { name: 'plaid', label: 'Plaid' },
  { name: 'crosshatch', label: 'Crosshatch' },
  { name: 'zigzag', label: 'Zigzag' },
  { name: 'scales', label: 'Scales' },
]
export const DEFAULT_PATTERN = 'solid'

// How big the pattern is drawn (Colours / Background): Small, the size it
// always was, then Medium and Large. (Saved as null, 'medium', 'large'.)
export const PATTERN_SIZES = [
  { name: 'small', label: 'Small', scale: 1 },
  { name: 'medium', label: 'Medium', scale: 1.6 },
  { name: 'large', label: 'Large', scale: 2.4 },
  { name: 'xlarge', label: 'Extra large', scale: 3.6 },
]
export const DEFAULT_PATTERN_SIZE = 'small'

// How strong the pattern's colours are (Colours / Background): Light (faded
// toward the page's colour), Medium (as they always were) and Strong
// (darker). (Saved as 'light', null, 'strong'.) Solid's colour too.
export const PATTERN_INTENSITIES = [
  { name: 'light', label: 'Light' },
  { name: 'medium', label: 'Medium' },
  { name: 'strong', label: 'Strong' },
]
export const DEFAULT_PATTERN_INTENSITY = 'medium'
let shownIntensity = DEFAULT_PATTERN_INTENSITY

// Two colours mixed: t of the way from a to b.
function mixHex(a, b, t) {
  const at = i => parseInt(a.slice(i, i + 2), 16)
  const bt = i => parseInt(b.slice(i, i + 2), 16)
  return '#' + [1, 3, 5].map(i => Math.round(at(i) + (bt(i) - at(i)) * t).toString(16).padStart(2, '0')).join('')
}

// A pattern's colour at an intensity: Light, most of the way to the
// page's colour; Strong, some of the way to the theme's dark.
export function patternColour(hex, theme, intensity = shownIntensity) {
  if (intensity === 'light') return mixHex(hex, theme.fafdf6, 0.55)
  if (intensity === 'strong') return mixHex(hex, theme['700'], 0.3)
  return hex
}

// The pattern colours on the page, as strong as picked: the patterns drawn
// in CSS through --pattern-100, --pattern-200 and --pattern-eef5e6
// (patterns.css), the little pictures drawn again.
function paintPatterns(theme) {
  const root = document.documentElement.style
  for (const name of ['50', '100', '200', 'eef5e6']) root.setProperty('--pattern-' + name, patternColour(theme[name], theme))
  for (const name of Object.keys(DRAWN)) root.setProperty(`--pattern-${name}`, drawnImage(name, theme))
}

// Puts an intensity on the page (null: medium).
export function applyPatternIntensity(intensity) {
  shownIntensity = PATTERN_INTENSITIES.some(i => i.name === intensity) ? intensity : DEFAULT_PATTERN_INTENSITY
  paintPatterns(shownTheme)
}
export const scaleOf = size => (PATTERN_SIZES.find(s => s.name === size) ?? PATTERN_SIZES[0]).scale
let shownScale = 1

// Puts a size on the page (null: small): the patterns drawn in CSS through
// --pattern-scale (patterns.css), the little pictures through their tile's
// size (applyPattern).
export function applyPatternSize(size) {
  shownScale = scaleOf(size)
  document.documentElement.style.setProperty('--pattern-scale', String(shownScale))
  const name = document.documentElement.dataset.pattern
  if (name) applyPattern(name)
}

// The little pictures. The scattered ones (leaves, flowers, hearts...) are
// one motif placed many times over a big tile, at random spots, sizes,
// turns and shades (scatter below: the same every time, and never touching),
// so they're close together with no rows to see; one cut off at the tile's
// edge carries on at the other side, so the tiles join without a seam. The
// others (rings, honeycomb...) are a repeating shape. Each one's tile is in
// its own units, square unless wide/high say otherwise, and size is how big
// a tile is on the page (vw). light/mid/strong: the theme's colours they're
// drawn in; paper: the background they're on (for a leaf's vein).

// A motif's reach at scale 1 (in tile units), for keeping them apart.
const MOTIFS = {
  leaf: { reach: 10, draw: (s, { fill, paper }) =>
    `<path d="M0-8C5-4 5 3 0 8C-5 3-5-4 0-8Z" fill="${fill}"/>` +
    `<path d="M0-5.5V5.5" stroke="${paper}" stroke-width="${(0.9 / s).toFixed(2)}" stroke-linecap="round"/>` +
    `<path d="M0 7.5V11" stroke="${fill}" stroke-width="1.1" stroke-linecap="round"/>` },
  flower: { reach: 7.2, draw: (s, { fill, accent }) => {
    let out = ''
    for (let k = 0; k < 5; k++) {
      const a = (k * 72 - 90) * Math.PI / 180
      out += `<circle cx="${(Math.cos(a) * 4).toFixed(2)}" cy="${(Math.sin(a) * 4).toFixed(2)}" r="3.2" fill="${fill}"/>`
    }
    return out + `<circle r="2.4" fill="${accent}"/>`
  } },
  heart: { reach: 7, draw: (s, { fill }) => `<path d="M0 4C-7-1-4-8 0-4.5C4-8 7-1 0 4Z" fill="${fill}"/>` },
  star: { reach: 6, draw: (s, { fill }) => {
    const points = []
    for (let k = 0; k < 10; k++) {
      const a = (k * 36 - 90) * Math.PI / 180, d = k % 2 ? 2.7 : 6
      points.push(`${(Math.cos(a) * d).toFixed(2)},${(Math.sin(a) * d).toFixed(2)}`)
    }
    return `<polygon points="${points.join(' ')}" fill="${fill}"/>`
  } },
  // A dog's paw: a wide pad, lobed at the bottom, and four oval toes spread
  // out (the outer two lower), each with a little claw.
  dogpaw: { reach: 9, draw: (s, { fill }) => {
    const toe = (x, y, angle) =>
      `<g transform="translate(${x} ${y}) rotate(${angle})"><ellipse rx="1.65" ry="2.35"/><path d="M-0.6-2.1L0-3.6L0.6-2.1Z"/></g>`
    return `<g fill="${fill}" transform="translate(0 -0.5)">` +
      '<path d="M0 0.6C3.3 0.6 5.6 3 5.3 5.2C5.1 6.8 3.8 7.4 2.6 7C1.6 6.7 0.9 6.4 0 6.4C-0.9 6.4-1.6 6.7-2.6 7C-3.8 7.4-5.1 6.8-5.3 5.2C-5.6 3-3.3 0.6 0 0.6Z"/>' +
      toe(-5.8, -0.8, -28) + toe(-2.1, -4.4, -9) + toe(2.1, -4.4, 9) + toe(5.8, -0.8, 28) + '</g>'
  } },
  // A cat's paw: a rounder pad and four round toes, close together, no claws.
  catpaw: { reach: 8, draw: (s, { fill }) =>
    `<g fill="${fill}" transform="translate(0 -0.8)">` +
    '<path d="M0 0.4C2.9 0.4 5 2.4 5 4.5C5 6.3 3.7 7.1 2.5 6.7C1.5 6.4 0.8 6.1 0 6.1C-0.8 6.1-1.5 6.4-2.5 6.7C-3.7 7.1-5 6.3-5 4.5C-5 2.4-2.9 0.4 0 0.4Z"/>' +
    '<circle cx="-4.6" cy="-1.1" r="1.7"/><circle cx="-1.75" cy="-3.6" r="1.8"/>' +
    '<circle cx="1.75" cy="-3.6" r="1.8"/><circle cx="4.6" cy="-1.1" r="1.7"/></g>' },
  snowflake: { reach: 8, draw: (s, { fill }) => {
    let out = `<g stroke="${fill}" stroke-width="${(1.1 / s).toFixed(2)}" stroke-linecap="round" fill="none">`
    for (let k = 0; k < 6; k++) out += `<g transform="rotate(${k * 60})"><path d="M0 0V-8M0-4.4l2-2M0-4.4l-2-2"/></g>`
    return out + '</g>'
  } },
  drop: { reach: 6.5, draw: (s, { fill }) => `<path d="M0-6C2.5-2 4 0 4 2.2A4 4 0 0 1-4 2.2C-4 0-2.5-2 0-6Z" fill="${fill}"/>` },
  cloud: { reach: 13, draw: (s, { fill }) =>
    `<g fill="${fill}"><circle cx="-6" cy="1" r="5"/><circle cx="0" cy="-3" r="7"/><circle cx="7" cy="0" r="5.5"/>` +
    `<rect x="-11" y="0" width="23" height="6" rx="3"/></g>` },
  bubble: { reach: 8.6, draw: (s, { fill }) => `<circle r="8" fill="none" stroke="${fill}" stroke-width="${(1.2 / s).toFixed(2)}"/>` },
  triangle: { reach: 6, draw: (s, { fill }) => `<path d="M0-6L5.4 3.6H-5.4Z" fill="${fill}"/>` },
  plus: { reach: 5.5, draw: (s, { fill }) => `<path d="M0-4V4M-4 0H4" stroke="${fill}" stroke-width="${(2 / s).toFixed(2)}" stroke-linecap="round"/>` },
  // A butterfly: two big wings and two small ones each side, its body
  // darker.
  butterfly: { reach: 8, draw: (s, { fill, accent }) =>
    `<g fill="${fill}"><ellipse cx="-3.7" cy="-2.4" rx="3.6" ry="2.9" transform="rotate(-30 -3.7 -2.4)"/>` +
    '<ellipse cx="3.7" cy="-2.4" rx="3.6" ry="2.9" transform="rotate(30 3.7 -2.4)"/>' +
    '<ellipse cx="-2.7" cy="2.9" rx="2.5" ry="2.1" transform="rotate(25 -2.7 2.9)"/>' +
    '<ellipse cx="2.7" cy="2.9" rx="2.5" ry="2.1" transform="rotate(-25 2.7 2.9)"/></g>' +
    `<path d="M0-4.2V5.2M0-4.2L-1.6-6.6M0-4.2L1.6-6.6" stroke="${accent}" stroke-width="${(1 / s).toFixed(2)}" stroke-linecap="round" fill="none"/>` },
  // A bird flying, far off: two curved wings.
  bird: { reach: 6.5, draw: (s, { fill }) =>
    `<path d="M-6-0.5Q-3-4 0 0.5Q3-4 6-0.5" stroke="${fill}" stroke-width="${(1.4 / s).toFixed(2)}" stroke-linecap="round" stroke-linejoin="round" fill="none"/>` },
  dollar: { reach: 6.5, draw: (s, { fill }) =>
    `<path d="M3.6-3.4C3.2-5 1.8-5.6 0-5.6C-2.2-5.6-3.6-4.5-3.6-2.9C-3.6 0.6 3.8-0.8 3.8 2.8C3.8 4.6 2.2 5.6 0 5.6C-2 5.6-3.5 4.8-3.9 3M0-7.5V7.5" stroke="${fill}" stroke-width="${(1.6 / s).toFixed(2)}" stroke-linecap="round" fill="none"/>` },
  // A coin: a disc with a ring round its edge.
  coin: { reach: 6.4, draw: (s, { fill, paper }) =>
    `<circle r="6" fill="${fill}"/><circle r="4.3" fill="none" stroke="${paper}" stroke-width="${(0.8 / s).toFixed(2)}"/>` },
  sun: { reach: 7.5, draw: (s, { fill }) => {
    let rays = ''
    for (let k = 0; k < 8; k++) rays += `<path d="M0-5.2V-7.2" transform="rotate(${k * 45})"/>`
    return `<circle r="3.6" fill="${fill}"/><g stroke="${fill}" stroke-width="${(1.3 / s).toFixed(2)}" stroke-linecap="round">${rays}</g>`
  } },
  moon: { reach: 7, draw: (s, { fill }) => `<path d="M2.5-6.6A7 7 0 1 0 2.5 6.6A5.4 5.4 0 1 1 2.5-6.6Z" fill="${fill}"/>` },
  // A sparkle: four points, curving in.
  sparkle: { reach: 7, draw: (s, { fill }) => `<path d="M0-7Q0.9-0.9 7 0Q0.9 0.9 0 7Q-0.9 0.9-7 0Q-0.9-0.9 0-7Z" fill="${fill}"/>` },
  note: { reach: 7, draw: (s, { fill }) =>
    `<g fill="${fill}"><ellipse cx="-1.6" cy="4.6" rx="2.6" ry="1.9" transform="rotate(-20 -1.6 4.6)"/>` +
    '<rect x="0.2" y="-6.6" width="1.1" height="11"/><path d="M0.8-6.6Q5.6-5 4.6-0.8Q4-3.6 0.8-4.2Z"/></g>' },
  // A four-leaf clover, with a little stem.
  clover: { reach: 7, draw: (s, { fill }) => {
    let leaves = ''
    for (let k = 0; k < 4; k++) leaves += `<path d="M0 0C-1.2-1.8-4.6-2.4-4.6-4.6C-4.6-6.4-2.4-6.8-1.2-5.8C-0.6-5.3 0-4.6 0-4.6C0-4.6 0.6-5.3 1.2-5.8C2.4-6.8 4.6-6.4 4.6-4.6C4.6-2.4 1.2-1.8 0 0Z" transform="rotate(${k * 90})"/>`
    return `<g fill="${fill}">${leaves}</g><path d="M0 0Q1.5 4 4 6.4" stroke="${fill}" stroke-width="${(1 / s).toFixed(2)}" stroke-linecap="round" fill="none"/>`
  } },
  // A fir tree: two tiers and a trunk.
  tree: { reach: 8, draw: (s, { fill }) =>
    `<g fill="${fill}"><path d="M0-8L4.6-1.6H2.4L6 4H-6L-2.4-1.6H-4.6Z"/><rect x="-1" y="4" width="2" height="3"/></g>` },
  apple: { reach: 7.5, draw: (s, { fill, accent }) =>
    `<path d="M0-2.6C-2.8-5.4-6.8-3.6-6.4 1C-6 5-3 7.6 0 6C3 7.6 6 5 6.4 1C6.8-3.6 2.8-5.4 0-2.6Z" fill="${fill}"/>` +
    `<path d="M0-2.6Q0.2-5 1.4-6.6" stroke="${accent}" stroke-width="${(1 / s).toFixed(2)}" stroke-linecap="round" fill="none"/>` +
    `<path d="M1.2-5.2C2.4-7 4.6-7 5.4-6.2C4.4-4.8 2.4-4.4 1.2-5.2Z" fill="${accent}"/>` },
  // Two cherries on stems joined at the top, with a leaf.
  cherry: { reach: 7.5, draw: (s, { fill, accent }) =>
    `<g fill="${fill}"><circle cx="-3.2" cy="4" r="2.7"/><circle cx="3.4" cy="4.6" r="2.7"/></g>` +
    `<path d="M-3.2 1.4Q-2 -3.4 1-6.4M3.4 2Q3 -2.6 1-6.4" stroke="${accent}" stroke-width="${(0.9 / s).toFixed(2)}" stroke-linecap="round" fill="none"/>` +
    `<path d="M1-6.4C2.6-7.8 5-7.4 5.8-6.4C4.4-5.2 2.2-5.2 1-6.4Z" fill="${accent}"/>` },
  dot: { reach: 2.4, draw: (s, { fill }) => `<circle r="2" fill="${fill}"/>` },
}

// The same "random" numbers every time, for one name.
function seeded(name) {
  let a = [...name].reduce((h, ch) => Math.imul(h ^ ch.charCodeAt(0), 2654435761) >>> 0, 1779033703)
  return () => {
    a = (a + 0x6D2B79F5) >>> 0
    let t = a
    t = Math.imul(t ^ (t >>> 15), t | 1)
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61)
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

// One motif, as many times as fit (up to count) over a tile, at random,
// apart by gap; each drawn again across any edge it crosses.
function scatter(name, { motif, tile, count, sizes: [small, big], turn = 180, gap = 1.25, shades }) {
  const { reach, draw } = typeof motif === 'string' ? MOTIFS[motif] : motif
  // (Worked out the first time it's drawn.)
  let placed = null
  const place = () => {
    const random = seeded(name)
    placed = []
    const apart = (x, y, r) => placed.every(p => {
      let dx = Math.abs(p.x - x), dy = Math.abs(p.y - y)
      dx = Math.min(dx, tile - dx); dy = Math.min(dy, tile - dy)
      return Math.hypot(dx, dy) >= (p.r + r) * gap
    })
    for (let tries = 0; tries < 4000 && placed.length < count; tries++) {
      // (Bigger ones first, while there's room for them.)
      const size = big - (big - small) * Math.min(1, tries / 1500) * random()
      const x = random() * tile, y = random() * tile, r = reach * size
      if (apart(x, y, r)) placed.push({ x, y, r, size, angle: (random() * 2 - 1) * turn, shade: Math.floor(random() * shades.length) })
    }
  }
  return colours => (placed ?? (place(), placed)).map(p => {
    const look = draw(p.size, shades[p.shade](colours))
    let out = ''
    for (const dx of [-tile, 0, tile]) for (const dy of [-tile, 0, tile]) {
      const x = p.x + dx, y = p.y + dy
      if (x + p.r < 0 || x - p.r > tile || y + p.r < 0 || y - p.r > tile) continue
      out += `<g transform="translate(${x.toFixed(2)} ${y.toFixed(2)}) rotate(${p.angle.toFixed(1)}) scale(${p.size.toFixed(3)})">${look}</g>`
    }
    return out
  }).join('')
}

// Shades to pick from at random.
const LIGHT = ({ light, paper }) => ({ fill: light, paper })
const MID = ({ mid, paper }) => ({ fill: mid, paper })
const STRONG = ({ strong, paper }) => ({ fill: strong, paper })

const scattered = (name, options) => ({ tile: options.tile, size: options.size, draw: scatter(name, options) })

const DRAWN = {
  leaves: scattered('leaves', { motif: 'leaf', tile: 200, size: 15, count: 130, sizes: [0.7, 1.05], gap: 0.8, shades: [LIGHT, MID] }),
  flowers: scattered('flowers', { motif: 'flower', tile: 200, size: 11.9, count: 90, sizes: [0.45, 1], gap: 1.12,
    shades: [({ mid, strong }) => ({ fill: mid, accent: strong }), ({ light, mid }) => ({ fill: light, accent: mid })] }),
  hearts: scattered('hearts', { motif: 'heart', tile: 200, size: 11.7, count: 110, sizes: [0.45, 1], turn: 25, gap: 1.1, shades: [LIGHT, MID] }),
  stars: scattered('stars', { motif: 'star', tile: 200, size: 11.4, count: 120, sizes: [0.4, 1], gap: 1.15, shades: [LIGHT, MID] }),
  // (Dog paws: still 'pawprints', the name it was kept under as Paw prints.)
  pawprints: scattered('pawprints', { motif: 'dogpaw', tile: 200, size: 11.9, count: 80, sizes: [0.6, 1], turn: 40, gap: 1.1, shades: [LIGHT, MID] }),
  catpaws: scattered('catpaws', { motif: 'catpaw', tile: 200, size: 11.9, count: 95, sizes: [0.5, 0.95], turn: 40, gap: 1.1, shades: [LIGHT, MID] }),
  snowflakes: scattered('snowflakes', { motif: 'snowflake', tile: 200, size: 11.9, count: 90, sizes: [0.4, 1], turn: 30, gap: 1.1, shades: [LIGHT, MID] }),
  raindrops: scattered('raindrops', { motif: 'drop', tile: 200, size: 10.8, count: 130, sizes: [0.55, 1], turn: 12, gap: 1.2, shades: [LIGHT, MID] }),
  clouds: scattered('clouds', { motif: 'cloud', tile: 240, size: 13.8, count: 80, sizes: [0.4, 1], turn: 0, gap: 0.92, shades: [LIGHT, MID] }),
  bubbles: scattered('bubbles', { motif: 'bubble', tile: 200, size: 11.9, count: 110, sizes: [0.2, 1.3], turn: 0, gap: 1.08, shades: [LIGHT, MID] }),
  triangles: scattered('triangles', { motif: 'triangle', tile: 200, size: 11.4, count: 130, sizes: [0.45, 1.15], gap: 1.15, shades: [LIGHT, MID] }),
  plus: scattered('plus', { motif: 'plus', tile: 200, size: 11.1, count: 150, sizes: [0.6, 1.1], turn: 20, gap: 1.2, shades: [LIGHT, MID] }),
  butterflies: scattered('butterflies', { motif: 'butterfly', tile: 200, size: 11.9, count: 85, sizes: [0.5, 1], turn: 35, gap: 1.1,
    shades: [({ light, mid }) => ({ fill: light, accent: mid }), ({ mid, strong }) => ({ fill: mid, accent: strong })] }),
  birds: scattered('birds', { motif: 'bird', tile: 200, size: 11.4, count: 120, sizes: [0.5, 1.1], turn: 20, gap: 1.15, shades: [MID, STRONG] }),
  dollars: scattered('dollars', { motif: 'dollar', tile: 200, size: 11.4, count: 120, sizes: [0.5, 1.05], turn: 25, gap: 1.15, shades: [LIGHT, MID] }),
  coins: scattered('coins', { motif: 'coin', tile: 200, size: 11.4, count: 120, sizes: [0.45, 1.05], turn: 0, gap: 1.12, shades: [LIGHT, MID] }),
  suns: scattered('suns', { motif: 'sun', tile: 200, size: 11.9, count: 100, sizes: [0.45, 1], turn: 22, gap: 1.1, shades: [LIGHT, MID] }),
  moons: scattered('moons', { motif: 'moon', tile: 200, size: 11.9, count: 110, sizes: [0.45, 1], turn: 40, gap: 1.12, shades: [LIGHT, MID] }),
  sparkles: scattered('sparkles', { motif: 'sparkle', tile: 200, size: 11.4, count: 130, sizes: [0.35, 1], turn: 15, gap: 1.12, shades: [LIGHT, MID] }),
  notes: scattered('notes', { motif: 'note', tile: 200, size: 11.4, count: 120, sizes: [0.5, 1], turn: 20, gap: 1.12, shades: [LIGHT, MID] }),
  clovers: scattered('clovers', { motif: 'clover', tile: 200, size: 11.9, count: 110, sizes: [0.45, 1], turn: 180, gap: 1.1, shades: [LIGHT, MID] }),
  trees: scattered('trees', { motif: 'tree', tile: 200, size: 11.9, count: 110, sizes: [0.45, 1], turn: 0, gap: 1.05, shades: [LIGHT, MID] }),
  apples: scattered('apples', { motif: 'apple', tile: 200, size: 11.9, count: 100, sizes: [0.5, 1], turn: 25, gap: 1.1,
    shades: [({ light, mid }) => ({ fill: light, accent: mid }), ({ mid, strong }) => ({ fill: mid, accent: strong })] }),
  cherries: scattered('cherries', { motif: 'cherry', tile: 200, size: 11.9, count: 100, sizes: [0.5, 1], turn: 25, gap: 1.1,
    shades: [({ light, mid }) => ({ fill: light, accent: mid }), ({ mid, strong }) => ({ fill: mid, accent: strong })] }),
  confetti: scattered('confetti', { motif: 'dot', tile: 200, size: 17, count: 260, sizes: [0.6, 1.3], turn: 0, gap: 1.6, shades: [LIGHT, MID, STRONG] }),
  rings: { tile: 32, size: 1.4, draw: ({ light }) =>
    `<circle cx="16" cy="16" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="0" cy="0" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="32" cy="0" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="0" cy="32" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` +
    `<circle cx="32" cy="32" r="9" fill="none" stroke="${light}" stroke-width="1.5"/>` },
  // (Each tile: a hexagon and the edge down to the one below; side by
  // side, and one above another, they make the whole honeycomb.)
  honeycomb: { tile: 48, size: 1.5, wide: 28, draw: ({ light }) =>
    `<path d="M14 0L28 8V24L14 32L0 24V8ZM14 32V48" fill="none" stroke="${light}" stroke-width="1.4"/>` },
  waves: { tile: 40, size: 1.8, high: 20, draw: ({ light }) =>
    `<path d="M0 10Q10 2 20 10T40 10" fill="none" stroke="${light}" stroke-width="1.6"/>` },
  diamonds: { tile: 32, size: 1.4, draw: ({ light, mid }) =>
    `<path d="M16 6L22 16L16 26L10 16Z" fill="${light}"/>` +
    `<path d="M0 0L32 32M32 0L0 32" stroke="${mid}" stroke-width="0.6" stroke-dasharray="2 2.5" fill="none"/>` },
  // Big diamonds with thin dashed lines crossing them, like a sweater.
  argyle: { tile: 32, size: 1.9, high: 48, draw: ({ light, mid }) =>
    `<path d="M16 0L32 24L16 48L0 24Z" fill="${light}"/>` +
    `<path d="M0 0L32 48M32 0L0 48" stroke="${mid}" stroke-width="0.7" stroke-dasharray="2.5 2.5" fill="none"/>` },
  // Four overlapping circles round each point, like a four-leaf window.
  quatrefoil: { tile: 32, size: 1.6, draw: ({ light }) =>
    `<g fill="none" stroke="${light}" stroke-width="1.3"><circle cx="16" cy="10" r="6"/><circle cx="16" cy="22" r="6"/>` +
    '<circle cx="10" cy="16" r="6"/><circle cx="22" cy="16" r="6"/></g>' },
  // Short slanted lines, each column the other way from the one beside it
  // (and half a step down, so they don't join up into zigzags).
  herringbone: { tile: 20, size: 0.9, draw: ({ mid }) =>
    `<path d="M0 0L10 10M0 10L10 20M10 5L20-5M10 15L20 5M10 25L20 15" stroke="${mid}" stroke-width="1.6" fill="none"/>` },
  // Rows of V's, one above another.
  chevrons: { tile: 24, size: 1.3, high: 12, draw: ({ light }) =>
    `<path d="M0 3L12 9L24 3" stroke="${light}" stroke-width="2.4" stroke-linejoin="miter" fill="none"/>` },
  // Rounded squares, a little apart, like tiles on a wall.
  tiles: { tile: 24, size: 1.3, draw: ({ light }) =>
    `<rect x="2" y="2" width="20" height="20" rx="3" fill="${light}"/>` },
  bricks: { tile: 40, size: 2, high: 20, draw: ({ light }) =>
    `<path d="M0 0.5H40M0 10.5H40M0.5 0.5V10.5M20.5 10.5V20" stroke="${light}" stroke-width="1" fill="none"/>` },
}

// A little picture's tile as a background image, in a theme's colours.
function drawnImage(name, theme) {
  const { tile, wide = tile, high = tile, draw, defs } = DRAWN[name]
  const at = hex => patternColour(hex, theme)
  const colours = { light: at(theme['100']), mid: at(theme['200']), strong: at(theme['400']), pale: at(theme['50']), paper: theme.fafdf6 }
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${wide}" height="${high}" viewBox="0 0 ${wide} ${high}">` +
    (defs ? `<defs>${defs(colours)}</defs>` : '') + draw(colours) + '</svg>'
  return `url("data:image/svg+xml,${encodeURIComponent(svg)}")`
}

// How big a little picture's tile is (vw, across and down), for the page
// and the Colours window's tiles.
export function drawnSize(name, scale = 1) {
  const { tile, wide = tile, high = tile, size } = DRAWN[name]
  return `${(size * scale).toFixed(3)}vw ${(size * scale * high / wide).toFixed(3)}vw`
}

// Puts a pattern behind the boxes (null: the default, Honeycomb). A little picture:
// patterns.css's html.drawnPattern rule shows --pattern-shown, at
// --pattern-size (each picture is --pattern-<name>, set by applyTheme).
export function applyPattern(name) {
  const known = PATTERNS.find(p => p.name === name)
    ?? (DRAWN[name] && name.startsWith('custom-') ? { name, drawn: true } : PATTERNS.find(p => p.name === DEFAULT_PATTERN))
  const root = document.documentElement
  root.dataset.pattern = known.name
  root.classList.toggle('drawnPattern', Boolean(known.drawn))
  if (known.drawn) {
    root.style.setProperty('--pattern-shown', `var(--pattern-${known.name})`)
    root.style.setProperty('--pattern-size', drawnSize(known.name, shownScale))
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
  // (A dark grey, e.g. Charcoal or Black: its darker steps darker, the
  // light ones left light, so it isn't the same as Grey.)
  const darken = picked.C < 0.03 && picked.L < 0.6 ? Math.max(0.5, 0.35 + picked.L * 0.6) : 1
  const theme = {}
  for (const [name, hex] of Object.entries(GREEN)) {
    const c = hexToOklch(hex)
    theme[name] = oklchToHex({ L: c.L < 0.75 ? c.L * darken : c.L, C: c.C * strength, h: c.h + turn })
  }
  return theme
}

const rgbOf = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16)).join(', ')

// Puts a theme on the page (null: the default, Olive).
export function applyTheme(color) {
  const theme = makeTheme(color ?? DEFAULT_COLOR)
  shownTheme = theme
  const root = document.documentElement.style
  for (const [name, hex] of Object.entries(theme)) root.setProperty('--theme-' + name, hex)
  root.setProperty('--theme-400-rgb', rgbOf(theme['400']))
  root.setProperty('--theme-900-rgb', rgbOf(theme['900']))
  paintPatterns(theme)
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

// The person's theme, and pattern, on every page (the default, Olive and
// Solid, when signed out).
export function followTheme(router, initialPage) {
  setCustomBackgrounds(initialPage.props.user?.custom_backgrounds ?? [])
  applyTheme(initialPage.props.user?.theme_color ?? null)
  applyPatternSize(initialPage.props.user?.background_size ?? null)
  applyPatternIntensity(initialPage.props.user?.background_intensity ?? null)
  applyPattern(initialPage.props.user?.background_pattern ?? null)
  router.on('navigate', event => {
    setCustomBackgrounds(event.detail.page.props.user?.custom_backgrounds ?? [])
    if (themePreview.on) return
    applyTheme(event.detail.page.props.user?.theme_color ?? null)
    applyPatternSize(event.detail.page.props.user?.background_size ?? null)
    applyPatternIntensity(event.detail.page.props.user?.background_intensity ?? null)
    applyPattern(event.detail.page.props.user?.background_pattern ?? null)
  })
}

// ---- A person's own backgrounds ----
// (Colours / Background: "Make your own".) A word they typed and the
// picture found for it: an emoji, drawn in the theme's colours (an SVG
// filter makes its dark parts the theme's mid colour and its light parts
// pale), or a one-colour drawing from the icon search, coloured like the
// other pictures. Scattered like the leaves. Each is a drawn pattern named
// custom-<id> (custom-preview: one being tried in the window, not saved).

let shownTheme = makeTheme(DEFAULT_COLOR)

const escapeXml = text => String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
const EMOJI_FONTS = "'Segoe UI Emoji','Apple Color Emoji','Noto Color Emoji',sans-serif"

// The filter mapping an emoji's shades from dark to light onto two of the
// theme's colours.
function duotone(id, dark, light) {
  const channel = (name, i) => {
    const a = parseInt(dark.slice(1 + i * 2, 3 + i * 2), 16) / 255
    const b = parseInt(light.slice(1 + i * 2, 3 + i * 2), 16) / 255
    return `<feFunc${name} type="table" tableValues="${a.toFixed(3)} ${b.toFixed(3)}"/>`
  }
  return `<filter id="${id}" color-interpolation-filters="sRGB"><feColorMatrix type="saturate" values="0"/>` +
    `<feComponentTransfer>${channel('R', 0)}${channel('G', 1)}${channel('B', 2)}</feComponentTransfer></filter>`
}

// A custom background's drawn pattern: { tile, size, draw, defs }.
function customDrawn(name, spec) {
  const options = { tile: 200, size: 11.9, count: 95, sizes: [0.5, 1], turn: 25, gap: 1.1 }
  if (spec.icon) {
    const { body, width, height } = spec.icon
    const k = 15 / Math.max(width, height)
    const motif = { reach: 8.5, draw: (s, { fill }) =>
      `<g color="${fill}" fill="currentColor" transform="scale(${k.toFixed(4)}) translate(${-width / 2} ${-height / 2})">${body}</g>` }
    return { tile: options.tile, size: options.size, draw: scatter(name + spec.label, { ...options, motif, shades: [MID, STRONG] }) }
  }
  const motif = { reach: 11, draw: (s, { filter }) =>
    `<text font-size="19" text-anchor="middle" dominant-baseline="central" font-family="${EMOJI_FONTS}" filter="url(#${filter})">${escapeXml(spec.emoji)}</text>` }
  return {
    tile: options.tile, size: options.size,
    defs: ({ light, mid, strong, pale }) => duotone('tintLight', mid, pale) + duotone('tintMid', strong, light),
    draw: scatter(name + spec.label, { ...options, count: 75, motif, shades: [() => ({ filter: 'tintLight' }), () => ({ filter: 'tintMid' })] }),
  }
}

// The person's own (from the page: [{ id, label, emoji, icon }]), ready to
// show; any no longer theirs gone.
let customKey = ''
export function setCustomBackgrounds(list) {
  const key = JSON.stringify(list.map(b => b.id))
  if (key === customKey) return
  customKey = key
  for (const name of Object.keys(DRAWN)) if (name.startsWith('custom-') && name !== 'custom-preview') delete DRAWN[name]
  const root = typeof document === 'undefined' ? null : document.documentElement.style
  for (const background of list) {
    const name = `custom-${background.id}`
    DRAWN[name] = customDrawn(name, background)
    root?.setProperty(`--pattern-${name}`, drawnImage(name, shownTheme))
  }
}

// One being tried in the Colours window (not saved): shown as
// custom-preview.
export function setPreviewBackground(spec) {
  DRAWN['custom-preview'] = customDrawn('custom-preview', spec)
  document.documentElement.style.setProperty('--pattern-custom-preview', drawnImage('custom-preview', shownTheme))
}

// A little tile of one found (in the theme shown now), for the window.
export function customTileStyle(spec, _colour, scale = 1) {
  const drawn = customDrawn('custom-tile', spec)
  DRAWN['custom-tile'] = drawn
  const image = drawnImage('custom-tile', shownTheme)
  delete DRAWN['custom-tile']
  const size = (drawn.size * scale).toFixed(3)
  return { backgroundColor: shownTheme.fafdf6, backgroundImage: image, backgroundSize: `${size}vw ${size}vw` }
}
