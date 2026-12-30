<template>
  <!-- A mortgage's payments from now until it's paid off (the Mortgage box,
       opened on the Data tab): each payment split into its interest (below)
       and principal (above it), so the top edge is the payment itself.
       Worked out from the Current amount owing, the Interest rate and the
       payment (amount and frequency), compounded twice a year as Canadian
       fixed-rate mortgages are. Each is named on the graph; hovering shows
       that payment's split. -->
  <div class="mortgageSplit">
    <div class="mortgageSplitHead">
      <h3 class="mortgageSplitTitle">{{ mortgage.description }}: interest and principal of each payment</h3>
    </div>

    <p v-if="schedule.problem" class="mortgageSplitNote">{{ schedule.problem }}</p>

    <template v-else>
      <p class="mortgageSplitNote">
        Paid off {{ longDate(schedule.payments.at(-1).date) }}
        ({{ schedule.payments.length }} more payments) ·
        {{ money(schedule.totalInterest) }} more in interest, {{ money(schedule.totalPrincipal) }} in principal
      </p>

      <div ref="plotBox" class="graphPlot" @mouseleave="hovered = null">
        <svg :width="width" :height="height" role="img" :aria-label="`${mortgage.description}: interest and principal of each payment until it's paid off`">
          <g class="graphGrid">
            <template v-for="tick in yTicks" :key="tick">
              <line :x1="PAD.left" :x2="width - PAD.right" :y1="y(tick)" :y2="y(tick)" :class="{ graphZero: tick === 0 }" />
              <text :x="PAD.left - 8" :y="y(tick)" dy="0.32em" text-anchor="end">{{ axisMoney(tick) }}</text>
            </template>
            <text
              v-for="label in yearLabels"
              :key="label.year"
              class="mortgageSplitYear"
              :x="label.x"
              :y="height - PAD.bottom + 20"
              text-anchor="middle"
            >{{ label.year }}</text>
          </g>

          <path class="mortgageSplitArea principal" :d="principalPath" />
          <path class="mortgageSplitArea interest" :d="interestPath" />
          <!-- (A white line between the two.) -->
          <path class="mortgageSplitGap" :d="interestTop" />

          <!-- Each one named on it, where it's thickest: interest near the
               start, principal near the end. -->
          <text
            v-for="name in bandLabels"
            :key="name.text"
            class="mortgageSplitLabel"
            :class="name.kind"
            :x="name.x"
            :y="name.y"
            :text-anchor="name.anchor"
            dy="0.35em"
          >{{ name.text }}</text>

          <rect
            class="graphBarHit"
            :x="PAD.left"
            :y="PAD.top"
            :width="width - PAD.left - PAD.right"
            :height="height - PAD.top - PAD.bottom"
            @mousemove="hover"
          />

          <template v-if="hovered !== null">
            <line class="graphCrosshair" :x1="x(hovered)" :x2="x(hovered)" :y1="PAD.top" :y2="height - PAD.bottom" />
            <circle class="mortgageSplitPoint interest" :cx="x(hovered)" :cy="y(schedule.payments[hovered].interest)" r="4" />
            <circle class="mortgageSplitPoint principal" :cx="x(hovered)" :cy="y(schedule.payments[hovered].amount)" r="4" />
          </template>
        </svg>

        <div v-if="hovered !== null" class="graphTooltip" :style="tooltipStyle">
          <div class="mortgageSplitTipDate">{{ longDate(schedule.payments[hovered].date) }}</div>
          <div class="mortgageSplitTipRow"><span class="mortgageSplitSwatch principal" />Principal <b>{{ money(schedule.payments[hovered].principal) }}</b></div>
          <div class="mortgageSplitTipRow"><span class="mortgageSplitSwatch interest" />Interest <b>{{ money(schedule.payments[hovered].interest) }}</b></div>
          <div class="mortgageSplitTipRow">Payment <b>{{ money(schedule.payments[hovered].amount) }}</b></div>
          <div class="mortgageSplitTipRow">Left owing <b>{{ money(schedule.payments[hovered].balance) }}</b></div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
  // A planned_expenses row marked is_mortgage (as MortgageRow gets it).
  mortgage: { type: Object, required: true },
  height: { type: Number, default: 300 },
})

// ---- The payments ----
const PER_YEAR = { weekly: 52, biweekly: 26, monthly: 12, quarterly: 4, yearly: 1 }
const MAX_PAYMENTS = 100 * 52

const payment = computed(() => props.mortgage.current_details?.[0] ?? props.mortgage.planned_expense_details?.[0] ?? {})

const ymd = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
const atNoon = text => new Date(String(text).slice(0, 10) + 'T12:00:00')
const addMonths = (date, months, day) => {
  const next = new Date(date.getFullYear(), date.getMonth() + months, 1, 12)
  next.setDate(Math.min(day, new Date(next.getFullYear(), next.getMonth() + 1, 0).getDate()))
  return next
}
const WEEKDAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']

