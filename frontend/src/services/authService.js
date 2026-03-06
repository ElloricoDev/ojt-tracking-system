import api from './api'

export const authService = {
  async login(payload) {
    const { data } = await api.post('/login', payload)
    return data
  },
  async logout() {
    const { data } = await api.post('/logout')
    return data
  },
  async me() {
    const { data } = await api.get('/me')
    return data
  },
  async forgotPassword(email) {
    const { data } = await api.post('/password/forgot', { email })
    return data
  },
  async resendVerification() {
    const { data } = await api.post('/email/verification-notification')
    return data
  },
}
