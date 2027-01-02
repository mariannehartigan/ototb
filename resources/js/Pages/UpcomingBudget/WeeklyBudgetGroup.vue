<template>
  <!-- One weekly budget in the Weekly section: its name and day, its items,
       then a line for adding another item to it.
       The first weekly budget (no weeklyBudget) is the one on the settings.
       An extra one can be deleted.
       A draft (from "+ Add another weekly budget") isn't saved yet: it's
       made as soon as one of its boxes is changed or an item is added, and
       then this same box goes on as that weekly budget. -->
  <div class="weeklyBudgetGroup">
    <div class="weeklyBudgetOption">
      <input
        ref="nameInput"
        v-model="form.name"
        type="text"
        class="weeklyBudgetName"
        :placeholder="namePlaceholder"
        title="Name (optional)"
        @change="save"
      >
      <label class="weeklyBudgetDay">
        Day budget available on:
        <DayOfWeekDropdown plain v-model="form.day" @update:model-value="save" />
      </label>
      <label class="weeklyBudgetDay">
        From account:
        <FromAccountDropdown v-model="form.account" @update:model-value="save" />
      </label>
      <!-- Hovering shows what it does, above it (data-tooltip: see the CSS). -->
      <label
        class="addIncomeCheckboxLabel hasTooltip"
        :data-tooltip="`Saves ${fiveWeekPercent}% of the total weekly budget each week`"
      >
        <input v-model="form.saveForFive" type="checkbox" @change="save">
        Save for {{ fiveWeekName }} months - financial homeostasis
      </label>
      <button
        v-if="weeklyBudget || isFirst"
        type="button"
        class="deleteIncomeButton"
        @click="deleteWeeklyBudget"
      >Delete weekly budget</button>
      <!-- A draft not saved yet: close it again. -->
      <button
        v-else-if="!isFirst"
        type="button"
        class="futureChangeToggle"
        @click="emit('cancel')"
      >Cancel</button>
    </div>

    <!-- No Day or From Account column: every item is on the budget's day,
         from its account. -->
    <div class="upcomingBudgetRow noDueColumn upcomingIncomeHeading">
      <div>Description</div>
      <div>Amount</div>
      <div title="End date (if known)">End date</div>
      <div title="Is tithe?">Tithe</div>
      <div>Notes</div>
      <div></div>
    </div>

    <UpcomingBudgetReadUpdate
      v-for="plannedBudget in items"
      :key="plannedBudget.id"
      :plannedBudget="plannedBudget"
      :details="plannedBudget.planned_budget_details"
      frequency="weekly"
    />

    <!-- "Save for 5-Friday months": put aside each week, worked out from
         the items (the plan adds the same to each weekly budget). Laid out
         like the items above, but read only: it follows the items. -->
    <div
      v-if="form.saveForFive && items.length"
      class="incomeBlock fiveWeekSavingsLine"
      :title="`Put aside each week for months with five ${form.day || 'budget day'}s. Worked out from the items above; untick Save for ${fiveWeekName} months to remove it.`"
    >
      <div class="upcomingBudgetRow incomeTableRow noDueColumn">
        <div><input :value="fiveWeekName" readonly tabindex="-1"></div>
        <div><input :value="fiveWeekSavings.toFixed(2)" readonly tabindex="-1" :title="fiveWeekExplanation"></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
      </div>
    </div>

    <!-- What this weekly budget comes to each week now. -->
    <div v-if="items.length" class="upcomingBudgetRow noDueColumn weeklyBudgetTotal">
      <div>Weekly total</div>
      <DollarAmount :amount="total" />
    </div>

    <!-- An extra weekly budget's items need it saved first (a draft). -->
    <AddBudget
      type="addNewBudget"
      frequency="weekly"
      :weekly-budget-id="weeklyBudget?.id ?? null"
      :ensure-weekly-budget="isFirst ? null : create"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { isPending, showNow } from '../../showNow.js'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import { onlyDebitAccountName } from '../Components/onlyDebitAccount.js'
import AddBudget from './AddBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'

const DEFAULT_NAME = 'Weekly Budget'

const props = defineProps({
  // An extra weekly budget; none for the first one (on the settings) or a
  // draft.
  weeklyBudget: Object,
  // Its weekly budget items.
  items: Array,
  // A new weekly budget not saved yet (see the comment at the top).
  draft: Boolean,
})

