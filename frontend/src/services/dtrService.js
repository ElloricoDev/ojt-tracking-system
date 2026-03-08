import api from './api'

export const dtrService = {
  async timeIn(payload) {
    const { data } = await api.post('/attendance/time-in', payload)
    return data
  },
  async timeOut(payload) {
    const { data } = await api.post('/attendance/time-out', payload)
    return data
  },
  async myRecords(params = {}) {
    const { data } = await api.get('/dtr/my-records', { params })
    return data
  },
  async monthly(month) {
    const { data } = await api.get('/dtr/monthly', {
      params: { month },
    })
    return data
  },
  async monthlyPdf(month) {
    const response = await api.get('/dtr/monthly/pdf', {
      params: { month },
      responseType: 'blob',
    })

    const blob = new Blob([response.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `CSC-Form-48-${month}.pdf`
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  },
  async addPastProgress(payload) {
    const { data } = await api.post('/dtr/past-progress', payload)
    return data
  },
  async history(params = {}) {
    const { data } = await api.get('/dtr/history', { params })
    return data
  },
  async pending(params = {}) {
    const { data } = await api.get('/supervisor/dtr/pending', { params })
    return data
  },
  async approve(dtrLogId) {
    const { data } = await api.post('/dtr/approve', { dtr_log_id: dtrLogId })
    return data
  },
  async reject(dtrLogId, remarks) {
    const { data } = await api.post('/dtr/reject', {
      dtr_log_id: dtrLogId,
      remarks,
    })
    return data
  },
}
