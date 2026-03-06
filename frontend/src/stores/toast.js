import { defineStore } from 'pinia'
import { ref } from 'vue'

let seed = 0

export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])

  const remove = (id) => {
    toasts.value = toasts.value.filter((toast) => toast.id !== id)
  }

  const show = (message, type = 'info', options = {}) => {
    if (!message) return null

    const id = ++seed
    const duration = typeof options.duration === 'number' ? options.duration : 3500

    toasts.value.push({
      id,
      message: String(message),
      type,
    })

    if (duration > 0) {
      setTimeout(() => remove(id), duration)
    }

    return id
  }

  return {
    toasts,
    show,
    remove,
  }
})
