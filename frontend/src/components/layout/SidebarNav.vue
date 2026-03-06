<script setup>
import { computed } from 'vue'
import { useAuthStore } from '../../stores/auth'
import AppIcon from '../ui/AppIcon.vue'

const auth = useAuthStore()

const links = computed(() => {
  const role = auth.role

  if (role === 'admin') {
    return [
      { to: '/admin/dashboard', label: 'Admin Dashboard', icon: 'dashboard' },
      { to: '/assignment-management', label: 'Assignment Management', icon: 'assignment' },
      { to: '/company-management', label: 'Company Management', icon: 'company' },
      { to: '/user-management', label: 'User Management', icon: 'users' },
      { to: '/system-settings', label: 'System Settings', icon: 'settings' },
      { to: '/reports', label: 'Reports', icon: 'reports' },
    ]
  }

  if (role === 'supervisor') {
    return [
      { to: '/supervisor/dashboard', label: 'Supervisor Dashboard', icon: 'supervisor' },
      { to: '/dtr', label: 'DTR Reviews', icon: 'dtr' },
      { to: '/daily-reports', label: 'Daily Reports', icon: 'dailyReport' },
    ]
  }

  return [
    { to: '/student/dashboard', label: 'Student Dashboard', icon: 'student' },
    { to: '/dtr', label: 'DTR Page', icon: 'dtr' },
    { to: '/daily-reports', label: 'Daily Reports', icon: 'dailyReport' },
  ]
})

const roleLabel = computed(() => {
  if (auth.role === 'admin') return 'Administrator'
  if (auth.role === 'supervisor') return 'Supervisor'
  return 'Student'
})
</script>

<template>
  <aside class="h-full overflow-y-auto bg-white/95 p-4 backdrop-blur">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
      <div class="flex items-center gap-2">
        <div class="rounded-lg bg-slate-900 p-2 text-white">
          <AppIcon name="assignment" :size="16" />
        </div>
        <h1 class="text-lg font-bold tracking-tight text-slate-900">OJT DTR System</h1>
      </div>
      <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ roleLabel }} Portal</p>
    </div>
    <nav class="space-y-1">
      <RouterLink
        v-for="link in links"
        :key="link.to"
        :to="link.to"
        class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        active-class="bg-slate-900 text-white hover:bg-slate-900 hover:text-white"
      >
        <AppIcon :name="link.icon" :size="16" />
        {{ link.label }}
      </RouterLink>
    </nav>
  </aside>
</template>
