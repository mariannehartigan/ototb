<template>
  <div class="incomePage">
    <h2 class="addIncomeTitle">Settings</h2>

    <form v-if="setting" class="splitExpenses" @change="update" @submit.prevent="update">
      <label>
        <input v-model="form.tithe" type="checkbox" />
        Tithe
      </label>
      <p class="hint">
        Adds a Tithe expense of 10% to each income marked tithe.
      </p>

      <label>
        <input v-model="form.split_expenses" type="checkbox" />
        Split expenses across incomes
      </label>
      <p class="hint">
        Splits expenses into smaller pieces on earlier incomes so the Remaining on each income evens out.
      </p>

      <label v-if="form.split_expenses" class="minimum">
        Minimum split amount (optional)
        <input
          v-model="form.split_expenses_minimum"
          type="number"
          min="0"
          step="0.01"
          placeholder="e.g. 5.00"
        />
      </label>
      <div v-if="form.errors.split_expenses_minimum" class="error">
        {{ form.errors.split_expenses_minimum }}
      </div>

      <div class="settingLine">
        <label>
          <input v-model="form.show_mortgage" type="checkbox" />
          Show Mortgage tab
        </label>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const setting = computed(() => usePage().props.settings?.[0])

// 0 is stored when there is no minimum; show it as blank.
const minimum = Number(setting.value?.split_expenses_minimum ?? 0)

const form = useForm({
  tithe: Boolean(setting.value?.tithe),
  split_expenses: Boolean(setting.value?.split_expenses),
  split_expenses_minimum: minimum > 0 ? minimum : '',
  show_mortgage: Boolean(setting.value?.show_mortgage),
})

// Show or hide the Mortgage tab straight away, without waiting for the
// server (which saves it too).
watch(() => form.show_mortgage, value => {
  if (setting.value) setting.value.show_mortgage = value
})

const update = () => {
  form
    .transform((data) => ({
      ...data,
      split_expenses_minimum: data.split_expenses_minimum === '' ? null : data.split_expenses_minimum,
    }))
    .put(`/setting/${setting.value.id}`, { preserveScroll: true })
}
</script>

<style scoped>
.splitExpenses {
  margin-top: 1rem;
}

.hint {
  font-size: 0.85em;
  opacity: 0.75;
  margin: 0.25rem 0 0.5rem;
}

.minimum input {
  margin-left: 0.5rem;
  width: 7rem;
}

.settingLine {
  margin-top: 0.75rem;
}

.error {
  color: #c0392b;
  font-size: 0.85em;
}
</style>