// The next payment (today or later), and how to get to the one after.
function firstAndNext(details, today) {
  const frequency = details.frequency
  if (frequency === 'monthly') {
    const day = Number(details.day_due_for_monthly) || 1
    let first = addMonths(today, 0, day)
    if (first < today) first = addMonths(today, 1, day)
    return { first, next: date => addMonths(date, 1, day) }
  }
  if (frequency === 'weekly') {
    const weekday = WEEKDAYS.indexOf(String(details.day_of_week_for_weekly_biweekly ?? '').toLowerCase())
    const first = new Date(today)
    if (weekday >= 0) first.setDate(first.getDate() + ((weekday - first.getDay() + 7) % 7))
    return { first, next: date => new Date(date.getFullYear(), date.getMonth(), date.getDate() + 7, 12) }
  }
  const given = details.due_date_for_biweekly_quarterly_yearly_onetime ? atNoon(details.due_date_for_biweekly_quarterly_yearly_onetime) : today
  const next = frequency === 'biweekly'
    ? date => new Date(date.getFullYear(), date.getMonth(), date.getDate() + 14, 12)
    : date => addMonths(date, frequency === 'quarterly' ? 3 : 12, given.getDate())
  let first = given
  for (let i = 0; first < today && i < MAX_PAYMENTS; i++) first = next(first)
  return { first, next }
}

const schedule = computed(() => {
  const owing = Number(props.mortgage.amount_owing)
  const rate = Number(props.mortgage.interest_rate)
  const amount = Number(payment.value.amount)
  const perYear = PER_YEAR[payment.value.frequency]
  const empty = problem => ({ problem, payments: [], totalInterest: 0, totalPrincipal: 0 })

  if (!(owing > 0) || !(rate >= 0) || props.mortgage.interest_rate == null || props.mortgage.interest_rate === '') {
    return empty('Enter the Current amount owing and the Interest rate to see how each payment splits into interest and principal.')
  }
  if (!perYear || !(amount > 0)) return empty('Enter the payment (its amount and frequency) to see how it splits into interest and principal.')

  // Each payment's share of the yearly rate, compounded twice a year.
  const periodRate = (1 + rate / 200) ** (2 / perYear) - 1
  if (owing * periodRate >= amount) {
    return empty(`The payment (${money(amount)}) doesn't cover the interest (${money(owing * periodRate)} a payment), so the mortgage would never be paid off.`)
  }

  const today = new Date(); today.setHours(12, 0, 0, 0)
  let { first: date, next } = firstAndNext(payment.value, today)
  let balance = owing
  const payments = []
  let totalInterest = 0
  while (balance > 0.005 && payments.length < MAX_PAYMENTS) {
    const interest = Math.round(balance * periodRate * 100) / 100
    // (The last one: only what's left.)
    const paid = Math.min(amount, Math.round((balance + interest) * 100) / 100)
    const principal = paid - interest
    balance = Math.max(0, Math.round((balance - principal) * 100) / 100)
    totalInterest += interest
    payments.push({ date: ymd(date), amount: paid, interest, principal, balance })
    date = next(date)
  }
  return { problem: '', payments, totalInterest, totalPrincipal: owing }
})

// ---- Size ----
const PAD = { top: 12, right: 24, bottom: 36, left: 84 }
const plotBox = ref(null)
const width = ref(800)
let observer = null
// (The plot is only there once the schedule can be worked out.)
watch(plotBox, box => {
  observer?.disconnect()
  if (!box) return
  observer = new ResizeObserver(([entry]) => { width.value = Math.max(320, Math.floor(entry.contentRect.width)) })
  observer.observe(box)
})
onBeforeUnmount(() => observer?.disconnect())

// ---- Scales ----
const highest = computed(() => Math.max(0, ...schedule.value.payments.map(p => p.amount)))
const yTicks = computed(() => {
  const rough = (highest.value || 1) / 4
  const power = 10 ** Math.floor(Math.log10(rough))
  const step = [1, 2, 2.5, 5, 10].map(f => f * power).find(s => s >= rough)
  const ticks = []
  for (let t = 0; t <= Math.ceil(highest.value / step) * step + step / 2; t += step) ticks.push(Math.round(t))
  return ticks
})
const yMax = computed(() => yTicks.value.at(-1) || 1)
const y = value => PAD.top + (yMax.value - value) / yMax.value * (props.height - PAD.top - PAD.bottom)
const x = i => {
  const n = schedule.value.payments.length
  const inner = width.value - PAD.left - PAD.right
  return n <= 1 ? PAD.left + inner / 2 : PAD.left + (i / (n - 1)) * inner
}

