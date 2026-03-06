import { ref } from 'vue'
import { useToastStore } from '../stores/toast'

export function useAsyncAction() {
  const loading = ref(false)
  const error = ref('')
  const message = ref('')
  const toast = useToastStore()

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

      const successToast = options.successMessage || result?.message

      if (successToast && options.toastSuccess !== false) {
        toast.show(successToast, 'success', { duration: options.toastDuration })
      }

      return result
    } catch (err) {
      error.value = err.response?.data?.message || options.errorMessage || 'Request failed.'

      if (options.toastError !== false) {
        toast.show(error.value, 'error', { duration: options.toastDuration })
      }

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
