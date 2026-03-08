<template>
  <main class="relative min-h-screen overflow-hidden bg-gradient-to-br from-cyan-50 via-white to-amber-50 p-4 sm:p-6">
    <div class="pointer-events-none absolute -left-24 top-6 h-56 w-56 rounded-full bg-cyan-200/40 blur-3xl" />
    <div class="pointer-events-none absolute -right-28 bottom-0 h-64 w-64 rounded-full bg-amber-200/40 blur-3xl" />
    <div class="pointer-events-none absolute left-1/2 top-[-9rem] h-[22rem] w-[22rem] -translate-x-1/2 rounded-full bg-slate-200/30 blur-3xl" />
    <div class="relative mx-auto mt-6 max-w-md rounded-3xl border border-slate-200/80 bg-white/95 p-6 shadow-xl backdrop-blur sm:mt-10 sm:p-8 content-fade-in">
      <slot />
    </div>
  </main>
</template>
