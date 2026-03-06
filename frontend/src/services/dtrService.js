import api from './api'

export const dtrService = {
  async timeIn(payload) {
    const { data } = await api.post('/dtr/time-in', payload)
    return data
  },
  async timeOut(payload) {
    const { data } = await api.post('/dtr/time-out', payload)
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