const emit = defineEmits(['cancel'])

// The first weekly budget, on the settings. (A draft never is.)
const isFirst = !props.weeklyBudget && !props.draft

// A draft starts in its name box.
const nameInput = ref(null)
onMounted(() => { if (props.draft) nameInput.value?.focus() })

// A draft's name if none is typed (the server picks the same): "Weekly
// Budget", or "Weekly Budget 2", 3, ... if that's taken.
const namePlaceholder = computed(() => {
  if (!props.draft || props.weeklyBudget) return DEFAULT_NAME
  const page = usePage().props
  const taken = [
    page.settings?.[0]?.weekly_budget_name || DEFAULT_NAME,
    ...(page.weeklyBudgets ?? []).map(weeklyBudget => weeklyBudget.name || DEFAULT_NAME),
  ].map(name => name.toLowerCase())
  let name = DEFAULT_NAME
  for (let number = 2; taken.includes(name.toLowerCase()); number++) {
    name = `${DEFAULT_NAME} ${number}`
  }
  return name
})

const today = () => new Date().toISOString().split('T')[0]

// The items' amounts in effect today (the latest details that have
// started), leaving out items past their end date.
const itemsTotal = computed(() => props.items.reduce((sum, item) => {
  if (item.end_date && item.end_date < today()) return sum
  const current = (item.planned_budget_details ?? [])
    .filter(detail => (detail.first_date_of_change ?? '') <= today())
    .sort((a, b) => (a.first_date_of_change ?? '').localeCompare(b.first_date_of_change ?? ''))
    .at(-1)
  return sum + Number(current?.amount ?? 0)
}, 0))

// "Save for 5-Friday months": a month has 365.2425 / 7 / 12 = 4.348125
// weeks, 0.348125 more than its 4 budgets, so each of the 4 puts a quarter
// of that aside. (Same as WeeklyBudget::FIVE_WEEK_SAVINGS_FACTOR.)
const FIVE_WEEK_SAVINGS_FACTOR = ((365.2425 / (7 * 12)) - 4) / 4
const fiveWeekName = computed(() => '5-' + (form.day || 'week'))
// e.g. "8.7", for the checkbox's tooltip.
const fiveWeekPercent = (FIVE_WEEK_SAVINGS_FACTOR * 100).toFixed(1)
const fiveWeekSavings = computed(() =>
  form.saveForFive ? Math.round(itemsTotal.value * FIVE_WEEK_SAVINGS_FACTOR * 100) / 100 : 0)

// How the amount is worked out, for its tooltip.
// (365.25 days a year ÷ 7 ÷ 12 = 4.348 weeks a month, 0.348 more than its 4
// weekly budgets; each of the 4 puts aside a quarter of that.)
const fiveWeekExplanation = computed(() =>
  `(365.25 d/y ÷ 7 d/w ÷ 12 m/y − 4 w/m) ÷ 4 w/m = ${fiveWeekPercent}%\n` +
  `$${itemsTotal.value.toFixed(2)} (total of the items above) × ${fiveWeekPercent}% = $${fiveWeekSavings.value.toFixed(2)}\n` +
  `Putting this aside each week means a fifth ${form.day || 'budget day'} in a month is already paid for.`)

// The weekly budget each week now, with the 5-Friday savings.
const total = computed(() => itemsTotal.value + fiveWeekSavings.value)

const setting = computed(() => usePage().props.settings?.[0])

// The settings in effect today (the latest one that has started).
const budgetSetting = computed(() => {
  const today = new Date().toISOString().split('T')[0]
  const changes = [...(setting.value?.setting_changes ?? [])].sort((a, b) => a.id - b.id)
  const started = changes.filter(change => !change.first_date_of_change || change.first_date_of_change <= today)
  return started.at(-1) ?? changes.at(-1) ?? null
})

// The first weekly budget's boxes, from the settings.
const firstFormValues = () => ({
  name: setting.value?.weekly_budget_name ?? '',
  // None picked: the bank account if there's only one (the plan uses
  // that too).
  account: setting.value?.weekly_budget_account || onlyDebitAccountName(),
  day: budgetSetting.value?.budget_day_of_week ?? '',
  saveForFive: Boolean(budgetSetting.value?.save_for_five_budget_months),
})

