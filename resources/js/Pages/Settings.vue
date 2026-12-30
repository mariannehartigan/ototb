<template>
  <!-- The account's settings, in the dropdown under the cog on its tab
       (see AccountTabs.vue). Each change saves straight away, but for
       ticking "Split expenses across incomes" and its minimum: those wait
       for Apply split (or Enter in the minimum), as saving them plans again. -->
  <div class="settingsMenu">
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

    <!-- (novalidate: the minimum's arrows go by whole dollars, step 1, but
         it can be any amount, e.g. 5.50.) -->
    <form v-if="setting" class="splitExpenses" novalidate @change="changed" @submit.prevent="apply">
      <!-- Ticked: Malachi 3:10, then Matthew 23:23, in a box to the right of
           the menu. -->
      <div class="titheLine">
        <label>
          <input v-model="form.tithe" type="checkbox" />
          Tithe
        </label>
        <blockquote v-if="form.tithe" class="titheQuote">
          <p>“Bring the whole tithe into the storehouse, that there may be food in my house. Test me in this,” says the Lord Almighty, “and see if I will not throw open the floodgates of heaven and pour out so much blessing that there will not be room enough to store it.”</p>
          <cite>Malachi 3:10</cite>
          <p class="titheQuoteNext">“Woe to you, teachers of the law and Pharisees, you hypocrites! You give a tenth of your spices—mint, dill and cumin. But you have neglected the more important matters of the law—justice, mercy and faithfulness. You should have practiced the latter, without neglecting the former.”</p>
          <cite>Matthew 23:23</cite>
        </blockquote>
      </div>
      <div v-if="form.tithe" class="titheFrom">
        <label>
          <input v-model="form.tithe_all_incomes" type="radio" :value="true" />
          from all incomes
        </label>
        <label>
          <input v-model="form.tithe_all_incomes" type="radio" :value="false" />
          from selected incomes
        </label>
      </div>
      <p class="hint">
        Adds a tithe of 10% to {{ form.tithe_all_incomes ? 'each income' : 'each income marked tithe in Income on the Data tab' }}.
      </p>

      <label>
        <input v-model="form.split_expenses" type="checkbox" data-split />
        Split expenses across incomes
      </label>
      <p class="hint">
        Splits expenses into smaller pieces on earlier incomes so the Remaining on each income evens out.
      </p>

      <label v-if="form.split_expenses" class="minimum">
        Minimum split amount (optional)
        <input
          v-model="form.split_expenses_minimum" v-money
          data-split
          type="number"
          min="0"
          step="1"
          placeholder="e.g. 5.00"
        />
      </label>
      <div v-if="form.errors.split_expenses_minimum" class="error">
        {{ form.errors.split_expenses_minimum }}
      </div>

      <!-- Until it's applied, the plan stays as it is. -->
      <div v-if="splitPending" class="splitApply">
        <button type="submit" class="addIncomeButton" :disabled="form.processing">Apply split</button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const setting = computed(() => usePage().props.settings?.[0])
const accountName = computed(() => usePage().props.activeAccount?.description ?? 'this account')

// 0 is stored when there is no minimum; shown as 0.00.
const minimum = Number(setting.value?.split_expenses_minimum ?? 0)

const form = useForm({
  tithe: Boolean(setting.value?.tithe),
  tithe_all_incomes: Boolean(setting.value?.tithe_all_incomes),
  split_expenses: Boolean(setting.value?.split_expenses),
  split_expenses_minimum: minimum.toFixed(2),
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

// "Split expenses across incomes" and its minimum as saved (0 or blank:
// no minimum).
const minimumOf = value => (value === '' || value == null ? 0 : Number(value))
const savedSplit = computed(() => ({
  on: Boolean(setting.value?.split_expenses),
  minimum: Number(setting.value?.split_expenses_minimum ?? 0),
}))

// Changed here but not applied yet.
const splitPending = computed(() => form.split_expenses !== savedSplit.value.on
  || (form.split_expenses && minimumOf(form.split_expenses_minimum) !== savedSplit.value.minimum))

// Unticking "Split expenses across incomes" (when it's on) saves straight
// away and closes the dropdown (once it's sent to be saved; see
// AccountTabs.vue).
const emit = defineEmits(['close'])

// Saves the settings: with what's ticked and typed for splitting if it's
// being applied, or else as they were saved (so Tithe saves on its own).
function save(withSplit) {
  form
    .transform((data) => ({
      ...data,
      split_expenses: withSplit ? data.split_expenses : savedSplit.value.on,
      split_expenses_minimum: withSplit
        ? (data.split_expenses_minimum === '' ? null : data.split_expenses_minimum)
        : (savedSplit.value.minimum > 0 ? savedSplit.value.minimum : null),
    }))
    .put(`/setting/${setting.value.id}`, {
      preserveScroll: true,
      // Keep the dropdown open (and what's typed) while it saves.
      preserveState: true,
    })
}

function changed(event) {
  if (!event.target.hasAttribute('data-split')) {
    save(false)
    return
  }
  // Unticked when it's on: saved now. (Ticked, or the minimum: Apply.)
  if (!form.split_expenses && savedSplit.value.on) {
    save(true)
    emit('close')
  }
}

function apply() {
  if (!splitPending.value) return
  // (No minimum, or left blank: 0.00.)
  if (minimumOf(form.split_expenses_minimum) === 0) form.split_expenses_minimum = '0.00'
  save(true)
}
</script>

<style scoped>
.renameAccount {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.renameAccount input {
  padding: 0.3rem 0.4rem;
  border: 1px solid var(--theme-200);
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

/* The verse, to the right of the menu, level with Tithe. */
.titheLine {
  position: relative;
}

.titheQuote {
  position: absolute;
  top: -0.6rem;
  left: calc(100% + 1.75rem);
  width: 20rem;
  padding: 0.8rem 1rem;
  font-style: italic;
  line-height: 1.45;
  color: var(--theme-900);
  background-color: #ffffff;
  border: 1px solid var(--theme-200);
  border-left: 0.25rem solid var(--theme-600);
  border-radius: 0.4rem;
  box-shadow: 0 0.3rem 1rem rgba(0, 0, 0, 0.12);
}

.titheQuote .titheQuoteNext {
  margin-top: 0.9rem;
}

.titheQuote cite {
  display: block;
  margin-top: 0.4rem;
  font-style: normal;
  font-weight: bold;
  text-align: right;
  color: var(--theme-800);
}

.splitApply {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.6rem;
  margin-top: 0.5rem;
}

.minimum input {
  margin-left: 0.2rem;
  width: 7rem;
}

.error {
  color: #c0392b;
  font-size: 0.85em;
}
</style>
