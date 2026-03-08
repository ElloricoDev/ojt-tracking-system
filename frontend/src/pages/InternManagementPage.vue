<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import ConfirmActionModal from '../components/ui/ConfirmActionModal.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { adminService } from '../services/adminService'

const students = ref([])
const supervisors = ref([])
const companies = ref([])
const assignments = ref([])

const showFormModal = ref(false)
const showDeleteModal = ref(false)
const isEditMode = ref(false)
const selectedAssignmentId = ref(null)

const saveAction = useAsyncAction()
const deleteAction = useAsyncAction()

const form = reactive({
  student_id: '',
  supervisor_id: '',
  company_id: '',
  start_date: '',
  end_date: '',
  status: 'active',
})

const assignmentHeaders = [
  { key: 'student', label: 'Student' },
  { key: 'supervisor', label: 'Supervisor' },
  { key: 'company', label: 'Company' },
  { key: 'start_date', label: 'Start Date' },
  { key: 'end_date', label: 'End Date' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: 'Actions' },
]

const studentHeaders = [
  { key: 'name', label: 'Student' },
  { key: 'school', label: 'School' },
  { key: 'course', label: 'Course' },
  { key: 'internship_status', label: 'Status' },
]

const supervisorHeaders = [
  { key: 'name', label: 'Supervisor' },
  { key: 'company', label: 'Company' },
  { key: 'position', label: 'Position' },
]

const toDateInput = (value) => (value ? String(value).slice(0, 10) : '')
const today = () => new Date().toISOString().slice(0, 10)

const selectedSupervisor = computed(() =>
  supervisors.value.find((row) => Number(row.id) === Number(form.supervisor_id)) || null,
)

const selectedSupervisorCompanyName = computed(() =>
  selectedSupervisor.value?.company_name || 'No company linked',
)

const syncCompanyFromSupervisor = () => {
  form.company_id = selectedSupervisor.value?.company_id || ''
}

const resetForm = () => {
  Object.assign(form, {
    student_id: students.value[0]?.id || '',
    supervisor_id: supervisors.value[0]?.id || '',
    company_id: '',
    start_date: today(),
    end_date: '',
    status: 'active',
  })

  syncCompanyFromSupervisor()
}

const load = async () => {
  const [studentsRes, supervisorsRes, companiesRes, assignmentsRes] = await Promise.all([
    adminService.students({ per_page: 1000 }),
    adminService.supervisors({ per_page: 1000 }),
    adminService.companies({ per_page: 1000 }),
    adminService.assignments({ per_page: 1000 }),
  ])

  students.value = (studentsRes.data || []).map((row) => ({
    ...row,
    name: row.user?.name,
  }))

  supervisors.value = (supervisorsRes.data || []).map((row) => ({
    ...row,
    name: row.user?.name,
    company: row.company?.company_name,
    company_name: row.company?.company_name || 'No company',
  }))

  companies.value = companiesRes.data || []
  assignments.value = assignmentsRes.data || []

  if (!form.student_id || !form.supervisor_id || !form.company_id) {
    resetForm()
    return
  }

  syncCompanyFromSupervisor()
}

const openCreateModal = () => {
  isEditMode.value = false
  selectedAssignmentId.value = null
  resetForm()
  showFormModal.value = true
}

const openEditModal = (assignment) => {
  isEditMode.value = true
  selectedAssignmentId.value = assignment.id

  Object.assign(form, {
    student_id: assignment.student_id,
    supervisor_id: assignment.supervisor_id,
    company_id: '',
    start_date: toDateInput(assignment.start_date),
    end_date: toDateInput(assignment.end_date),
    status: assignment.status || 'active',
  })

  syncCompanyFromSupervisor()

  showFormModal.value = true
}

const buildPayload = () => ({
  student_id: Number(form.student_id),
  supervisor_id: Number(form.supervisor_id),
  company_id: Number(selectedSupervisor.value?.company_id || form.company_id || 0),
  start_date: form.start_date,
  end_date: form.end_date || null,
  status: form.status,
})

const save = async () => {
  await saveAction.run(async () => {
    if (!selectedSupervisor.value?.company_id) {
      throw new Error('Selected supervisor has no linked company.')
    }

    if (isEditMode.value && selectedAssignmentId.value) {
      await adminService.updateAssignment(selectedAssignmentId.value, buildPayload())
    } else {
      await adminService.createAssignment(buildPayload())
    }

    showFormModal.value = false
    await load()
  }, {
    successMessage: isEditMode.value ? 'Assignment updated successfully.' : 'Assignment created successfully.',
    errorMessage: isEditMode.value ? 'Failed to update assignment.' : 'Failed to create assignment.',
  })
}

