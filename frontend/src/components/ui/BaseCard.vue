<template>
  <section class="rounded-2xl border border-slate-200/85 bg-white/95 p-4 shadow-sm transition-all hover:shadow-md sm:p-5">
    <header v-if="$slots.title" class="mb-4 text-xs font-semibold tracking-[0.08em] text-slate-600 uppercase sm:text-sm">
      <slot name="title" />
    </header>
    <slot />
  </section>
</template>
