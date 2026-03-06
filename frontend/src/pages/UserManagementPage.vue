<script setup>
import { onMounted, reactive, ref } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import ConfirmActionModal from '../components/ui/ConfirmActionModal.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { adminService } from '../services/adminService'

const showModal = ref(false)
const showDeleteModal = ref(false)
const selectedUserId = ref(null)
const roles = ref([])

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
})

const headers = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'role', label: 'Role' },
  { key: 'is_active', label: 'Active' },
  { key: 'actions', label: 'Actions' },
]

const usersTable = usePaginatedResource(() => adminService.users())
const createUser = useAsyncAction()
const deleteUserAction = useAsyncAction()

const loadRoles = async () => {
  roles.value = await adminService.roles()

  if (!form.role_id && roles.value.length) {
    form.role_id = roles.value[0].id
  }
}

const load = async () => {
  await Promise.all([usersTable.load(), loadRoles()])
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
  })
}

const create = async () => {
  await createUser.run(async () => {
    await adminService.createUser({
      ...form,
      role_id: Number(form.role_id),
    })

    resetForm()
    showModal.value = false
    await usersTable.load()
  }, {
    successMessage: 'User created successfully.',
    errorMessage: 'Failed to create user.',
  })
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
    <PageHeader title="User Management" subtitle="Manage admin, supervisor, and student accounts.">
      <template #actions>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-white" @click="showModal = true">Add User</button>
      </template>
    </PageHeader>

    <FeedbackAlert :message="createUser.message.value || deleteUserAction.message.value || ''" type="success" />
    <FeedbackAlert :message="createUser.error.value || deleteUserAction.error.value || usersTable.error.value || ''" type="error" />

    <BaseCard>
      <p v-if="usersTable.loading.value" class="mb-3 text-sm text-slate-500">Loading users...</p>
      <BaseTable :headers="headers" :rows="usersTable.items.value">
        <template #col-role="{ row }">
          {{ row.role?.name || '-' }}
        </template>

        <template #col-is_active="{ row }">
          {{ row.is_active ? 'Yes' : 'No' }}
        </template>

        <template #col-actions="{ row }">
          <button class="rounded bg-rose-100 px-3 py-1 text-rose-700" @click="requestRemove(row.id)">Delete</button>
        </template>
      </BaseTable>
    </BaseCard>

    <BaseModal v-model="showModal" title="Create User">
      <form class="space-y-3" @submit.prevent="create">
        <input v-model="form.name" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Name" required />
        <input v-model="form.email" type="email" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Email" required />
        <input v-model="form.phone" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Phone" />

        <select v-model="form.role_id" class="w-full rounded border border-slate-300 px-3 py-2" required>
          <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
        </select>

        <input v-model="form.password" type="password" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Password" required />
        <input
          v-model="form.password_confirmation"
          type="password"
          class="w-full rounded border border-slate-300 px-3 py-2"
          placeholder="Confirm password"
          required
        />

        <label class="flex items-center gap-2 text-sm text-slate-600">
          <input v-model="form.is_active" type="checkbox" />
          Active account
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600">
          <input v-model="form.send_verification_email" type="checkbox" :disabled="form.mark_email_verified" />
          Send verification email
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600">
          <input v-model="form.mark_email_verified" type="checkbox" />
          Mark email as verified now
        </label>

        <div class="flex justify-end">
          <button class="rounded bg-slate-900 px-4 py-2 text-white" type="submit" :disabled="createUser.loading.value">
            {{ createUser.loading.value ? 'Saving...' : 'Save' }}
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
