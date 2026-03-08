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
  <aside class="h-full overflow-y-auto bg-white/90 p-4 backdrop-blur-xl">
    <div class="mb-6 rounded-2xl border border-slate-200/90 bg-white/95 p-3 shadow-sm">
      <div class="flex items-center gap-2">
        <div class="rounded-lg bg-slate-900 p-2 text-white shadow-sm">
          <AppIcon name="assignment" :size="16" />
        </div>
        <h1 class="text-lg font-bold tracking-tight text-slate-900">OJT DTR System</h1>
      </div>
      <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ roleLabel }} Portal</p>
      <p class="mt-1 text-xs text-slate-500">Track attendance, progress, approvals, and reports in one place.</p>
    </div>
    <nav class="space-y-1.5">
      <RouterLink
        v-for="link in links"
        :key="link.to"
        :to="link.to"
        class="group flex items-center gap-2 rounded-xl border border-transparent px-3 py-2.5 text-sm font-medium text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900"
        active-class="border-slate-900/20 bg-slate-900 text-white shadow-sm !hover:border-slate-900/20 !hover:bg-slate-900 !hover:text-white"
      >
        <AppIcon :name="link.icon" :size="16" class-name="transition-transform group-hover:scale-105" />
        {{ link.label }}
      </RouterLink>
    </nav>
  </aside>
</template>
