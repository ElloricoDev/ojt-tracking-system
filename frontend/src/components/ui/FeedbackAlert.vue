<script setup>
defineProps({
  message: {
    type: String,
    default: '',
  },
  type: {
    type: String,
    default: 'info',
    validator: (value) => ['info', 'success', 'error'].includes(value),
  },
})

const classesByType = {
  info: 'bg-sky-50 text-sky-700 border-sky-200',
  success: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  error: 'bg-rose-50 text-rose-700 border-rose-200',
}
</script>

<template>
  <p v-if="message" class="rounded-lg border px-3 py-2 text-sm" :class="classesByType[type]">
    {{ message }}
  </p>
</template>
