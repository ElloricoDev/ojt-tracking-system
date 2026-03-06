import { ref } from 'vue'
import { defineStore } from 'pinia'
import { dashboardService } from '../services/dashboardService'

export const useDashboardStore = defineStore('dashboard', () => {
  const data = ref(null)
  const loading = ref(false)

  const loadAdmin = async () => {
    loading.value = true
    try {
      data.value = await dashboardService.admin()
    } finally {
      loading.value = false
    }
  }

  const loadSupervisor = async () => {
    loading.value = true
    try {
      data.value = await dashboardService.supervisor()
    } finally {
      loading.value = false
    }
  }

  const loadStudent = async () => {
    loading.value = true
    try {
      data.value = await dashboardService.student()
    } finally {
      loading.value = false
    }
  }

  return {
    data,
    loading,
    loadAdmin,
    loadSupervisor,
    loadStudent,
  }
})
