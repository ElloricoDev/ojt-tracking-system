<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ConfirmActionModal from '../components/ui/ConfirmActionModal.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()

const resendAction = useAsyncAction()
const refreshAction = useAsyncAction()
const logoutAction = useAsyncAction()
const showLogoutModal = ref(false)

const homeByRole = (role) => {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'supervisor') return '/supervisor/dashboard'
  return '/student/dashboard'
}

const resend = async () => {
  await resendAction.run(async () => {
    await auth.resendVerification()
  }, {
    successMessage: 'Verification email sent. Check your inbox.',
    errorMessage: 'Unable to send verification email.',
  })
}

const checkVerification = async () => {
  await refreshAction.run(async () => {
    await auth.fetchMe()

    if (!auth.isVerified) {
      throw new Error('Email not verified yet.')
    }

    router.push(homeByRole(auth.role))
  }, {
    errorMessage: 'Email is still not verified. Open the link from your inbox first.',
  })
}

const logout = async () => {
  await logoutAction.run(async () => {
    await auth.logout()
    router.push('/login')
  }, {
    errorMessage: 'Unable to logout right now.',
  })
}
</script>

<template>
  <div class="space-y-5">
    <h2 class="text-2xl font-bold text-slate-900">Verify your email</h2>
    <p class="text-sm text-slate-600">
      Your account is logged in but restricted until email verification is completed.
      Check your inbox for the verification link, then confirm below.
    </p>

    <FeedbackAlert :message="resendAction.message.value || refreshAction.message.value || ''" type="success" />
    <FeedbackAlert :message="resendAction.error.value || refreshAction.error.value || logoutAction.error.value || ''" type="error" />

    <div class="flex flex-wrap gap-3">
      <button
        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700"
        :disabled="resendAction.loading.value"
        @click="resend"
      >
        {{ resendAction.loading.value ? 'Sending...' : 'Resend Verification Email' }}
      </button>

      <button
        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
        :disabled="refreshAction.loading.value"
        @click="checkVerification"
      >
        {{ refreshAction.loading.value ? 'Checking...' : 'I Already Verified' }}
      </button>

      <button
        class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50"
        :disabled="logoutAction.loading.value"
        @click="showLogoutModal = true"
      >
        Logout
      </button>
    </div>

    <ConfirmActionModal
      v-model="showLogoutModal"
      title="Confirm Logout"
      message="Are you sure you want to logout?"
      confirm-text="Logout"
      :danger="true"
      @confirm="logout"
    />
  </div>
</template>
