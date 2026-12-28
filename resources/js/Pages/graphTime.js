// The Graphs tab's Time boxes: what each choice means, as months.

const monthKey = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
const monthsBack = n => {
  const d = new Date()
  d.setDate(1)
  d.setMonth(d.getMonth() - n)
  return monthKey(d)
}

export const thisMonth = monthKey(new Date())
const thisYear = new Date().getFullYear()

// For the graphs by month (and the breakdown).
export const MONTH_OPTIONS = [
  { value: 'last12', label: 'Last 12 months' },
  { value: 'last24', label: 'Last 2 years' },
  { value: 'thisYear', label: 'This year' },
  { value: 'lastYear', label: 'Last year' },
  { value: 'all', label: 'All' },
  { value: 'custom', label: 'Custom…' },
]

// For the graph by year.
export const YEAR_OPTIONS = [
  { value: 'last3y', label: 'Last 3 years' },
  { value: 'last5y', label: 'Last 5 years' },
  { value: 'all', label: 'All' },
]

// A Time box's starting value: 'last12' is this month and the 11 before it.
// (Custom starts at the same 12 months.)
export const timeStartingAt = preset => ({ preset, from: monthsBack(11), to: thisMonth })

// The months a Time shows: [from, to] as 'YYYY-MM' ('' is no limit).
export function rangeOf(time) {
  switch (time.preset) {
    case 'last12': return [monthsBack(11), '']
    case 'last24': return [monthsBack(23), '']
    case 'thisYear': return [`${thisYear}-01`, '']
    case 'lastYear': return [`${thisYear - 1}-01`, `${thisYear - 1}-12`]
    case 'last3y': return [`${thisYear - 2}-01`, '']
    case 'last5y': return [`${thisYear - 4}-01`, '']
    case 'custom': return [time.from || '', time.to || '']
    default: return ['', '']
  }
}

export const inRange = (month, [from, to]) => (!from || month >= from) && (!to || month <= to)
