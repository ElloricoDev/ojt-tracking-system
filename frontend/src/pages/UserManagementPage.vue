<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import ConfirmActionModal from '../components/ui/ConfirmActionModal.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { adminService } from '../services/adminService'

const showModal = ref(false)
const showDeleteModal = ref(false)
const isEditMode = ref(false)
const selectedUserId = ref(null)
const editingUserId = ref(null)
const currentlyVerified = ref(false)
const roles = ref([])
const companies = ref([])

const form = reactive({
  name: '',
  email: '',
  phone: '',
  role_id: '',
  password: '',
  password_confirmation: '',
  is_active: true,
  send_verification_email: true,
  mark_email_verified: false,
  student_school: '',
  student_course: '',
  student_required_hours: 500,
  student_completed_hours: 0,
  student_internship_status: 'pending',
  supervisor_company_id: '',
  supervisor_position: '',
})

const headers = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'role', label: 'Role' },
  { key: 'profile', label: 'Profile' },
  { key: 'is_active', label: 'Active' },
  { key: 'actions', label: 'Actions' },
]

const usersTable = usePaginatedResource(() => adminService.users())
const createUser = useAsyncAction()
const updateUserAction = useAsyncAction()
const deleteUserAction = useAsyncAction()

const selectedRole = computed(() => roles.value.find((role) => role.id === Number(form.role_id)) || null)
const isStudentRole = computed(() => selectedRole.value?.name === 'student')
const isSupervisorRole = computed(() => selectedRole.value?.name === 'supervisor')
const canSubmit = computed(() => !isSupervisorRole.value || companies.value.length > 0)
const modalTitle = computed(() => (isEditMode.value ? 'Edit User' : 'Create User'))
const submitLabel = computed(() => (isEditMode.value ? 'Update' : 'Save'))
const actionLoading = computed(() => createUser.loading.value || updateUserAction.loading.value)

const loadRoles = async () => {
  roles.value = await adminService.roles()

  if (!form.role_id && roles.value.length) {
    form.role_id = roles.value[0].id
  }
}

const loadCompanies = async () => {
  const payload = await adminService.companies({ per_page: 1000 })
  companies.value = payload?.data || []

  if (!form.supervisor_company_id && companies.value.length) {
    form.supervisor_company_id = companies.value[0].id
  }
}

const load = async () => {
  await Promise.all([usersTable.load(), loadRoles(), loadCompanies()])
}

const resetForm = () => {
  Object.assign(form, {
    name: '',
    email: '',
    phone: '',
    role_id: roles.value[0]?.id || '',
    password: '',
    password_confirmation: '',
    is_active: true,
    send_verification_email: true,
    mark_email_verified: false,
    student_school: '',
    student_course: '',
    student_required_hours: 500,
    student_completed_hours: 0,
    student_internship_status: 'pending',
    supervisor_company_id: companies.value[0]?.id || '',
    supervisor_position: '',
  })
}

const openCreateModal = () => {
  isEditMode.value = false
  editingUserId.value = null
  currentlyVerified.value = false
  resetForm()
  showModal.value = true
}

const openEditModal = (row) => {
  isEditMode.value = true
  editingUserId.value = row.id
  currentlyVerified.value = Boolean(row.email_verified_at)

  Object.assign(form, {
    name: row.name || '',
    email: row.email || '',
    phone: row.phone || '',
    role_id: row.role?.id || roles.value[0]?.id || '',
    password: '',
    password_confirmation: '',
    is_active: Boolean(row.is_active),
    send_verification_email: false,
    mark_email_verified: false,
    student_school: row.student?.school || '',
    student_course: row.student?.course || '',
    student_required_hours: Number(row.student?.required_hours ?? 500),
    student_completed_hours: Number(row.student?.completed_hours ?? 0),
    student_internship_status: row.student?.internship_status || 'pending',
    supervisor_company_id: row.supervisor?.company_id || companies.value[0]?.id || '',
    supervisor_position: row.supervisor?.position || '',
  })

  showModal.value = true
}

