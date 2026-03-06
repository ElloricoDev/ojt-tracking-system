<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ConfirmActionModal from '../ui/ConfirmActionModal.vue'
import AppIcon from '../ui/AppIcon.vue'
import { useAuthStore } from '../../stores/auth'

const emit = defineEmits(['toggle-menu'])

const router = useRouter()
const auth = useAuthStore()
const showLogoutModal = ref(false)

const iconByRole = {
  admin: 'admin',
  supervisor: 'supervisor',
  student: 'student',
}

const doLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <header class="flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:px-5">
    <div class="flex items-center gap-3">
      <button
        class="rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-100 md:hidden"
        type="button"
        aria-label="Open navigation menu"
        @click="emit('toggle-menu')"
      >
        <AppIcon name="menu" :size="16" />
      </button>
      <div class="rounded-full bg-slate-100 p-2 text-slate-700">
        <AppIcon :name="iconByRole[auth.role] || 'student'" :size="18" />
      </div>
      <div>
        <p class="text-xs uppercase tracking-wide text-slate-500">Logged in as</p>
        <p class="max-w-[150px] truncate text-sm font-semibold text-slate-800 sm:max-w-none">{{ auth.user?.name }} ({{ auth.role }})</p>
      </div>
    </div>
    <button
      class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700 sm:px-4"
      @click="showLogoutModal = true"
    >
      <AppIcon name="logout" :size="16" />
      <span class="hidden sm:inline">Logout</span>
    </button>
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
