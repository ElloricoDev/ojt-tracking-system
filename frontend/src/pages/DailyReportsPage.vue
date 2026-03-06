<script setup>
import { computed, onMounted, reactive } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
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
    { key: 'attachments', label: 'Attachments' },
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
    attachments: row.attachments || [],
  })),
)

const attachmentName = (attachment) => {
  if (!attachment?.path) return 'Attachment'

  const parts = String(attachment.path).split('/')
  return parts[parts.length - 1] || 'Attachment'
}

const handleFiles = (event) => {
  form.attachments = Array.from(event.target.files)
}

const selectedFileNames = computed(() => form.attachments.map((file) => file.name))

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
      icon="dailyReport"
    />

    <BaseCard v-if="isStudent">
      <template #title>Submit Daily Report</template>

      <form class="grid gap-3 md:grid-cols-2" @submit.prevent="submit">
        <label class="min-w-0 md:col-span-1">
          <span class="mb-1 block text-sm text-slate-600">Report Date</span>
          <input v-model="form.report_date" type="date" class="w-full rounded border border-slate-300 px-3 py-2" required />
        </label>

        <label class="min-w-0 md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Description</span>
          <textarea v-model="form.description" class="w-full rounded border border-slate-300 px-3 py-2" rows="3" required />
        </label>

        <label class="min-w-0 md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Tasks Completed</span>
          <textarea v-model="form.tasks_completed" class="w-full rounded border border-slate-300 px-3 py-2" rows="3" required />
        </label>

        <label class="min-w-0 md:col-span-2">
          <span class="mb-1 block text-sm text-slate-600">Attachments</span>
          <input
            type="file"
            multiple
            class="block w-full rounded border border-slate-300 px-2 py-2 text-sm text-slate-600 file:mr-3 file:rounded file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-slate-700"
            @change="handleFiles"
          />
          <div v-if="selectedFileNames.length" class="mt-2 flex flex-wrap gap-2">
            <span
              v-for="(name, index) in selectedFileNames"
              :key="`${name}-${index}`"
              class="max-w-full break-all rounded bg-slate-100 px-2 py-1 text-xs text-slate-700"
            >
              {{ name }}
            </span>
          </div>
        </label>

        <div class="md:col-span-2 flex items-center gap-3">
          <button class="w-full rounded bg-slate-900 px-4 py-2 text-white sm:w-auto" type="submit" :disabled="submitAction.loading.value">
            {{ submitAction.loading.value ? 'Submitting...' : 'Submit Report' }}
          </button>
        </div>
      </form>
    </BaseCard>

    <BaseCard>
      <template #title>{{ isStudent ? 'My Daily Reports' : 'Intern Daily Reports' }}</template>
      <p v-if="reportsTable.loading.value" class="mb-3 text-sm text-slate-500">Loading...</p>
      <BaseTable :headers="headers" :rows="rows">
        <template #col-description="{ row }">
          <p class="max-w-full break-words whitespace-pre-line">{{ row.description }}</p>
        </template>

        <template #col-tasks_completed="{ row }">
          <p class="max-w-full break-words whitespace-pre-line">{{ row.tasks_completed }}</p>
        </template>

        <template #col-attachments="{ row }">
          <div v-if="row.attachments?.length" class="flex flex-wrap gap-2">
            <a
              v-for="(attachment, index) in row.attachments"
              :key="attachment.path || index"
              :href="attachment.url"
              target="_blank"
              rel="noopener noreferrer"
              class="max-w-full break-all rounded bg-sky-100 px-2 py-1 text-xs text-sky-700 hover:bg-sky-200"
            >
              {{ attachmentName(attachment) }}
            </a>
          </div>
          <span v-else class="text-slate-400">-</span>
        </template>
      </BaseTable>
    </BaseCard>
  </div>
</template>
