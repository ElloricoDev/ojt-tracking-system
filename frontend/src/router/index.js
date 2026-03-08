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
    meta: { layout: 'auth', guestOnly: true, title: 'Login' },
  },
  {
    path: '/verify-email',
    name: 'verify-email',
    component: VerifyEmailPage,
    meta: { layout: 'auth', requiresAuth: true, title: 'Verify Email' },
  },
  {
    path: '/admin/dashboard',
    name: 'admin-dashboard',
    component: AdminDashboardPage,
    meta: { roles: ['admin'], title: 'Admin Dashboard' },
  },
  {
    path: '/supervisor/dashboard',
    name: 'supervisor-dashboard',
    component: SupervisorDashboardPage,
    meta: { roles: ['supervisor'], title: 'Supervisor Dashboard' },
  },
  {
    path: '/student/dashboard',
    name: 'student-dashboard',
    component: StudentDashboardPage,
    meta: { roles: ['student', 'intern'], title: 'Student Dashboard' },
  },
  {
    path: '/dtr',
    name: 'dtr',
    component: DtrPage,
    meta: { roles: ['student', 'intern', 'supervisor'], title: 'DTR Logs' },
  },
  {
    path: '/daily-reports',
    name: 'daily-reports',
    component: DailyReportsPage,
    meta: { roles: ['student', 'intern', 'supervisor'], title: 'Daily Reports' },
  },
  {
    path: '/assignment-management',
    name: 'assignment-management',
    component: InternManagementPage,
    meta: { roles: ['admin'], title: 'Assignment Management' },
  },
  {
    path: '/intern-management',
    redirect: '/assignment-management',
  },
  {
    path: '/company-management',
    name: 'company-management',
    component: CompanyManagementPage,
    meta: { roles: ['admin'], title: 'Company Management' },
  },
  {
    path: '/user-management',
    name: 'user-management',
    component: UserManagementPage,
    meta: { roles: ['admin'], title: 'User Management' },
  },
  {
    path: '/system-settings',
    name: 'system-settings',
    component: SystemSettingsPage,
    meta: { roles: ['admin'], title: 'System Settings' },
  },
  {
    path: '/reports',
    name: 'reports',
    component: ReportsPage,
    meta: { roles: ['admin'], title: 'Reports' },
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

const APP_TITLE = 'OJT DTR Tracking System'
const TAB_ICON_BY_ROUTE = {
  login: '🔐',
  'verify-email': '✉️',
  'admin-dashboard': '📊',
  'supervisor-dashboard': '🧑‍💼',
  'student-dashboard': '🎓',
  dtr: '🕒',
  'daily-reports': '📝',
  'assignment-management': '🧩',
  'company-management': '🏢',
  'user-management': '👥',
  'system-settings': '⚙️',
  reports: '📁',
}

const homeByRole = (role) => {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'supervisor') return '/supervisor/dashboard'
  if (role === 'intern') return '/student/dashboard'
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

router.afterEach((to) => {
  const title = to.meta?.title || 'Dashboard'
  const icon = TAB_ICON_BY_ROUTE[to.name] || '📘'
  document.title = `${icon} ${title} | ${APP_TITLE}`
})

export default router
