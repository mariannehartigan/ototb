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
    }
  : {
      name: props.weeklyBudget.name ?? '',
      account: props.weeklyBudget.account_taken_from || onlyDebitAccountName(),
      day: props.weeklyBudget.day_of_week,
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
    })).put(`/setting/${setting.value.id}/budget`, options)
  } else {
    if (!form.day) return
    // Name cleared: the server gives it a default name (e.g. "Weekly
    // Budget 2"), so show the saved name afterwards.
    form.transform(data => ({ name: data.name, day_of_week: data.day, account_taken_from: data.account }))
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
