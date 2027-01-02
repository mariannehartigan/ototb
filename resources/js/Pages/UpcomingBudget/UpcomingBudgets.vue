<template>
  <!-- One section per frequency: its budget items, then a line for adding
       another. Two columns: Weekly at the top of the left, Monthly at the top
       of the right, and the rest under whichever is shorter (see columns). -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Budget</h2>

    <div class="budgetColumns">
    <div v-for="(column, index) in columns" :key="index" class="budgetColumn">
    <section
      v-for="section in column"
      :key="section.frequency"
      class="budgetSection"
    >
      <h3 class="budgetSectionTitle">
        {{ section.title }}
        <!-- Opened while empty: it can be closed again. -->
        <button
          v-if="isEmpty(section) && opened.has(section.frequency)"
          type="button"
          class="futureChangeToggle budgetSectionCancel"
          @click="opened.delete(section.frequency)"
        >Cancel</button>
      </h3>

      <!-- Nothing in this section yet: just a way to start one. -->
      <button
        v-if="!isShown(section)"
        type="button"
        class="futureChangeToggle"
        @click="opened.add(section.frequency)"
      >+ Add a {{ section.addLabel }} budget</button>

      <!-- Weekly: each weekly budget (the first one, then any extra ones)
           with its items, then a way to add another weekly budget. -->
      <template v-else-if="section.frequency === 'weekly'">
        <WeeklyBudgetGroup :items="weeklyItems(null)" />
        <!-- The extra ones, then a draft if one is open. -->
        <WeeklyBudgetGroup
          v-for="entry in weeklyBudgetEntries"
          :key="entry.key"
          :weekly-budget="entry.weeklyBudget"
          :items="entry.weeklyBudget ? weeklyItems(entry.weeklyBudget.id) : []"
          :draft="entry.draft"
          @cancel="closeDraft"
        />
        <!-- Opens a draft weekly budget: its boxes and an add line. -->
        <button
          v-if="!draftOpen"
          type="button"
          class="addIncomeButton addWeeklyBudgetButton"
          @click="openDraft"
        >+ Add another weekly budget</button>
      </template>

      <template v-else>
        <div class="upcomingBudgetRow upcomingIncomeHeading">
          <div>Description</div>
          <div>Amount</div>
          <div :title="section.dueTitle ?? section.dueLabel">{{ section.dueLabel }}</div>
          <div title="From account">From</div>
          <div :title="section.frequency === 'onetime' ? null : 'End date (if known)'">{{ section.frequency === 'onetime' ? '' : 'End date' }}</div>
          <div title="Is tithe?">Tithe</div>
          <div>Notes</div>
          <div></div>
        </div>

        <UpcomingBudgetReadUpdate
          v-for="plannedBudget in budgetsBySection[section.frequency]"
          :key="plannedBudget.id"
          :plannedBudget="plannedBudget"
          :details="plannedBudget.planned_budget_details"
          :frequency="section.frequency"
        />

        <!-- Line for adding a budget item to this section. -->
        <AddBudget type="addNewBudget" :frequency="section.frequency" />
      </template>
    </section>
    </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddBudget from './AddBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'
import WeeklyBudgetGroup from './WeeklyBudgetGroup.vue'

// The sections, in order, with the heading over each one's due column.
const sections = [
  { frequency: 'weekly', title: 'Weekly', addLabel: 'weekly', dueLabel: 'Day' },
  { frequency: 'monthly', title: 'Monthly', addLabel: 'monthly', dueLabel: 'Day', dueTitle: 'Day of month' },
  { frequency: 'quarterly', title: 'Quarterly', addLabel: 'quarterly', dueLabel: 'Due date', dueTitle: 'A recent due date' },
  { frequency: 'yearly', title: 'Yearly', addLabel: 'yearly', dueLabel: 'Due date' },
  { frequency: 'onetime', title: 'One-time', addLabel: 'one-time', dueLabel: 'Date' },
]

// The extra weekly budgets (the first one is on the settings).
const weeklyBudgets = computed(() => usePage().props.weeklyBudgets ?? [])

// "+ Add another weekly budget" opens a draft (WeeklyBudgetGroup draft),
// saved as soon as one of its boxes is changed or an item is added. The
// weekly budget it makes then takes the draft's place (the same key), so
// what's typed and where the cursor is stay as they are.
const draftOpen = ref(false)
// The extra weekly budgets there were when the draft was opened; a new one
// since then is the draft's.
const idsBeforeDraft = ref(null)
// Each draft's own key (a new box each time), kept by the weekly budget it
// makes.
let draftCount = 0
const draftKey = ref('draft-0')
const draftKeys = reactive({})

