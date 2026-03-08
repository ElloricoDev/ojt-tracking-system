import api from './api'

const download = async (endpoint) => {
  const { data } = await api.get(endpoint, { responseType: 'blob' })
  return data
}

export const adminService = {
  async users(params = {}) {
    const { data } = await api.get('/admin/users', { params })
    return data
  },
  async roles() {
    const { data } = await api.get('/admin/roles')
    return data
  },
  async createUser(payload) {
    const { data } = await api.post('/admin/users', payload)
    return data
  },
  async updateUser(id, payload) {
    const { data } = await api.put(`/admin/users/${id}`, payload)
    return data
  },
  async deleteUser(id) {
    const { data } = await api.delete(`/admin/users/${id}`)
    return data
  },
  async companies(params = {}) {
    const { data } = await api.get('/admin/companies', { params })
    return data
  },
  async createCompany(payload) {
    const { data } = await api.post('/admin/companies', payload)
    return data
  },
  async assignments(params = {}) {
    const { data } = await api.get('/admin/assignments', { params })
    return data
  },
  async students(params = {}) {
    const { data } = await api.get('/admin/students', { params })
    return data
  },
  async interns(params = {}) {
    const { data } = await api.get('/admin/interns', { params })
    return data
  },
  async dtrReports(params = {}) {
    const { data } = await api.get('/admin/dtr-reports', { params })
    return data
  },
  async supervisors(params = {}) {
    const { data } = await api.get('/admin/supervisors', { params })
    return data
  },
  async settings() {
    const { data } = await api.get('/admin/settings')
    return data
  },
  async updateSettings(settings) {
    const { data } = await api.put('/admin/settings', { settings })
    return data
  },
  async createAssignment(payload) {
    const { data } = await api.post('/admin/assignments', payload)
    return data
  },
  async updateAssignment(id, payload) {
    const { data } = await api.put(`/admin/assignments/${id}`, payload)
    return data
  },
  async deleteAssignment(id) {
    const { data } = await api.delete(`/admin/assignments/${id}`)
    return data
  },
  async exportDtrExcel() {
    return download('/admin/reports/dtr/excel')
  },
  async exportAttendanceExcel() {
    return download('/admin/reports/attendance/excel')
  },
  async exportProgressExcel() {
    return download('/admin/reports/progress/excel')
  },
  async exportDtrPdf() {
    return download('/admin/reports/dtr/pdf')
  },
}
