<template>
  <!-- Adding a bank or credit account (the + by its section's heading on the
       Accounts tab): its name and balance, with a label over each.
       data-enter-form: Enter in a box presses Add (see enterKey.js). -->
  <div class="assetRow addIncomeCard" data-enter-form>
    <div>
      <label class="addIncomeLabel" :for="`addAccountName-${type}`">{{ nameLabel }}</label>
      <input :id="`addAccountName-${type}`" ref="nameBox" type="text" v-model="form.description" :placeholder="placeholder">
    </div>
    <div>
      <label class="addIncomeLabel">Balance</label>
      <MoneyInput type="text" v-model="form.amount" placeholder="0.00" />
    </div>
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
})
const emit = defineEmits(['added'])

// Ready to type in.
const nameBox = ref(null)
onMounted(() => nameBox.value?.focus())

const form = useForm({ type: props.type, description: '', amount: '' })
const formError = ref('')

function addAccount() {
  if (!form.description.trim()) {
    formError.value = 'Enter the account name.'
    return
  }
  if (form.amount !== '' && isNaN(Number(form.amount))) {
    formError.value = 'The balance must be a number.'
    return
  }
  formError.value = ''

  form.post('/account', {
    preserveScroll: true, preserveState: true,
    onSuccess: () => {
      form.reset('description', 'amount')
      emit('added')
    },
  })
}
</script>
