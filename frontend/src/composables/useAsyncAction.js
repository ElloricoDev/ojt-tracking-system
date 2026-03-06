import { ref } from 'vue'

export function useAsyncAction() {
  const loading = ref(false)
  const error = ref('')
  const message = ref('')

  const run = async (action, options = {}) => {
    loading.value = true
    error.value = ''

    if (options.clearMessage !== false) {
      message.value = ''
    }

    try {
      const result = await action()

      if (options.successMessage) {
        message.value = options.successMessage
      }

      return result
    } catch (err) {
      error.value = err.response?.data?.message || options.errorMessage || 'Request failed.'
      throw err
    } finally {
      loading.value = false
    }
  }

  return {
    loading,
    error,
    message,
    run,
  }
}