const buildPayload = (forUpdate = false) => {
  const payload = {
    name: form.name,
    email: form.email,
    phone: form.phone || null,
    role_id: Number(form.role_id),
    is_active: form.is_active,
  }

  if (!forUpdate || form.password) {
    payload.password = form.password
    payload.password_confirmation = form.password_confirmation
  }

  if (!forUpdate) {
    payload.send_verification_email = form.send_verification_email
    payload.mark_email_verified = form.mark_email_verified
  } else {
    if (form.send_verification_email) {
      payload.send_verification_email = true
    }

    if (form.mark_email_verified) {
      payload.mark_email_verified = true
    }
  }

  if (isStudentRole.value) {
    payload.student_profile = {
      school: form.student_school,
      course: form.student_course,
      required_hours: Number(form.student_required_hours),
      completed_hours: Number(form.student_completed_hours),
      internship_status: form.student_internship_status,
    }
  }

  if (isSupervisorRole.value) {
    payload.supervisor_profile = {
      company_id: Number(form.supervisor_company_id),
      position: form.supervisor_position || null,
    }
  }

  return payload
}

const create = async () => {
  await createUser.run(async () => {
    await adminService.createUser(buildPayload(false))
    showModal.value = false
    resetForm()
    await usersTable.load()
  }, {
    successMessage: 'User created successfully.',
    errorMessage: 'Failed to create user.',
  })
}

const update = async () => {
  if (!editingUserId.value) return

  await updateUserAction.run(async () => {
    await adminService.updateUser(editingUserId.value, buildPayload(true))
    showModal.value = false
    editingUserId.value = null
    isEditMode.value = false
    resetForm()
    await usersTable.load()
  }, {
    successMessage: 'User updated successfully.',
    errorMessage: 'Failed to update user.',
  })
}

const submit = async () => {
  if (isEditMode.value) {
    await update()
    return
  }

  await create()
}

const requestRemove = (id) => {
  selectedUserId.value = id
  showDeleteModal.value = true
}

const remove = async () => {
  if (!selectedUserId.value) return

  await deleteUserAction.run(async () => {
    await adminService.deleteUser(selectedUserId.value)
    await usersTable.load()
    selectedUserId.value = null
  }, {
    successMessage: 'User deleted successfully.',
    errorMessage: 'Failed to delete user.',
  })
}

