<script setup>
import { computed } from 'vue'
import BaseModal from './BaseModal.vue'

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Confirm Action',
  },
  message: {
    type: String,
    default: 'Are you sure you want to proceed?',
  },
  confirmText: {
    type: String,
    default: 'Confirm',
  },
  cancelText: {
    type: String,
    default: 'Cancel',
  },
  danger: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:modelValue', 'confirm'])

const modalValue = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const confirm = () => {
  emit('confirm')
  emit('update:modelValue', false)
}

const cancel = () => {
  emit('update:modelValue', false)
}
</script>

<template>
  <BaseModal v-model="modalValue" :title="title">
    <p class="mb-5 text-sm text-slate-600">{{ message }}</p>
    <div class="flex justify-end gap-2">
      <button class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700" @click="cancel">
        {{ cancelText }}
      </button>
      <button
        class="rounded px-4 py-2 text-sm text-white"
        :class="danger ? 'bg-rose-600 hover:bg-rose-500' : 'bg-slate-900 hover:bg-slate-700'"
        @click="confirm"
      >
        {{ confirmText }}
      </button>
    </div>
  </BaseModal>
</template>
