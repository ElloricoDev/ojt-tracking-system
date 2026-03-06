<script setup>
import { reactive, ref } from 'vue'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AuthLayout from '../layouts/AuthLayout.vue'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const form = reactive({
  email: 'student@ojt.local',
  password: 'password123',
  device_name: 'vue-spa',
})
const error = ref('')
const verifiedNotice = computed(() => route.query.verified === '1')

const routeByRole = (role) => {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'supervisor') return '/supervisor/dashboard'
  return '/student/dashboard'
}

const submit = async () => {
  error.value = ''

  try {
    await auth.login(form)
    router.push(routeByRole(auth.role))
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to log in. Please check your credentials.'
  }
}
</script>

<template>
  <AuthLayout>
    <h2 class="mb-2 text-2xl font-bold text-slate-900">OJT DTR Login</h2>
    <p class="mb-6 text-sm text-slate-500">Secure access for Admin, Supervisor, and Student accounts.</p>
    <p v-if="verifiedNotice" class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
      Email verified successfully. You can now sign in.
    </p>

    <form class="space-y-4" @submit.prevent="submit">
      <label class="block">
        <span class="mb-1 block text-sm text-slate-600">Email</span>
        <input
          v-model="form.email"
          type="email"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-cyan-500 focus:outline-none"
          required
        />
      </label>

      <label class="block">
        <span class="mb-1 block text-sm text-slate-600">Password</span>
        <input
          v-model="form.password"
          type="password"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-cyan-500 focus:outline-none"
          required
        />
      </label>

      <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ error }}</p>

      <button
        type="submit"
        class="w-full rounded-lg bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700"
        :disabled="auth.loading"
      >
        {{ auth.loading ? 'Signing in...' : 'Sign in' }}
      </button>
    </form>
  </AuthLayout>
</template>
