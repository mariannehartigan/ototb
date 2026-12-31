<template>
  <!-- "Add an account" (the big + on the Accounts tab): the kinds of asset
       and liability to pick from. A bank account or other investment is
       added as a bank account (under Bank Accounts); a credit card, line
       of credit, loan or other liability as a credit account (under Credit
       Cards, etc.): its name and balance boxes appear under the kinds. A
       mortgage has more to fill in: picked, the window closes and the
       Mortgage list's add row opens (emits 'mortgage'). Esc, × or a click
       outside: closed. -->
  <Teleport to="body">
    <div class="addAccountOverlay" @mousedown.self="emit('close')">
      <div class="addAccountWindow" role="dialog" aria-modal="true" aria-labelledby="addAccountTitle">
        <div class="addAccountHead">
          <h2 id="addAccountTitle" class="addAccountTitle">Add an account</h2>
          <button type="button" class="addAccountClose" title="Close" aria-label="Close" @click="emit('close')">&times;</button>
        </div>

        <div class="addAccountKinds">
          <div v-for="column in columns" :key="column.heading" class="addAccountColumn" role="group" :aria-label="column.heading">
            <h3 class="addAccountColumnHeading">{{ column.heading }}</h3>
            <button
              v-for="kind in column.kinds"
              :key="kind.id"
              type="button"
              class="addAccountKind"
              :class="{ picked: picked?.id === kind.id }"
              :aria-pressed="picked?.id === kind.id"
              @click="pick(kind)"
            >{{ kind.label }}</button>
          </div>
        </div>

        <div v-if="picked" class="addAccountFormArea">
          <h3 class="addAccountFormHeading">New {{ picked.label.toLowerCase() }}</h3>
          <AddAccountForm
            :key="picked.id"
            :type="picked.type"
            name-label="Name"
            :placeholder="picked.placeholder"
            :kind="picked.id"
            :fields="picked.fields ?? []"
            :payment-needed="picked.paymentNeeded ?? false"
            @added="emit('close')"
          />
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref } from 'vue'
import AddAccountForm from './AddAccountForm.vue'

const emit = defineEmits(['close', 'mortgage'])

// Each kind: id, as AccountController keeps it; type, the list it goes
// under; fields, its boxes besides name and balance (AddAccountForm.vue).
const columns = [
  { heading: 'Asset', kinds: [
    { id: 'bank', label: 'Bank Account', type: 'debit', placeholder: 'e.g. Chequing' },
    { id: 'mortgage', label: 'Mortgage', type: 'mortgage' },
    { id: 'investment', label: 'Other investment', type: 'debit', placeholder: 'e.g. RRSP', fields: ['interest_rate'] },
  ] },
  { heading: 'Liability', kinds: [
    { id: 'credit_card', label: 'Credit Card', type: 'credit', placeholder: 'e.g. Visa', fields: ['interest_rate'] },
    { id: 'line_of_credit', label: 'Line of Credit', type: 'credit', placeholder: 'e.g. Line of credit', fields: ['interest_rate'] },
    { id: 'car_loan', label: 'Car loan', type: 'credit', placeholder: 'e.g. Car loan', fields: ['interest_rate', 'monthly_payment', 'end'], paymentNeeded: true },
    { id: 'personal_loan', label: 'Personal loan', type: 'credit', placeholder: 'e.g. Personal loan', fields: ['interest_rate', 'monthly_payment'] },
    { id: 'student_loan', label: 'Student loan', type: 'credit', placeholder: 'e.g. Student loan', fields: ['interest_rate', 'monthly_payment', 'end'], paymentNeeded: true },
    { id: 'other', label: 'Other', type: 'credit', placeholder: 'e.g. Owed to family', fields: ['interest_rate', 'monthly_payment'] },
  ] },
]

const picked = ref(null)
function pick(kind) {
  if (kind.type === 'mortgage') emit('mortgage')
  else picked.value = kind
}
</script>

<style>
.addAccountOverlay {
  position: fixed;
  inset: 0;
  z-index: 100;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: rgba(0, 0, 0, 0.25);
}

.addAccountWindow {
  width: min(36rem, 94vw);
  max-height: 94vh;
  overflow-y: auto;
  box-sizing: border-box;
  padding: 1.4rem 1.8rem 1.6rem;
  background-color: #ffffff;
  border-radius: 0.6rem;
  box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.25);
  color: var(--theme-900);
}

.addAccountHead {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.1rem;
}

.addAccountTitle {
  font-size: 1.25em;
  font-weight: bold;
}

.addAccountClose {
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  font-size: 1.5em;
  line-height: 1;
  color: #757575;
}

.addAccountClose:hover {
  color: var(--theme-900);
  background-color: var(--theme-50);
}

.addAccountKinds {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.4rem;
}

.addAccountColumn {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.addAccountColumnHeading {
  margin-bottom: 0.2rem;
  padding-bottom: 0.3rem;
  border-bottom: 2px solid var(--theme-200);
  font-weight: bold;
  color: var(--theme-800);
}

.addAccountKind {
  padding: 0.45rem 0.8rem;
  text-align: left;
  border: 1px solid var(--theme-200);
  border-radius: 0.35rem;
  background-color: #ffffff;
  color: var(--theme-900);
  transition: background-color 0.12s, border-color 0.12s;
}

.addAccountKind:hover,
.addAccountKind:focus-visible {
  background-color: var(--theme-50);
  border-color: var(--theme-400);
}

.addAccountKind.picked {
  color: #ffffff;
  background-color: var(--theme-700);
  border-color: var(--theme-700);
}

.addAccountFormArea {
  margin-top: 1.4rem;
  padding-top: 1rem;
  border-top: 1px solid #eeeeee;
}

.addAccountFormHeading {
  margin-bottom: 0.6rem;
  font-weight: bold;
  color: var(--theme-800);
}

/* Its boxes two to a line (name and balance first), then Add at the right
   with any message beside it. */
.addAccountFormArea .assetRow.addIncomeCard {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 0.9rem 1rem;
  align-items: end;
  margin: 0;
  padding: 1rem;
}

.addAccountFormArea .assetRow.addIncomeCard input {
  width: 100%;
  box-sizing: border-box;
}

.addAccountFormArea .assetRow.addIncomeCard .moneyBox {
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.addAccountFormArea .addIncomeLabel {
  white-space: nowrap;
}

.addAccountOptional {
  font-size: 0.85em;
  color: #9e9e9e;
}

.addAccountFormArea .assetRow.addIncomeCard .assetAddCol {
  grid-column: 1 / -1;
  justify-self: stretch;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.8rem;
}

.addAccountFormArea .addIncomeCard .assetAddCol .addIncomeError {
  position: static;
  white-space: normal;
}

/* (The end date box looking like the others.) */
.addAccountFormArea .assetRow.addIncomeCard input[type=date] {
  font: inherit;
  color: inherit;
  height: 2.03rem;
  padding: 0 0.4rem;
  background-color: #ffffff;
  border: 1px solid var(--theme-200);
  border-radius: 0.3vw;
}
</style>
