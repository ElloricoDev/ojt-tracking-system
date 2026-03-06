<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AuthLayout from './layouts/AuthLayout.vue'
import DashboardLayout from './layouts/DashboardLayout.vue'
import ToastStack from './components/ui/ToastStack.vue'

const route = useRoute()

const layoutComponent = computed(() => (route.meta.layout === 'auth' ? AuthLayout : DashboardLayout))
</script>

<template>
  <component :is="layoutComponent">
    <RouterView />
  </component>
  <ToastStack />
</template>