onMounted(load)
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="User Management" subtitle="Manage admin, supervisor, and student accounts." icon="users">
      <template #actions>
        <button class="w-full rounded-lg bg-slate-900 px-4 py-2 text-white sm:w-auto" @click="openCreateModal">Add User</button>
      </template>
    </PageHeader>

    <BaseCard>
      <p v-if="usersTable.loading.value" class="mb-3 text-sm text-slate-500">Loading users...</p>
      <BaseTable :headers="headers" :rows="usersTable.items.value">
        <template #col-name="{ row }">
          <span class="break-words">{{ row.name }}</span>
        </template>

        <template #col-email="{ row }">
          <span class="break-all">{{ row.email }}</span>
        </template>

        <template #col-role="{ row }">
          {{ row.role?.name || '-' }}
        </template>

        <template #col-profile="{ row }">
          <span v-if="row.role?.name === 'student'" class="break-words">{{ row.student?.school || 'Missing profile' }}</span>
          <span v-else-if="row.role?.name === 'supervisor'" class="break-words">{{ row.supervisor?.company_name || 'Missing profile' }}</span>
          <span v-else>-</span>
        </template>

        <template #col-is_active="{ row }">
          {{ row.is_active ? 'Yes' : 'No' }}
        </template>

        <template #col-actions="{ row }">
          <div class="flex flex-wrap gap-2">
            <button class="rounded bg-sky-100 px-3 py-1 text-xs font-medium text-sky-700 sm:text-sm" @click="openEditModal(row)">Edit</button>
            <button class="rounded bg-rose-100 px-3 py-1 text-xs font-medium text-rose-700 sm:text-sm" @click="requestRemove(row.id)">Delete</button>
          </div>
        </template>
      </BaseTable>
    </BaseCard>

    <BaseModal v-model="showModal" :title="modalTitle">
      <form class="space-y-4" @submit.prevent="submit">
        <div class="grid gap-3 sm:grid-cols-2">
          <input v-model="form.name" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Name" required />
          <input v-model="form.email" type="email" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Email" required />
          <input v-model="form.phone" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Phone" />
        </div>

        <select v-model="form.role_id" class="w-full rounded border border-slate-300 px-3 py-2" required>
          <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
        </select>

        <div v-if="isStudentRole" class="space-y-3 rounded-lg border border-cyan-100 bg-cyan-50/40 p-3">
          <p class="text-sm font-medium text-cyan-900">Student Profile</p>
          <div class="grid gap-3 sm:grid-cols-2">
            <input v-model="form.student_school" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="School" required />
            <input v-model="form.student_course" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Course" required />
            <input
              v-model.number="form.student_required_hours"
              type="number"
              min="1"
              class="w-full rounded border border-slate-300 px-3 py-2"
              placeholder="Required hours"
              required
            />
            <input
              v-model.number="form.student_completed_hours"
              type="number"
              min="0"
              class="w-full rounded border border-slate-300 px-3 py-2"
              placeholder="Completed hours"
            />
            <select v-model="form.student_internship_status" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2">
              <option value="pending">Pending</option>
              <option value="active">Active</option>
              <option value="on_hold">On Hold</option>
              <option value="completed">Completed</option>
            </select>
          </div>
        </div>

        <div v-if="isSupervisorRole" class="space-y-3 rounded-lg border border-amber-100 bg-amber-50/40 p-3">
          <p class="text-sm font-medium text-amber-900">Supervisor Profile</p>
          <p v-if="!companies.length" class="text-sm text-rose-600">
            No companies found. Create a company first before adding supervisor users.
          </p>
          <div class="grid gap-3 sm:grid-cols-2">
            <select v-model="form.supervisor_company_id" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" required>
              <option v-for="company in companies" :key="company.id" :value="company.id">{{ company.company_name }}</option>
            </select>
            <input v-model="form.supervisor_position" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Position (optional)" />
          </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <input
            v-model="form.password"
            type="password"
            class="w-full rounded border border-slate-300 px-3 py-2"
            :placeholder="isEditMode ? 'Password (leave blank to keep current)' : 'Password'"
            :required="!isEditMode"
          />
          <input
            v-model="form.password_confirmation"
            type="password"
            class="w-full rounded border border-slate-300 px-3 py-2"
            :placeholder="isEditMode ? 'Confirm password (if changing)' : 'Confirm password'"
            :required="!isEditMode || Boolean(form.password)"
          />
        </div>

        <label class="flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
          <input v-model="form.is_active" type="checkbox" />
          Active account
        </label>
        <label class="flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
          <input v-model="form.send_verification_email" type="checkbox" :disabled="form.mark_email_verified" />
          {{ isEditMode ? 'Send verification email now' : 'Send verification email' }}
        </label>
        <label class="flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
          <input v-model="form.mark_email_verified" type="checkbox" />
          Mark email as verified now
        </label>
        <p v-if="isEditMode" class="text-xs text-slate-500">
          Current verification status: {{ currentlyVerified ? 'Verified' : 'Not verified' }}
        </p>

        <div class="flex justify-end">
          <button
            class="w-full rounded bg-slate-900 px-4 py-2 text-white disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
            type="submit"
            :disabled="actionLoading || !canSubmit"
          >
            {{ actionLoading ? 'Saving...' : submitLabel }}
          </button>
        </div>
      </form>
    </BaseModal>

    <ConfirmActionModal
      v-model="showDeleteModal"
      title="Delete User"
      message="Are you sure you want to delete this user account?"
      confirm-text="Delete"
      :danger="true"
      @confirm="remove"
    />
  </div>
</template>
