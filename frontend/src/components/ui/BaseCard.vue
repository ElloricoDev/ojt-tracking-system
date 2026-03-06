<template>
  <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <header v-if="$slots.title" class="mb-4 text-sm font-semibold tracking-wide text-slate-600 uppercase">
      <slot name="title" />
    </header>
    <slot />
  </section>
</template>
