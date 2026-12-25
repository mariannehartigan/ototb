<template>
  <!-- One weekly budget in the Weekly section: its name and day, its items,
       then a line for adding another item to it.
       The first weekly budget (no weeklyBudget) is the one on the settings.
       An extra one can be deleted. -->
  <div class="weeklyBudgetGroup">
    <div class="weeklyBudgetOption">
      <input
        v-model="form.name"
        type="text"
        class="weeklyBudgetName"
        :placeholder="DEFAULT_NAME"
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
        Save for {{ fiveWeekName }} months
      </label>
      <button
        v-if="!isFirst"
        type="button"
        class="deleteIncomeButton"
        @click="deleteWeeklyBudget"
      >Delete</button>
    </div>

    <!-- No Day or From Account column: every item is on the budget's day,
         from its account. -->
    <div class="upcomingBudgetRow noDueColumn upcomingIncomeHeading">
      <div>Description</div>
      <div>Amount</div>
      <div>End Date (if known)</div>
      <div>Is tithe?</div>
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
        <div><input :value="fiveWeekSavings.toFixed(2)" readonly tabindex="-1"></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
      </div>
    </div>

    <!-- What this weekly budget comes to each week now. -->
    <div v-if="items.length" class="upcomingBudgetRow noDueColumn weeklyBudgetTotal">
      <div>Weekly total</div>
      <div>{{ total.toFixed(2) }}</div>
    </div>

    <AddBudget
      type="addNewBudget"
      frequency="weekly"
      :weekly-budget-id="weeklyBudget?.id ?? null"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import { onlyDebitAccountName } from '../Components/onlyDebitAccount.js'
import AddBudget from './AddBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'

const DEFAULT_NAME = 'Weekly Budget'

const props = defineProps({
  // An extra weekly budget; none for the first one (on the settings).
  weeklyBudget: Object,
  // Its weekly budget items.
  items: Array,
})

const isFirst = !props.weeklyBudget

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

const form = useForm(isFirst
  ? {
      name: setting.value?.weekly_budget_name ?? '',
      // None picked: the bank account if there's only one (the plan uses
      // that too).
      account: setting.value?.weekly_budget_account || onlyDebitAccountName(),
      day: budgetSetting.value?.budget_day_of_week ?? '',
      saveForFive: Boolean(budgetSetting.value?.save_for_five_budget_months),
    }
  : {
      name: props.weeklyBudget.name ?? '',
      account: props.weeklyBudget.account_taken_from || onlyDebitAccountName(),
      day: props.weeklyBudget.day_of_week,
      saveForFive: Boolean(props.weeklyBudget.save_for_five_budget_months),
    })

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
    // Name cleared: the server gives it a default name (e.g. "Weekly
    // Budget 2"), so show the saved name afterwards.
    form.transform(data => ({ name: data.name, day_of_week: data.day, account_taken_from: data.account, save_for_five_budget_months: data.saveForFive }))
      .put(`/weeklybudget/${props.weeklyBudget.id}`, {
        ...options,
        onSuccess: () => { form.name = props.weeklyBudget.name ?? '' },
      })
  }
}

// Asks first, then deletes the weekly budget and its items.
function deleteWeeklyBudget() {
  const name = form.name || DEFAULT_NAME
  const count = props.items.length
  const what = count ? ` and its ${count} item${count === 1 ? '' : 's'}` : ''
  if (!confirm(`Delete ${name}${what}? It's taken out of the plan from this month on, except what's already paid.`)) return
  router.delete(`/weeklybudget/${props.weeklyBudget.id}`, { preserveScroll: true, preserveState: true })
}
</script>
