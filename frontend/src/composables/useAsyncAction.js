import { ref } from 'vue'
import { useToastStore } from '../stores/toast'

export function useAsyncAction() {
  const loading = ref(false)
  const error = ref('')
  const message = ref('')
  const toast = useToastStore()

  const extractErrorMessage = (err, fallbackMessage) => {
    const responseData = err?.response?.data

    if (responseData?.errors && typeof responseData.errors === 'object') {
      const firstField = Object.keys(responseData.errors)[0]
      const firstError = firstField ? responseData.errors[firstField]?.[0] : null

      if (typeof firstError === 'string' && firstError.trim()) {
        return firstError
      }
    }

    if (typeof responseData?.message === 'string' && responseData.message.trim()) {
      return responseData.message
    }

    return fallbackMessage || 'Request failed.'
  }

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
      error.value = extractErrorMessage(err, options.errorMessage)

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
