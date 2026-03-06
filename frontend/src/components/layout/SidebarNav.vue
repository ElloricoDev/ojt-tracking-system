<script setup>
import { computed } from 'vue'
import { useAuthStore } from '../../stores/auth'

const auth = useAuthStore()

const links = computed(() => {
  const role = auth.role

  if (role === 'admin') {
    return [
      { to: '/admin/dashboard', label: 'Admin Dashboard' },
      { to: '/intern-management', label: 'Intern Management' },
      { to: '/company-management', label: 'Company Management' },
      { to: '/user-management', label: 'User Management' },
      { to: '/system-settings', label: 'System Settings' },
      { to: '/reports', label: 'Reports' },
    ]
  }

  if (role === 'supervisor') {
    return [
      { to: '/supervisor/dashboard', label: 'Supervisor Dashboard' },
      { to: '/dtr', label: 'DTR Reviews' },
      { to: '/daily-reports', label: 'Daily Reports' },
    ]
  }

  return [
    { to: '/student/dashboard', label: 'Student Dashboard' },
    { to: '/dtr', label: 'DTR Page' },
    { to: '/daily-reports', label: 'Daily Reports' },
  ]
})
</script>

<template>
  <aside class="h-full border-r border-slate-200 bg-white p-4">
    <h1 class="mb-6 text-lg font-bold tracking-tight text-slate-900">OJT DTR System</h1>
    <nav class="space-y-1">
      <RouterLink
        v-for="link in links"
        :key="link.to"
        :to="link.to"
        class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        active-class="bg-slate-900 text-white hover:bg-slate-900 hover:text-white"
      >
        {{ link.label }}
      </RouterLink>
    </nav>
  </aside>
</template>
