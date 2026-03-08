<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConfirmActionModal from '../ui/ConfirmActionModal.vue'
import AppIcon from '../ui/AppIcon.vue'
import { useAuthStore } from '../../stores/auth'

const emit = defineEmits(['toggle-menu'])

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const showLogoutModal = ref(false)
const nowText = ref('')

const iconByRole = {
  admin: 'admin',
  supervisor: 'supervisor',
  student: 'student',
}
let clockTimer = null

const refreshClock = () => {
  nowText.value = new Intl.DateTimeFormat('en-PH', {
    month: 'short',
    day: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date())
}

const doLogout = async () => {
  await auth.logout()
  router.push('/login')
}

const pageMeta = computed(() => {
  const path = route.path

  if (path.startsWith('/admin/dashboard')) return { title: 'Admin Dashboard', icon: 'dashboard' }
  if (path.startsWith('/supervisor/dashboard')) return { title: 'Supervisor Dashboard', icon: 'supervisor' }
  if (path.startsWith('/student/dashboard')) return { title: 'Student Dashboard', icon: 'student' }
  if (path.startsWith('/assignment-management')) return { title: 'Assignment Management', icon: 'assignment' }
  if (path.startsWith('/company-management')) return { title: 'Company Management', icon: 'company' }
  if (path.startsWith('/user-management')) return { title: 'User Management', icon: 'users' }
  if (path.startsWith('/system-settings')) return { title: 'System Settings', icon: 'settings' }
  if (path.startsWith('/reports')) return { title: 'Reports', icon: 'reports' }
  if (path.startsWith('/daily-reports')) return { title: 'Daily Reports', icon: 'dailyReport' }
  if (path.startsWith('/dtr')) return { title: auth.role === 'supervisor' ? 'DTR Reviews' : 'DTR Logs', icon: 'dtr' }
  if (path.startsWith('/verify-email')) return { title: 'Email Verification', icon: 'mail' }

  return { title: 'OJT DTR System', icon: 'assignment' }
})

onMounted(() => {
  refreshClock()
  clockTimer = window.setInterval(refreshClock, 30000)
})

onBeforeUnmount(() => {
  if (clockTimer !== null) {
    window.clearInterval(clockTimer)
    clockTimer = null
  }
})
</script>

<template>
  <header class="border-b border-slate-200/90 bg-white/88 px-4 py-3 backdrop-blur-xl sm:px-5">
    <div class="flex items-center justify-between gap-3">
      <div class="flex items-center gap-3">
      <button
        class="rounded-lg border border-slate-200 bg-white p-2 text-slate-700 hover:bg-slate-100 md:hidden"
        type="button"
        aria-label="Open navigation menu"
        @click="emit('toggle-menu')"
      >
        <AppIcon name="menu" :size="16" />
      </button>
      <div class="rounded-xl bg-slate-900 p-2 text-white shadow-sm">
        <AppIcon :name="pageMeta.icon" :size="18" />
      </div>
      <div>
        <p class="text-[11px] uppercase tracking-[0.09em] text-slate-500">Current Page</p>
        <p class="max-w-[170px] truncate text-sm font-semibold text-slate-900 sm:max-w-none">{{ pageMeta.title }}</p>
      </div>
    </div>
    <div class="flex items-center gap-2 sm:gap-3">
      <p class="hidden text-xs font-medium text-slate-500 lg:block">{{ nowText }}</p>
      <div class="hidden items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 sm:flex">
        <div class="rounded-full bg-white p-1 text-slate-700">
          <AppIcon :name="iconByRole[auth.role] || 'student'" :size="14" />
        </div>
        <span class="max-w-[180px] truncate text-xs font-medium text-slate-700">{{ auth.user?.name }} ({{ auth.role }})</span>
      </div>
      <button
        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-700 sm:px-4"
        @click="showLogoutModal = true"
      >
        <AppIcon name="logout" :size="16" />
        <span class="hidden sm:inline">Logout</span>
      </button>
    </div>
    </div>
  </header>

  <ConfirmActionModal
    v-model="showLogoutModal"
    title="Confirm Logout"
    message="Do you want to end your current session?"
    confirm-text="Logout"
    :danger="true"
    @confirm="doLogout"
  />
</template>