function openDraft() {
  idsBeforeDraft.value = new Set(weeklyBudgets.value.map(weeklyBudget => weeklyBudget.id))
  draftKey.value = `draft-${++draftCount}`
  draftOpen.value = true
}

function closeDraft() {
  draftOpen.value = false
  idsBeforeDraft.value = null
}

const draftsWeeklyBudget = computed(() => idsBeforeDraft.value
  ? weeklyBudgets.value.find(weeklyBudget => !idsBeforeDraft.value.has(weeklyBudget.id)) ?? null
  : null)

// Saved: the draft is done (deleting it later doesn't bring the draft back).
watch(draftsWeeklyBudget, weeklyBudget => {
  if (!weeklyBudget) return
  draftKeys[weeklyBudget.id] = draftKey.value
  draftOpen.value = false
})

const weeklyBudgetEntries = computed(() => [
  ...weeklyBudgets.value.map(weeklyBudget => ({
    key: weeklyBudget === draftsWeeklyBudget.value ? draftKey.value : (draftKeys[weeklyBudget.id] ?? weeklyBudget.id),
    weeklyBudget,
    draft: false,
  })),
  ...(draftOpen.value && !draftsWeeklyBudget.value ? [{ key: draftKey.value, weeklyBudget: null, draft: true }] : []),
])

const today = () => new Date().toISOString().split('T')[0]

// An item's frequency now (from the details in effect today), which decides
// its section.
function frequencyNow(budget) {
  const details = [...(budget.planned_budget_details ?? [])]
    .sort((a, b) => (a.first_date_of_change ?? '').localeCompare(b.first_date_of_change ?? ''))
  const started = details.filter(detail => !detail.first_date_of_change || detail.first_date_of_change <= today())
  return (started.at(-1) ?? details[0])?.frequency
}

// Budget items by section, in the order they were added within each.
const budgetsBySection = computed(() => {
  const groups = Object.fromEntries(sections.map(section => [section.frequency, []]))
  for (const budget of usePage().props.plannedBudgets ?? []) {
    groups[frequencyNow(budget)]?.push(budget)
  }
  return groups
})

// Sections with nothing in them show just "+ Add a ... budget" until it's
// clicked (these are the ones clicked open).
const opened = reactive(new Set())

function isEmpty(section) {
  if (section.frequency === 'weekly') {
    return !budgetsBySection.value.weekly.length && !weeklyBudgets.value.length
  }
  return !(budgetsBySection.value[section.frequency] ?? []).length
}

function isShown(section) {
  return !isEmpty(section) || opened.has(section.frequency)
}

// Roughly how many lines a section takes up: its title, heading and add line,
// plus a line for each item and each of its future changes. Weekly has a
// heading and an add line for each weekly budget too.
function lines(items) {
  return items.reduce((total, budget) =>
    total + Math.max(1, (budget.planned_budget_details ?? []).filter(detail => !detail.revert_of_detail_id).length), 0)
}

function sectionLength(section) {
  if (!isShown(section)) {
    return 2
  }
  if (section.frequency === 'weekly') {
    const groups = 1 + weeklyBudgets.value.length
    return 3 + groups * 3 + lines(budgetsBySection.value.weekly)
  }
  return 3 + lines(budgetsBySection.value[section.frequency] ?? [])
}

// The two columns: Weekly at the top of the left one and Monthly at the top
// of the right one; then Quarterly, Yearly and One-time, in that order, each
// under whichever column is shorter so far.
const columns = computed(() => {
  const columns = [[sections[0]], [sections[1]]]
  const lengths = [sectionLength(sections[0]), sectionLength(sections[1])]
  for (const section of sections.slice(2)) {
    const shorter = lengths[1] < lengths[0] ? 1 : 0
    columns[shorter].push(section)
    lengths[shorter] += sectionLength(section)
  }
  return columns
})

// One weekly budget's items (null: the first weekly budget's).
function weeklyItems(weeklyBudgetId) {
  return budgetsBySection.value.weekly.filter(budget => (budget.weekly_budget_id ?? null) === weeklyBudgetId)
}
</script>
