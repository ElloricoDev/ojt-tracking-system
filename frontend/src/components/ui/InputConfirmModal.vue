<script setup>
import { computed, ref, watch } from 'vue'
import BaseModal from './BaseModal.vue'

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Provide Details',
  },
  message: {
    type: String,
    default: 'Please provide the required information.',
  },
  label: {
    type: String,
    default: 'Details',
  },
  placeholder: {
    type: String,
    default: 'Type here...',
  },
  confirmText: {
    type: String,
    default: 'Submit',
  },
  cancelText: {
    type: String,
    default: 'Cancel',
  },
})

const emit = defineEmits(['update:modelValue', 'confirm'])

const modalValue = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const inputValue = ref('')
const validationError = ref('')

watch(
  () => props.modelValue,
  (isOpen) => {
    if (isOpen) {
      inputValue.value = ''
      validationError.value = ''
    }
  },
)

const submit = () => {
  if (!inputValue.value.trim()) {
    validationError.value = `${props.label} is required.`
    return
  }

  emit('confirm', inputValue.value.trim())
  emit('update:modelValue', false)
}

const cancel = () => {
  emit('update:modelValue', false)
}
</script>

<template>
  <BaseModal v-model="modalValue" :title="title">
    <p class="mb-3 text-sm text-slate-600">{{ message }}</p>

    <label class="block">
      <span class="mb-1 block text-sm text-slate-700">{{ label }}</span>
      <textarea
        v-model="inputValue"
        rows="3"
        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-400 focus:outline-none"
        :placeholder="placeholder"
      />
    </label>

    <p v-if="validationError" class="mt-2 text-sm text-rose-600">{{ validationError }}</p>

    <div class="mt-5 flex justify-end gap-2">
      <button class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700" @click="cancel">
        {{ cancelText }}
      </button>
      <button class="rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700" @click="submit">
        {{ confirmText }}
      </button>
    </div>
  </BaseModal>
</template>
