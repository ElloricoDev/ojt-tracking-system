<script setup>
defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Modal',
  },
})

const emit = defineEmits(['update:modelValue'])

const close = () => emit('update:modelValue', false)
</script>

<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/45 p-0 backdrop-blur-sm sm:items-center sm:p-4">
      <div class="w-full max-h-[92vh] overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl sm:max-w-lg sm:rounded-2xl sm:p-6">
        <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 class="text-lg font-semibold text-slate-800">{{ title }}</h3>
          <button class="rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700" @click="close">X</button>
        </div>
        <slot />
      </div>
    </div>
  </Teleport>
</template>
