<script setup>
import { computed, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AuthLayout from '../layouts/AuthLayout.vue'
import AppIcon from '../components/ui/AppIcon.vue'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const toast = useToastStore()

const form = reactive({
  email: 'student@ojt.local',
  password: 'password123',
  device_name: 'vue-spa',
})
const verifiedNotice = computed(() => route.query.verified === '1')

const routeByRole = (role) => {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'supervisor') return '/supervisor/dashboard'
  return '/student/dashboard'
}

const submit = async () => {
  try {
    await auth.login({
      ...form,
      email: form.email.trim().toLowerCase(),
    })
    router.push(routeByRole(auth.role))
  } catch (err) {
    toast.show(err.response?.data?.message || 'Unable to log in. Please check your credentials.', 'error')
  }
}
</script>

<template>
  <AuthLayout>
    <div class="mb-5 flex items-start gap-3">
      <div class="rounded-xl bg-slate-900 p-2 text-white shadow-sm">
        <AppIcon name="assignment" :size="18" />
      </div>
      <div>
        <h2 class="mb-1 text-2xl font-bold text-slate-900">OJT DTR Login</h2>
        <p class="text-sm text-slate-500">Secure access for Admin, Supervisor, and Student accounts.</p>
      </div>
    </div>

    <p v-if="verifiedNotice" class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
      Email verified successfully. You can now sign in.
    </p>

    <form class="space-y-4" @submit.prevent="submit">
      <label class="block">
        <span class="mb-1 block text-sm text-slate-600">Email</span>
        <input
          v-model="form.email"
          type="email"
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus:border-cyan-500 focus:outline-none"
          required
        />
      </label>

      <label class="block">
        <span class="mb-1 block text-sm text-slate-600">Password</span>
        <input
          v-model="form.password"
          type="password"
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus:border-cyan-500 focus:outline-none"
          required
        />
      </label>

      <button
        type="submit"
        class="w-full rounded-lg bg-slate-900 px-4 py-2.5 font-medium text-white shadow-sm hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-70"
        :disabled="auth.loading"
      >
        {{ auth.loading ? 'Signing in...' : 'Sign in' }}
      </button>
    </form>
  </AuthLayout>
</template>
