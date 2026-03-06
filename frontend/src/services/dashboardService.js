import api from './api'

export const dashboardService = {
  async admin() {
    const { data } = await api.get('/admin/dashboard')
    return data
  },
  async supervisor() {
    const { data } = await api.get('/supervisor/dashboard')
    return data
  },
  async student() {
    const { data } = await api.get('/student/dashboard')
    return data
  },
}
