// The emoji for a word typed in the Colours window's "Make your own" (e.g.
// cats: 🐈, 🐱...), best first. The word list (emojilib: each emoji's name
// and the words for it) loads the first time, not with the page.

let words = null
async function emojiWords() {
  if (!words) words = (await import('emojilib/dist/emoji-en-US.json')).default
  return words
}

// Words whose plural isn't just an added s.
const IRREGULAR = {
  mice: 'mouse', geese: 'goose', teeth: 'tooth', feet: 'foot', people: 'person', children: 'child',
  women: 'woman', men: 'man', wolves: 'wolf', leaves: 'leaf', knives: 'knife', loaves: 'bread',
  kitties: 'cat', kitty: 'cat', kittens: 'cat', kitten: 'cat', puppies: 'dog', puppy: 'dog', doggies: 'dog',
  bunnies: 'rabbit', bunny: 'rabbit', horsies: 'horse', birdies: 'bird', fishes: 'fish', cacti: 'cactus',
  bucks: 'dollar', money: 'money_bag', cash: 'dollar', sweets: 'candy', treats: 'candy',
}

// The forms of a word to look for: itself, and singular forms of it.
function forms(word) {
  const out = new Set([word])
  if (IRREGULAR[word]) out.add(IRREGULAR[word])
  if (word.endsWith('ies')) out.add(word.slice(0, -3) + 'y')
  if (word.endsWith('es')) out.add(word.slice(0, -2))
  if (word.endsWith('s')) out.add(word.slice(0, -1))
  return [...out].filter(Boolean)
}

// Up to `most` emoji for the text, best first: its name (e.g. cat), then a
// word for it, then part of its name (cat_face).
export async function findEmoji(text, most = 8) {
  const query = text.trim().toLowerCase().replace(/\s+/g, ' ')
  if (!query) return []
  const wanted = new Set(forms(query.replace(/ /g, '_')))
  for (const part of query.split(' ')) for (const form of forms(part)) wanted.add(form)
  const whole = forms(query.replace(/ /g, '_'))

  const scored = []
  for (const [emoji, keys] of Object.entries(await emojiWords())) {
    // (No skin tones, flags or keycaps: they don't make a pattern.)
    if (/[\u{1F3FB}-\u{1F3FF}]|[\u{1F1E6}-\u{1F1FF}]|\u20E3/u.test(emoji)) continue
    const [name, ...others] = keys
    let score = 0
    if (whole.includes(name)) score = 5
    else if (others.some(key => whole.includes(key))) score = 4
    else if (name.split('_').some(part => wanted.has(part))) score = 3
    else if (others.some(key => wanted.has(key))) score = 2
    if (score) scored.push({ emoji, score, order: scored.length })
  }
  return scored.sort((a, b) => b.score - a.score || a.order - b.order).slice(0, most).map(found => found.emoji)
}
