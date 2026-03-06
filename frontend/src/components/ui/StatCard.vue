<script setup>
defineProps({
  label: String,
  value: [String, Number],
  accent: {
    type: String,
    default: 'from-sky-500 to-indigo-500',
  },
})
</script>

<template>
  <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="mb-3 h-1.5 w-20 rounded-full bg-gradient-to-r" :class="accent" />
    <p class="text-xs tracking-wide text-slate-500 uppercase">{{ label }}</p>
    <p class="mt-2 text-2xl font-bold text-slate-800">{{ value }}</p>
  </article>
</template>