const form = useForm(isFirst
  ? firstFormValues()
  : props.weeklyBudget
  ? {
      name: props.weeklyBudget.name ?? '',
      account: props.weeklyBudget.account_taken_from || onlyDebitAccountName(),
      day: props.weeklyBudget.day_of_week,
      saveForFive: Boolean(props.weeklyBudget.save_for_five_budget_months),
    }
  : {
      // A draft: the first weekly budget's day (so it always has one),
      // the bank account if there's only one, saving for 5-Friday months.
      name: '',
      account: onlyDebitAccountName(),
      day: budgetSetting.value?.budget_day_of_week || 'Friday',
      saveForFive: true,
    })

const extraData = data => ({
  name: data.name,
  day_of_week: data.day,
  account_taken_from: data.account,
  save_for_five_budget_months: data.saveForFive,
})

// Saves a draft as a new weekly budget (once, however often it's asked
// for) and gives its id. Already saved: just its id.
let creating = null
function create() {
  if (props.weeklyBudget) return Promise.resolve(props.weeklyBudget.id)
  if (creating) return creating

  const before = new Set((usePage().props.weeklyBudgets ?? []).map(weeklyBudget => weeklyBudget.id))
  creating = new Promise((resolve, reject) => {
    form.transform(extraData).post('/weeklybudget', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: page => {
        const created = (page.props.weeklyBudgets ?? []).find(weeklyBudget => !before.has(weeklyBudget.id))
        if (!created) { creating = null; reject(new Error('The weekly budget was not saved.')); return }
        // No name typed: show the one it was given (e.g. "Weekly Budget 2").
        if (!form.name) form.name = created.name ?? ''
        resolve(created.id)
      },
      onError: () => { creating = null; reject(new Error('The weekly budget was not saved.')) },
    })
  })
  return creating
}

function save() {
  const options = { preserveScroll: true, preserveState: true }

  if (isFirst) {
    // No day yet: wait for the day to be picked.
    if (!form.day) return
    // Always on (a weekly budget with no items adds nothing to the plan).
    form.transform(data => ({
      use_budget: true,
      budget_day_of_week: data.day,
      weekly_budget_name: data.name,
      weekly_budget_account: data.account,
      save_for_five_budget_months: data.saveForFive,
    })).put(`/setting/${setting.value.id}/budget`, options)
  } else {
    if (!form.day) return
    // A draft: changing a box saves it. (Changed again while it's being
    // saved: update it once it's there.)
    if (!props.weeklyBudget) {
      if (creating) creating.then(update, () => {})
      else create().catch(() => {})
      return
    }
    update(props.weeklyBudget.id)
  }
}

// Saves an extra weekly budget's boxes (id: given, as a draft just saved
// may not be on the page yet).
function update(id) {
  // Name cleared: the server gives it a default name (e.g. "Weekly
  // Budget 2"), so show the saved name afterwards.
  form.transform(extraData).put(`/weeklybudget/${id}`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: page => {
      const saved = (page.props.weeklyBudgets ?? []).find(weeklyBudget => weeklyBudget.id === id)
      if (saved) form.name = saved.name ?? ''
    },
  })
}

// Asks first, then deletes the weekly budget and its items (taken out of the
// plan from this month on, except what's already paid). The first one: the
// next weekly budget takes its place, or it's left empty.
function deleteWeeklyBudget() {
  const name = form.name || DEFAULT_NAME
  const count = props.items.length
  const what = count ? ` and its ${count} item${count === 1 ? '' : 's'}` : ''
  if (!confirm(`Are you sure you would like to delete ${name}${what}?`)) return
  // The first one: the next weekly budget takes its place on the server, so
  // wait for it, then its boxes show what's on the settings now.
  if (isFirst) {
    router.delete(`/setting/${setting.value.id}/budget`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => Object.assign(form, firstFormValues()),
    })
    return
  }
  // Another one: gone straight away, with its items (back again if it isn't
  // deleted).
  router.delete(`/weeklybudget/${props.weeklyBudget.id}`, showNow(['weeklyBudgets', 'plannedBudgets'], pageProps => {
    pageProps.weeklyBudgets = (pageProps.weeklyBudgets ?? []).filter(item => item.id !== props.weeklyBudget.id)
    pageProps.plannedBudgets = (pageProps.plannedBudgets ?? []).filter(item => item.weekly_budget_id !== props.weeklyBudget.id)
  }, { preserveScroll: true, preserveState: true }))
}
</script>
