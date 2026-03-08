<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  title: {
    type: String,
    required: true,
  },
  subtitle: {
    type: String,
    default: '',
  },
  icon: {
    type: String,
    default: '',
  },
})
</script>

<template>
  <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/80 p-4 shadow-sm backdrop-blur sm:p-5">
    <div class="flex items-start gap-3">
      <div v-if="icon" class="mt-0.5 rounded-lg bg-slate-900 p-2 text-white shadow-sm">
        <AppIcon :name="icon" :size="18" />
      </div>
      <div>
        <p class="mb-1 text-[11px] uppercase tracking-[0.09em] text-slate-500">Workspace</p>
        <h2 class="text-xl font-bold text-slate-900 sm:text-2xl">{{ title }}</h2>
        <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
      </div>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>
