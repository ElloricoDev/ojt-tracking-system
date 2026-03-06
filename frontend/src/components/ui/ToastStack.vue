<script setup>
import { computed } from 'vue'
import { useToastStore } from '../../stores/toast'
import AppIcon from './AppIcon.vue'

const toastStore = useToastStore()

const styleByType = {
  success: {
    wrapper: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    icon: 'text-emerald-600',
    iconName: 'checkCircle',
  },
  error: {
    wrapper: 'border-rose-200 bg-rose-50 text-rose-900',
    icon: 'text-rose-600',
    iconName: 'alertCircle',
  },
  info: {
    wrapper: 'border-sky-200 bg-sky-50 text-sky-900',
    icon: 'text-sky-600',
    iconName: 'file',
  },
}

const toasts = computed(() => toastStore.toasts)

const classes = (type) => styleByType[type] || styleByType.info
</script>

<template>
  <Teleport to="body">
    <div class="pointer-events-none fixed right-4 top-4 z-[60] flex w-[min(92vw,360px)] flex-col gap-2">
      <TransitionGroup name="toast" tag="div">
        <div
          v-for="toast in toasts"
          :key="toast.id"
          class="pointer-events-auto flex items-start gap-3 rounded-xl border px-3 py-3 shadow-lg backdrop-blur"
          :class="classes(toast.type).wrapper"
        >
          <AppIcon :name="classes(toast.type).iconName" class-name="mt-0.5" :class="classes(toast.type).icon" />
          <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>
          <button class="rounded px-1 text-xs opacity-70 hover:opacity-100" @click="toastStore.remove(toast.id)">x</button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.2s ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
