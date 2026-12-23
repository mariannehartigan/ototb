import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

// When a weekly budget item is due, e.g. "Fridays": the budget day from the
// settings in effect today (set at the top of the Budget tab).
export function useBudgetDayLabel() {
  return computed(() => {
    const today = new Date().toISOString().split('T')[0]
    const changes = [...(usePage().props.settings?.[0]?.setting_changes ?? [])].sort((a, b) => a.id - b.id)
    const started = changes.filter(change => !change.first_date_of_change || change.first_date_of_change <= today)
    const day = (started.at(-1) ?? changes.at(-1))?.budget_day_of_week

    return day ? day + 's' : 'each budget day'
  })
}
