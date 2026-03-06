import api from './api'

export const reportService = {
  async list(params = {}) {
    const { data } = await api.get('/daily-report', { params })
    return data
  },
  async supervisorList(params = {}) {
    const { data } = await api.get('/supervisor/daily-reports', { params })
    return data
  },
  async create(payload) {
    const formData = new FormData()
    formData.append('report_date', payload.report_date)
    formData.append('description', payload.description)
    formData.append('tasks_completed', payload.tasks_completed)

    ;(payload.attachments || []).forEach((file) => {
      formData.append('attachments[]', file)
    })

    const { data } = await api.post('/daily-report', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    return data
  },
}
