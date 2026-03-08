<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  label: String,
  value: [String, Number],
  icon: {
    type: String,
    default: '',
  },
  accent: {
    type: String,
    default: 'from-sky-500 to-indigo-500',
  },
})
</script>

<template>
  <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
    <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-slate-100/70" />
    <div class="mb-3 flex items-center justify-between">
      <div class="h-1.5 w-20 rounded-full bg-gradient-to-r" :class="accent" />
      <div v-if="icon" class="rounded-lg bg-slate-100 p-2 text-slate-600 shadow-sm">
        <AppIcon :name="icon" :size="16" />
      </div>
    </div>
    <p class="text-xs tracking-wide text-slate-500 uppercase">{{ label }}</p>
    <p class="mt-2 text-2xl font-bold text-slate-800">{{ value }}</p>
  </article>
</template>
