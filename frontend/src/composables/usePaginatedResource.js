import { ref } from 'vue'
import { useToastStore } from '../stores/toast'

export function usePaginatedResource(fetcher, mapItems = (payload) => payload?.data || []) {
  const items = ref([])
  const meta = ref(null)
  const loading = ref(false)
  const error = ref('')
  const toast = useToastStore()

  const load = async (params = {}, options = {}) => {
    loading.value = true
    error.value = ''

    try {
      const payload = await fetcher(params)
      items.value = mapItems(payload)
      meta.value = payload?.meta || null
      return payload
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to load data.'

      if (options.toastError !== false) {
        toast.show(error.value, 'error')
      }

      if (options.throwOnError) {
        throw err
      }

      return null
    } finally {
      loading.value = false
    }
  }

  return {
    items,
    meta,
    loading,
    error,
    load,
  }
}
