<template>
  <section class="surface-card rounded-2xl p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:p-5">
    <header v-if="$slots.title" class="mb-4 flex items-center justify-between gap-3">
      <div class="surface-title"><slot name="title" /></div>
      <div v-if="$slots.actions" class="flex items-center gap-2">
        <slot name="actions" />
      </div>
    </header>
    <slot />
  </section>
</template>
