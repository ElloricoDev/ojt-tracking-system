<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import SidebarNav from '../components/layout/SidebarNav.vue'
import TopNav from '../components/layout/TopNav.vue'

const route = useRoute()
const mobileMenuOpen = ref(false)
const topbarElevated = ref(false)

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

const closeMobileMenu = () => {
  mobileMenuOpen.value = false
}

const syncTopbarElevation = () => {
  topbarElevated.value = window.scrollY > 6
}

watch(
  () => route.fullPath,
  () => {
    closeMobileMenu()
    syncTopbarElevation()
  },
)

onMounted(() => {
  syncTopbarElevation()
  window.addEventListener('scroll', syncTopbarElevation, { passive: true })
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', syncTopbarElevation)
})
</script>

<template>
  <div class="min-h-screen app-shell-bg">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
      <div class="absolute left-[-12rem] top-[8rem] h-[24rem] w-[24rem] rounded-full bg-cyan-300/10 blur-3xl" />
      <div class="absolute right-[-10rem] top-[18rem] h-[20rem] w-[20rem] rounded-full bg-amber-300/10 blur-3xl" />
    </div>

    <div class="min-h-screen md:pl-[270px]">
      <div class="fixed inset-y-0 left-0 z-30 hidden w-[270px] border-r border-slate-200/80 bg-white/88 backdrop-blur-xl md:block">
        <SidebarNav />
      </div>
      <div class="flex min-h-screen flex-col">
        <div
          class="sticky top-0 z-20 transition-all duration-200"
          :class="topbarElevated ? 'shadow-sm shadow-slate-900/10 backdrop-blur-xl' : ''"
        >
          <TopNav @toggle-menu="toggleMobileMenu" />
        </div>
        <main class="mx-auto w-full max-w-[1560px] flex-1 p-4 md:p-6">
          <div class="content-fade-in">
          <slot />
          </div>
        </main>
      </div>
    </div>

    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-sm md:hidden"
      @click="closeMobileMenu"
    />
    <div
      class="fixed inset-y-0 left-0 z-50 w-[86vw] max-w-[330px] -translate-x-full border-r border-slate-200 bg-white/95 shadow-xl backdrop-blur-xl transition-transform md:hidden"
      :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <SidebarNav />
    </div>
  </div>
</template>
