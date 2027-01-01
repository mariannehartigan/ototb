// How long a notice of something that just happened stays up (the Change
// Log's "Weekly Budget ... was applied", the Plan tab's Recent changes):
// until the end of the day it happened, by this computer's clock; if that's
// less than an hour away (it happened at 11 pm or later), for an hour.
const HOUR = 60 * 60 * 1000

export function showUntil(at) {
  const happened = new Date(at).getTime()
  const midnight = new Date(happened)
  midnight.setHours(24, 0, 0, 0)
  return Math.max(midnight.getTime(), happened + HOUR)
}
