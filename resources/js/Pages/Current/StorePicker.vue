<template>
  <!-- Reconcile Expense's Store: type a store's name (a new one is added
       when the expense is saved), or pick one from the list, the most picked
       first. ✎ beside a store renames it; renamed the same as another store,
       the two become one. -->
  <div ref="box" class="storePicker" @focusout="closeIfLeft">
    <div class="storePickerField">
      <input
        ref="field"
        :value="modelValue"
        type="text"
        class="storePickerInput"
        maxlength="100"
        autocomplete="off"
        @input="typed($event.target.value)"
        @focus="open = true"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter="chooseHighlighted"
        @keydown.esc="open = false"
      />
      <button type="button" class="storePickerArrow" tabindex="-1" title="Show the stores" @mousedown.prevent="toggle">▾</button>
    </div>

    <div v-if="open && (shown.length || isNew)" class="storePickerList">
      <div v-if="isNew" class="storePickerNew">New store: {{ cleaned(modelValue) }}</div>
      <div
        v-for="(store, s) in shown"
        :key="store.id"
        class="storePickerItem"
        :class="{ highlighted: s === highlighted }"
      >
        <template v-if="editing === store.id">
          <input
            ref="editField"
            v-model="newName"
            type="text"
            class="storePickerEdit"
            maxlength="100"
            @keydown.enter.prevent="saveName(store)"
            @keydown.esc.prevent="editing = null"
          />
          <button type="button" class="storePickerSave" @click="saveName(store)">Save</button>
          <div v-if="mergesWith(store)" class="storePickerMerge">
            Same as {{ mergesWith(store).name }}: saving puts them together as one.
          </div>
        </template>
        <template v-else>
          <button type="button" class="storePickerChoose" @mousedown.prevent="choose(store)">
            {{ store.name }}
          </button>
          <button v-if="!readonly" type="button" class="storePickerRename" title="Rename this store" @mousedown.prevent="startEditing(store)">✎</button>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({ modelValue: String })
const emit = defineEmits(['update:modelValue'])

// (The server's order: the most picked first.)
const stores = computed(() => usePage().props.stores ?? [])
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const box = ref(null)
const field = ref(null)
const editField = ref(null)
const open = ref(false)
const highlighted = ref(-1)
const editing = ref(null)
const newName = ref('')

const cleaned = text => String(text ?? '').replace(/\s+/g, ' ').trim()
const same = (a, b) => cleaned(a).toLowerCase() === cleaned(b).toLowerCase()

// The stores with what's typed in their name (all of them when nothing is
// typed, or when the name typed is one of them).
const shown = computed(() => {
  const text = cleaned(props.modelValue).toLowerCase()
  if (!text || stores.value.some(store => same(store.name, text))) return stores.value
  return stores.value.filter(store => store.name.toLowerCase().includes(text))
})
const isNew = computed(() => cleaned(props.modelValue) !== '' && !stores.value.some(store => same(store.name, props.modelValue)))

function typed(value) {
  emit('update:modelValue', value)
  open.value = true
  highlighted.value = -1
}

function choose(store) {
  emit('update:modelValue', store.name)
  open.value = false
}

function toggle() {
  open.value = !open.value
  if (open.value) field.value?.focus()
}

function move(step) {
  open.value = true
  if (!shown.value.length) return
  highlighted.value = (highlighted.value + step + shown.value.length) % shown.value.length
}

function chooseHighlighted(event) {
  if (open.value && highlighted.value >= 0 && shown.value[highlighted.value]) {
    event.preventDefault()
    choose(shown.value[highlighted.value])
  }
}

function closeIfLeft(event) {
  if (box.value?.contains(event.relatedTarget)) return
  open.value = false
  editing.value = null
}

async function startEditing(store) {
  editing.value = store.id
  newName.value = store.name
  await nextTick()
  const input = Array.isArray(editField.value) ? editField.value[0] : editField.value
  input?.focus()
  input?.select()
}

// Renamed to the name of another store: that one.
const mergesWith = store => stores.value.find(other => other.id !== store.id && same(other.name, newName.value))

function saveName(store) {
  const name = cleaned(newName.value)
  if (!name || name === store.name) {
    editing.value = null
    return
  }
  const into = mergesWith(store)
  const wasChosen = same(props.modelValue, store.name)
  router.put(`/stores/${store.id}`, { name }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      editing.value = null
      // The store in the box was the one renamed: it shows the new name.
      if (wasChosen) emit('update:modelValue', into ? into.name : name)
      field.value?.focus()
    },
  })
}
</script>