// The years along the bottom, as many as fit (at the first payment of each).
const yearLabels = computed(() => {
  const firsts = []
  schedule.value.payments.forEach((p, i) => {
    const year = p.date.slice(0, 4)
    if (!firsts.length || firsts.at(-1).year !== year) firsts.push({ year, i })
  })
  const every = Math.max(1, Math.ceil(firsts.length / Math.max(1, Math.floor((width.value - PAD.left - PAD.right) / 48))))
  return firsts.filter((f, k) => k % every === 0).map(f => ({ year: f.year, x: x(f.i) }))
})

// ---- The areas ----
const line = (values, start = 'M') => values.map((v, i) => `${i ? 'L' : start}${x(i)},${y(v)}`).join(' ')
const interestTop = computed(() => line(schedule.value.payments.map(p => p.interest)))
const interestPath = computed(() => {
  const n = schedule.value.payments.length
  return n ? `${interestTop.value} L${x(n - 1)},${y(0)} L${x(0)},${y(0)} Z` : ''
})
const principalPath = computed(() => {
  const ps = schedule.value.payments
  if (!ps.length) return ''
  const back = ps.map((p, i) => ({ i, v: p.interest })).reverse().map(({ i, v }) => `L${x(i)},${y(v)}`).join(' ')
  return `${line(ps.map(p => p.amount))} ${back} Z`
})

// Where "Interest" and "Principal" go: in the middle of each one's band, an
// eighth of the way in from its end (only where the band is tall enough).
const bandLabels = computed(() => {
  const ps = schedule.value.payments
  const n = ps.length
  if (n < 2) return []
  const tall = band => Math.abs(y(0) - y(band)) >= 18
  const labels = []
  const i = Math.round((n - 1) * 0.12), j = Math.round((n - 1) * 0.88)
  if (tall(ps[i].interest)) labels.push({ text: 'Interest', kind: 'interest', x: x(i), y: y(ps[i].interest / 2), anchor: 'middle' })
  if (tall(ps[j].principal)) labels.push({ text: 'Principal', kind: 'principal', x: x(j), y: y(ps[j].interest + ps[j].principal / 2), anchor: 'middle' })
  return labels
})

// ---- Hover ----
const hovered = ref(null)
function hover(event) {
  const n = schedule.value.payments.length
  if (!n) return
  const box = event.currentTarget.getBoundingClientRect()
  const i = n <= 1 ? 0 : Math.round(((event.clientX - box.left) / box.width) * (n - 1))
  hovered.value = Math.min(n - 1, Math.max(0, i))
}
const tooltipStyle = computed(() => {
  const px = x(hovered.value)
  const left = px > width.value - 240 ? px - 232 : px + 14
  return { left: `${left}px`, top: `${PAD.top + 8}px` }
})

// ---- Words ----
const money = value => '$' + Number(value).toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const axisMoney = value => '$' + value.toLocaleString('en-CA')
const longDate = text => atNoon(text).toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' })
</script>

<style>
.mortgageSplit {
  margin-top: 3vh;
  padding-top: 2vh;
  border-top: 1px solid var(--theme-100);
}

.mortgageSplitHead {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  justify-content: space-between;
  gap: 1vw;
}

.mortgageSplitTitle {
  font-size: 1.1em;
  color: var(--theme-900);
}

.mortgageSplitNote {
  margin: 0.6vh 0 1vh;
  color: #555555;
}

.mortgageSplitTipRow {
  display: flex;
  align-items: center;
  gap: 0.4vw;
}

.mortgageSplitTipRow b {
  margin-left: auto;
  padding-left: 1vw;
}

.mortgageSplitTipDate {
  margin-bottom: 0.4vh;
  font-weight: bold;
}

.mortgageSplitSwatch {
  display: inline-block;
  width: 0.8em;
  height: 0.8em;
  border-radius: 2px;
}

/* Principal dark, interest light: told apart by lightness in any theme
   (and named in the legend and on hover). */
.mortgageSplitSwatch.principal,
.mortgageSplitArea.principal { background-color: var(--theme-700); fill: var(--theme-700); }
.mortgageSplitSwatch.interest,
.mortgageSplitArea.interest { background-color: var(--theme-400); fill: var(--theme-400); }

.mortgageSplitGap {
  fill: none;
  stroke: #ffffff;
  stroke-width: 2;
}

.mortgageSplitPoint {
  stroke: #ffffff;
  stroke-width: 2;
}
.mortgageSplitPoint.principal { fill: var(--theme-700); }
.mortgageSplitPoint.interest { fill: var(--theme-400); }

.mortgageSplitLabel {
  font-size: 14px;
  font-weight: 600;
  pointer-events: none;
}
/* (White on the dark principal, dark on the light interest.) */
.mortgageSplitLabel.principal { fill: #ffffff; }
.mortgageSplitLabel.interest { fill: var(--theme-900); }

.mortgageSplitYear {
  fill: #616161;
  font-size: 12px;
}
</style>
