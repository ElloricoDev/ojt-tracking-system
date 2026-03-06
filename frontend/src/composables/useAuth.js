import { useAuthStore } from '../stores/auth'

export function useAuth() {
  const auth = useAuthStore()

  const hasRole = (roles = []) => {
    if (!auth.user?.role?.name) return false
    return roles.includes(auth.user.role.name)
  }

  return {
    auth,
    hasRole,
  }
}
