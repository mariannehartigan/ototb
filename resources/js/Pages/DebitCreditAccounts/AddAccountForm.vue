<template>
  <!-- Adding a bank or credit account (the + under its list on the Accounts
       tab, or a kind picked in "Add an account"): its name and balance, with
       a label over each, and whatever else that kind has (fields: an
       interest rate, a monthly payment, when it ends: an end date or the
       months left). data-enter-form: Enter in a box presses Add (see
       enterKey.js). -->
  <div class="assetRow addIncomeCard" data-enter-form>
    <!-- (Under a list: an × at its top right closes it.) -->
    <button v-if="closable" type="button" class="addCardClose" title="Close" aria-label="Close" @click="emit('close')"><svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="M3.5 3.5l9 9M12.5 3.5l-9 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg></button>
    <div>
      <label class="addIncomeLabel" :for="`addAccountName-${type}`">{{ nameLabel }}</label>
      <input :id="`addAccountName-${type}`" ref="nameBox" type="text" v-model="form.description" :placeholder="placeholder">
    </div>
    <div>
      <label class="addIncomeLabel">Balance</label>
      <MoneyInput type="text" v-model="form.amount" placeholder="0.00" />
    </div>
    <div v-if="has('interest_rate')" class="addAccountExtra">
      <label class="addIncomeLabel" :for="`addAccountRate-${type}`">Interest rate (%) <span class="addAccountOptional">optional</span></label>
      <input :id="`addAccountRate-${type}`" v-model="form.interest_rate" type="text" inputmode="decimal" placeholder="e.g. 6.5">
    </div>
    <div v-if="has('monthly_payment')" class="addAccountExtra">
      <label class="addIncomeLabel">Monthly payment <span v-if="!paymentNeeded" class="addAccountOptional">optional</span></label>
      <MoneyInput type="text" v-model="form.monthly_payment" placeholder="0.00" />
    </div>
    <template v-if="has('end')">
      <div class="addAccountExtra">
        <label class="addIncomeLabel" :for="`addAccountEnd-${type}`">End date <span class="addAccountOptional">optional</span></label>
        <input :id="`addAccountEnd-${type}`" v-model="form.end_date" type="date" @input="form.months_remaining = ''">
      </div>
      <div class="addAccountExtra">
        <label class="addIncomeLabel" :for="`addAccountMonths-${type}`">or Months remaining <span class="addAccountOptional">optional</span></label>
        <input :id="`addAccountMonths-${type}`" v-model="form.months_remaining" type="text" inputmode="numeric" placeholder="e.g. 36" @input="form.end_date = ''">
      </div>
    </template>
    <div></div>
    <div class="assetAddCol">
      <div v-if="formError" class="addIncomeError">{{ formError }}</div>
      <button type="button" class="addIncomeButton" data-enter-button :disabled="form.processing" @click="addAccount">Add</button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  // 'debit' or 'credit'
  type: { type: String, required: true },
  // The label over the name, and an example in it.
  nameLabel: { type: String, default: 'Name' },
  placeholder: { type: String, default: '' },
  // What kind it is (bank, car_loan..., as AccountController keeps them),
  // or none (the + under a list).
  kind: { type: String, default: null },
  // Its other boxes: 'interest_rate', 'monthly_payment', 'end'.
  fields: { type: Array, default: () => [] },
  // The monthly payment has to be filled in (a car or student loan).
  paymentNeeded: { type: Boolean, default: false },
  // An × at its top right (emits 'close').
  closable: { type: Boolean, default: false },
})
const emit = defineEmits(['added', 'close'])
const has = field => props.fields.includes(field)

// Ready to type in.
const nameBox = ref(null)
onMounted(() => nameBox.value?.focus())

const form = useForm({
  type: props.type, kind: props.kind, description: '', amount: '',
  interest_rate: '', monthly_payment: '', end_date: '', months_remaining: '',
})
const formError = ref('')

const isNumber = value => value === '' || value === null || !isNaN(Number(value))

function addAccount() {
  if (!form.description.trim()) return (formError.value = 'Enter the account name.')
  if (!isNumber(form.amount)) return (formError.value = 'The balance must be a number.')
  if (!isNumber(form.interest_rate)) return (formError.value = 'The interest rate must be a number.')
  if (props.paymentNeeded && String(form.monthly_payment ?? '').trim() === '') return (formError.value = 'Enter the monthly payment.')
  if (!isNumber(form.monthly_payment)) return (formError.value = 'The monthly payment must be a number.')
  if (form.months_remaining !== '' && !/^\d+$/.test(String(form.months_remaining).trim())) return (formError.value = 'The months remaining must be a whole number.')
  formError.value = ''

  // (Only what this kind has; blanks as nothing.)
  form.transform(data => {
    const sent = { type: data.type, description: data.description, amount: data.amount }
    if (props.kind) sent.kind = props.kind
    const blankless = value => (String(value ?? '').trim() === '' ? null : String(value).trim())
    if (has('interest_rate')) sent.interest_rate = blankless(data.interest_rate)
    if (has('monthly_payment')) sent.monthly_payment = blankless(data.monthly_payment)
    if (has('end')) {
      sent.end_date = blankless(data.end_date)
      sent.months_remaining = blankless(data.months_remaining)
    }
    return sent
  }).post('/account', {
    preserveScroll: true, preserveState: true,
    onSuccess: () => {
      form.reset()
      emit('added')
    },
    onError: errors => { formError.value = Object.values(errors)[0] ?? 'It could not be added.' },
  })
}
</script>
