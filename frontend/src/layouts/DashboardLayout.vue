<script setup>
import SidebarNav from '../components/layout/SidebarNav.vue'
import TopNav from '../components/layout/TopNav.vue'
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <div class="grid min-h-screen md:grid-cols-[260px_1fr]">
      <div class="hidden md:block">
        <SidebarNav />
      </div>
      <div class="flex min-h-screen flex-col">
        <TopNav />
        <main class="flex-1 p-4 md:p-6">
          <slot />
        </main>
      </div>
    </div>
    <div class="border-t border-slate-200 bg-white p-3 md:hidden">
      <SidebarNav />
    </div>
  </div>
</template>
