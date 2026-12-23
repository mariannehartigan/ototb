<template>
  <!-- The account's settings, in the dropdown under the cog on its tab
       (see AccountTabs.vue). Each change saves straight away. -->
  <div class="settingsMenu">
    <div class="settingsMenuTitle">Settings for {{ accountName }}</div>

    <!-- Saved on Enter, or on leaving the box. -->
    <form class="renameAccount" @submit.prevent="rename">
      <label for="renameAccount">Rename this account</label>
      <input
        id="renameAccount"
        v-model="nameForm.description"
        type="text"
        maxlength="255"
        @change="rename"
      />
      <div v-if="nameForm.errors.description" class="error">{{ nameForm.errors.description }}</div>
    </form>

    <form v-if="setting" class="splitExpenses" @change="update" @submit.prevent="update">
      <label>
        <input v-model="form.tithe" type="checkbox" />
        Tithe
      </label>
      <div v-if="form.tithe" class="titheFrom">
        <label>
          <input v-model="form.tithe_all_incomes" type="radio" :value="true" />
          Tithe from all incomes
        </label>
        <label>
          <input v-model="form.tithe_all_incomes" type="radio" :value="false" />
          Tithe from selected incomes
        </label>
      </div>
      <p class="hint">
        Adds a Tithe expense of 10% to {{ form.tithe_all_incomes ? 'each income' : 'each income marked tithe on the Income tab' }}.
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
          Mortgage
        </label>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const setting = computed(() => usePage().props.settings?.[0])
const accountName = computed(() => usePage().props.activeAccount?.description ?? 'this account')

// 0 is stored when there is no minimum; show it as blank.
const minimum = Number(setting.value?.split_expenses_minimum ?? 0)

const form = useForm({
  tithe: Boolean(setting.value?.tithe),
  tithe_all_incomes: Boolean(setting.value?.tithe_all_incomes),
  split_expenses: Boolean(setting.value?.split_expenses),
  split_expenses_minimum: minimum > 0 ? minimum : '',
  show_mortgage: Boolean(setting.value?.show_mortgage),
})

// Show or hide the Mortgage tab straight away, without waiting for the
// server (which saves it too).
watch(() => form.show_mortgage, value => {
  if (setting.value) setting.value.show_mortgage = value
})

// Turning Tithe on starts at "Tithe from all incomes". (The checkbox's change
// saves the form after this has run.)
watch(() => form.tithe, on => {
  if (on) form.tithe_all_incomes = true
}, { flush: 'sync' })

const nameForm = useForm({ description: accountName.value })

function rename() {
  const name = nameForm.description.trim()
  if (name === accountName.value) return
  nameForm.put('/activeaccount/name', {
    preserveScroll: true,
    // Keep the dropdown open while it saves.
    preserveState: true,
  })
}

const update = () => {
  form
    .transform((data) => ({
      ...data,
      split_expenses_minimum: data.split_expenses_minimum === '' ? null : data.split_expenses_minimum,
    }))
    .put(`/setting/${setting.value.id}`, {
      preserveScroll: true,
      // Keep the dropdown open (and what's typed) while it saves.
      preserveState: true,
    })
}
</script>

<style scoped>
.settingsMenuTitle {
  font-weight: bold;
  color: #33691E;
}

.renameAccount {
  margin-top: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.renameAccount input {
  padding: 0.3rem 0.4rem;
  border: 1px solid #C5E1A5;
  border-radius: 0.3rem;
}

.splitExpenses {
  margin-top: 0.75rem;
}

.splitExpenses label {
  display: flex;
  align-items: center;
  gap: 0.4vw;
  cursor: pointer;
}

.hint {
  font-size: 0.85em;
  opacity: 0.75;
  margin: 0.25rem 0 0.5rem;
}

.titheFrom {
  margin: 0.25rem 0 0 1.4rem;
}

.minimum input {
  margin-left: 0.2rem;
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
