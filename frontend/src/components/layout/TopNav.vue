<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ConfirmActionModal from '../ui/ConfirmActionModal.vue'
import { useAuthStore } from '../../stores/auth'

const router = useRouter()
const auth = useAuthStore()
const showLogoutModal = ref(false)

const doLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <header class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3">
    <div>
      <p class="text-sm text-slate-500">Logged in as</p>
      <p class="text-sm font-semibold text-slate-800">{{ auth.user?.name }} ({{ auth.role }})</p>
    </div>
    <button
      class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700"
      @click="showLogoutModal = true"
    >
      Logout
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
