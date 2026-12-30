// A day as the column at the right shows it: "Sat Dec 12", with the year
// only when it isn't this year ("Fri Dec 12, 2025"). (date: a Date.)
export function shortDate(date) {
  const part = options => date.toLocaleDateString('en-CA', options).replace(/\./g, '')
  const year = date.getFullYear() !== new Date().getFullYear() ? `, ${date.getFullYear()}` : ''
  return `${part({ weekday: 'short' })} ${part({ month: 'short' })} ${date.getDate()}${year}`
}
