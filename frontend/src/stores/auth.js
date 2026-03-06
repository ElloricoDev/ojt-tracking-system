import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authService } from '../services/authService'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('auth_token') || null)
  const user = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))
  const role = computed(() => user.value?.role?.name || null)
  const isVerified = computed(() => Boolean(user.value?.email_verified_at))

  const persist = () => {
    if (token.value) {
      localStorage.setItem('auth_token', token.value)
    } else {
      localStorage.removeItem('auth_token')
    }

    if (user.value) {
      localStorage.setItem('auth_user', JSON.stringify(user.value))
    } else {
      localStorage.removeItem('auth_user')
    }
  }

  const login = async (credentials) => {
    loading.value = true

    try {
      const data = await authService.login(credentials)
      token.value = data.token
      user.value = data.user
      persist()
      return data
    } finally {
      loading.value = false
    }
  }

  const fetchMe = async () => {
    if (!token.value) return null

    const data = await authService.me()
    user.value = data.user
    persist()
    return data.user
  }

  const logout = async () => {
    try {
      if (token.value) {
        await authService.logout()
      }
    } finally {
      token.value = null
      user.value = null
      persist()
    }
  }

  const resendVerification = async () => {
    const data = await authService.resendVerification()
    return data
  }

  return {
    token,
    user,
    role,
    isVerified,
    loading,
    isAuthenticated,
    login,
    fetchMe,
    logout,
    resendVerification,
  }
})