const requestDelete = (id) => {
  selectedAssignmentId.value = id
  showDeleteModal.value = true
}

const remove = async () => {
  if (!selectedAssignmentId.value) return

  await deleteAction.run(async () => {
    await adminService.deleteAssignment(selectedAssignmentId.value)
    await load()
    selectedAssignmentId.value = null
  }, {
    successMessage: 'Assignment deleted successfully.',
    errorMessage: 'Failed to delete assignment.',
  })
}

watch(() => form.supervisor_id, () => {
  syncCompanyFromSupervisor()
})

onMounted(load)
</script>

<template>
  <div class="space-y-5">
    <PageHeader
      title="Assignment Management"
      subtitle="Connect students, supervisors, and companies with active OJT assignment records."
      icon="assignment"
    >
      <template #actions>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-white" @click="openCreateModal">Add Assignment</button>
      </template>
    </PageHeader>

    <BaseCard>
      <template #title>Assignments</template>
      <BaseTable :headers="assignmentHeaders" :rows="assignments">
        <template #col-student="{ row }">
          {{ row.student?.user?.name || '-' }}
        </template>
        <template #col-supervisor="{ row }">
          {{ row.supervisor?.user?.name || '-' }}
        </template>
        <template #col-company="{ row }">
          {{ row.company?.company_name || '-' }}
        </template>
        <template #col-start_date="{ row }">
          {{ toDateInput(row.start_date) || '-' }}
        </template>
        <template #col-end_date="{ row }">
          {{ toDateInput(row.end_date) || '-' }}
        </template>
        <template #col-status="{ row }">
          <span class="rounded bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ row.status }}</span>
        </template>
        <template #col-actions="{ row }">
          <div class="flex gap-2">
            <button class="rounded bg-sky-100 px-3 py-1 text-sky-700" @click="openEditModal(row)">Edit</button>
            <button class="rounded bg-rose-100 px-3 py-1 text-rose-700" @click="requestDelete(row.id)">Delete</button>
          </div>
        </template>
      </BaseTable>
    </BaseCard>

    <div class="grid gap-5 lg:grid-cols-2">
      <BaseCard>
        <template #title>Students</template>
        <BaseTable :headers="studentHeaders" :rows="students" />
      </BaseCard>

      <BaseCard>
        <template #title>Supervisors</template>
        <BaseTable :headers="supervisorHeaders" :rows="supervisors" />
      </BaseCard>
    </div>

    <BaseModal v-model="showFormModal" :title="isEditMode ? 'Edit Assignment' : 'Create Assignment'">
      <form class="space-y-3" @submit.prevent="save">
        <select v-model="form.student_id" class="w-full rounded border border-slate-300 px-3 py-2" required>
          <option v-for="student in students" :key="student.id" :value="student.id">
            {{ student.user?.name }} - {{ student.school }}
          </option>
        </select>

        <select v-model="form.supervisor_id" class="w-full rounded border border-slate-300 px-3 py-2" required>
          <option v-for="supervisor in supervisors" :key="supervisor.id" :value="supervisor.id">
            {{ supervisor.user?.name }} - {{ supervisor.company_name }}
          </option>
        </select>

        <input
          :value="selectedSupervisorCompanyName"
          class="w-full rounded border border-slate-300 bg-slate-100 px-3 py-2 text-slate-700"
          disabled
        />
        <p class="text-xs text-slate-500">
          Company is automatically linked from the selected supervisor.
        </p>

        <input v-model="form.start_date" type="date" class="w-full rounded border border-slate-300 px-3 py-2" required />
        <input v-model="form.end_date" type="date" class="w-full rounded border border-slate-300 px-3 py-2" />

        <select v-model="form.status" class="w-full rounded border border-slate-300 px-3 py-2">
          <option value="active">Active</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>

        <div class="flex justify-end">
          <button class="rounded bg-slate-900 px-4 py-2 text-white" type="submit" :disabled="saveAction.loading.value">
            {{ saveAction.loading.value ? 'Saving...' : (isEditMode ? 'Update' : 'Save') }}
          </button>
        </div>
      </form>
    </BaseModal>

    <ConfirmActionModal
      v-model="showDeleteModal"
      title="Delete Assignment"
      message="Are you sure you want to delete this assignment?"
      confirm-text="Delete"
      :danger="true"
      @confirm="remove"
    />
  </div>
</template>
