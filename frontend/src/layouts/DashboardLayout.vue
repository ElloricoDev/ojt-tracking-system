<script setup>
import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import SidebarNav from '../components/layout/SidebarNav.vue'
import TopNav from '../components/layout/TopNav.vue'

const route = useRoute()
const mobileMenuOpen = ref(false)

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

const closeMobileMenu = () => {
  mobileMenuOpen.value = false
}

watch(
  () => route.fullPath,
  () => {
    closeMobileMenu()
  },
)
</script>

<template>
  <div class="min-h-screen app-shell-bg">
    <div class="grid min-h-screen md:grid-cols-[260px_1fr]">
      <div class="hidden border-r border-slate-200/80 bg-white/90 backdrop-blur md:block">
        <SidebarNav />
      </div>
      <div class="flex min-h-screen flex-col">
        <TopNav @toggle-menu="toggleMobileMenu" />
        <main class="mx-auto w-full max-w-[1500px] flex-1 p-4 md:p-6">
          <slot />
        </main>
      </div>
    </div>

    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-sm md:hidden"
      @click="closeMobileMenu"
    />
    <div
      class="fixed inset-y-0 left-0 z-50 w-[86vw] max-w-[320px] -translate-x-full border-r border-slate-200 bg-white shadow-xl transition-transform md:hidden"
      :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <SidebarNav />
    </div>
  </div>
</template>
