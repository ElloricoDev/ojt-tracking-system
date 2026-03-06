import { createRouter, createWebHistory } from 'vue-router'
import LoginPage from '../pages/LoginPage.vue'
import VerifyEmailPage from '../pages/VerifyEmailPage.vue'
import AdminDashboardPage from '../pages/AdminDashboardPage.vue'
import SupervisorDashboardPage from '../pages/SupervisorDashboardPage.vue'
import StudentDashboardPage from '../pages/StudentDashboardPage.vue'
import DtrPage from '../pages/DtrPage.vue'
import DailyReportsPage from '../pages/DailyReportsPage.vue'
import InternManagementPage from '../pages/InternManagementPage.vue'
import CompanyManagementPage from '../pages/CompanyManagementPage.vue'
import SystemSettingsPage from '../pages/SystemSettingsPage.vue'
import UserManagementPage from '../pages/UserManagementPage.vue'
import ReportsPage from '../pages/ReportsPage.vue'
import { useAuthStore } from '../stores/auth'
import { pinia } from '../stores'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginPage,
    meta: { layout: 'auth', guestOnly: true },
  },
  {
    path: '/verify-email',
    name: 'verify-email',
    component: VerifyEmailPage,
    meta: { layout: 'auth', requiresAuth: true },
  },
  {
    path: '/admin/dashboard',
    component: AdminDashboardPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/supervisor/dashboard',
    component: SupervisorDashboardPage,
    meta: { roles: ['supervisor'] },
  },
  {
    path: '/student/dashboard',
    component: StudentDashboardPage,
    meta: { roles: ['student'] },
  },
  {
    path: '/dtr',
    component: DtrPage,
    meta: { roles: ['student', 'supervisor'] },
  },
  {
    path: '/daily-reports',
    component: DailyReportsPage,
    meta: { roles: ['student', 'supervisor'] },
  },
  {
    path: '/assignment-management',
    component: InternManagementPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/intern-management',
    redirect: '/assignment-management',
  },
  {
    path: '/company-management',
    component: CompanyManagementPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/user-management',
    component: UserManagementPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/system-settings',
    component: SystemSettingsPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/reports',
    component: ReportsPage,
    meta: { roles: ['admin'] },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/login',
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

const homeByRole = (role) => {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'supervisor') return '/supervisor/dashboard'
  return '/student/dashboard'
}

router.beforeEach(async (to) => {
  const auth = useAuthStore(pinia)

  if (auth.token && !auth.user) {
    try {
      await auth.fetchMe()
    } catch {
      await auth.logout()
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    if (!auth.isVerified) {
      return '/verify-email'
    }

    return homeByRole(auth.role)
  }

  const requiresAuth = Boolean(to.meta.roles) || Boolean(to.meta.requiresAuth)

  if (requiresAuth && !auth.isAuthenticated) {
    return '/login'
  }

  if (auth.isAuthenticated && !auth.isVerified && to.name !== 'verify-email') {
    return '/verify-email'
  }

  if (to.name === 'verify-email' && auth.isAuthenticated && auth.isVerified) {
    return homeByRole(auth.role)
  }

  if (!to.meta.roles) {
    return true
  }

  if (!to.meta.roles.includes(auth.role)) {
    return homeByRole(auth.role)
  }

  return true
})

export default router
