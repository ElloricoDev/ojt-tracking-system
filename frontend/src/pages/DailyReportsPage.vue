<script setup>
import { computed, onMounted, reactive } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { useAuthStore } from '../stores/auth'
import { reportService } from '../services/reportService'

const auth = useAuthStore()

const isStudent = computed(() => auth.role === 'student')

const reportsTable = usePaginatedResource(async () => {
  return isStudent.value ? reportService.list() : reportService.supervisorList()
})

const submitAction = useAsyncAction()

const form = reactive({
  report_date: new Date().toISOString().slice(0, 10),
  description: '',
  tasks_completed: '',
  attachments: [],
})

const headers = computed(() => {
  const base = [
    { key: 'report_date', label: 'Date' },
    { key: 'description', label: 'Description' },
    { key: 'tasks_completed', label: 'Tasks' },
    { key: 'status', label: 'Status' },
  ]

  if (!isStudent.value) {
    return [{ key: 'student_name', label: 'Intern' }, ...base]
  }

  return base
})

const rows = computed(() =>
  reportsTable.items.value.map((row) => ({
    ...row,
    student_name: row.student?.name || 'N/A',
  })),
)

const handleFiles = (event) => {
  form.attachments = Array.from(event.target.files)
}

const submit = async () => {
  await submitAction.run(async () => {
    const res = await reportService.create(form)
    submitAction.message.value = res.message || 'Daily report submitted.'
    form.description = ''
    form.tasks_completed = ''
    form.attachments = []
    await reportsTable.load()
  }, {
    errorMessage: 'Failed to submit daily report.',
    clearMessage: false,
  })
}

onMounted(reportsTable.load)
</script>

<template>
  <div class="space-y-5">
    <PageHeader
      title="Daily Reports"
      :subtitle="isStudent ? 'Submit your daily internship accomplishments.' : 'Review intern submissions.'"
    />

    <FeedbackAlert :message="reportsTable.error.value" type="error" />
    <FeedbackAlert :message="submitAction.message.value" type="success" />
    <FeedbackAlert :message="submitAction.error.value" type="error" />

    <BaseCard v-if="isStudent">
      <template #title>Submit Daily Report</template>

      <form class="grid gap-3 md:grid-cols-2" @submit.prevent="submit">
        <label class="md:col-span-1">
          <span class="mb-1 block text-sm text-slate-600">Report Date</span>
          <input v-model="form.report_date" type="date" class="w-full rounded border border-slate-300 px-3 py-2" required />
        </label>

        <label class="md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Description</span>
          <textarea v-model="form.description" class="w-full rounded border border-slate-300 px-3 py-2" rows="3" required />
        </label>

        <label class="md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Tasks Completed</span>
          <textarea v-model="form.tasks_completed" class="w-full rounded border border-slate-300 px-3 py-2" rows="3" required />
        </label>

        <label class="md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Attachments</span>
          <input type="file" multiple @change="handleFiles" />
        </label>

        <div class="md:col-span-2 flex items-center gap-3">
          <button class="rounded bg-slate-900 px-4 py-2 text-white" type="submit" :disabled="submitAction.loading.value">
            {{ submitAction.loading.value ? 'Submitting...' : 'Submit Report' }}
          </button>
        </div>
      </form>
    </BaseCard>

    <BaseCard>
      <template #title>{{ isStudent ? 'My Daily Reports' : 'Intern Daily Reports' }}</template>
      <p v-if="reportsTable.loading.value" class="mb-3 text-sm text-slate-500">Loading...</p>
      <BaseTable :headers="headers" :rows="rows" />
    </BaseCard>
  </div>
</template>
