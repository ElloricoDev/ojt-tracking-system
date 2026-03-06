<script setup>
import { computed, onMounted, ref } from 'vue'
import dayjs from 'dayjs'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import InputConfirmModal from '../components/ui/InputConfirmModal.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { useGeolocation } from '../composables/useGeolocation'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { useAuthStore } from '../stores/auth'
import { dtrService } from '../services/dtrService'

const auth = useAuthStore()
const { getCurrentCoordinates } = useGeolocation()

const isStudent = computed(() => auth.role === 'student')
const isSupervisor = computed(() => auth.role === 'supervisor')

const dataSource = usePaginatedResource(async () => {
  if (isStudent.value) {
    return dtrService.history()
  }

  if (isSupervisor.value) {
    return dtrService.pending()
  }

  return { data: [] }
})

const action = useAsyncAction()
const showRejectModal = ref(false)
const rejectTargetId = ref(null)

const headers = computed(() => {
  const base = [
    { key: 'date', label: 'Date' },
    { key: 'student_name', label: 'Student' },
    { key: 'time_in', label: 'Time In' },
    { key: 'time_out', label: 'Time Out' },
    { key: 'total_hours', label: 'Hours' },
    { key: 'status', label: 'Status' },
  ]

  if (isStudent.value) {
    return [
      ...base.filter((column) => column.key !== 'student_name'),
      { key: 'review_notes', label: 'Supervisor Notes' },
    ]
  }

  return [...base, { key: 'actions', label: 'Actions' }]
})

const rows = computed(() =>
  dataSource.items.value.map((row) => ({
    ...row,
    student_name: row.student?.name || row.student_name,
    time_in: row.time_in ? dayjs(row.time_in).format('hh:mm A') : '-',
    time_out: row.time_out ? dayjs(row.time_out).format('hh:mm A') : '-',
    review_notes: row.status === 'rejected'
      ? (row.rejection_remarks || 'Rejected. No remarks provided.')
      : '-',
  })),
)

const refresh = async () => {
  await dataSource.load()
}

const timeIn = async () => {
  await action.run(async () => {
    const geo = await getCurrentCoordinates()
    const res = await dtrService.timeIn({ ...geo })
    action.message.value = res.message
    await refresh()
  }, {
    errorMessage: 'Time-in failed.',
    clearMessage: false,
  })
}

const timeOut = async () => {
  await action.run(async () => {
    const res = await dtrService.timeOut({})
    action.message.value = res.message
    await refresh()
  }, {
    errorMessage: 'Time-out failed.',
    clearMessage: false,
  })
}

const approve = async (id) => {
  await action.run(async () => {
    await dtrService.approve(id)
    action.message.value = 'DTR approved.'
    await refresh()
  }, {
    errorMessage: 'Failed to approve DTR.',
    clearMessage: false,
  })
}

const requestReject = (id) => {
  rejectTargetId.value = id
  showRejectModal.value = true
}

const reject = async (remarks) => {
  if (!rejectTargetId.value) return

  await action.run(async () => {
    await dtrService.reject(rejectTargetId.value, remarks)
    action.message.value = 'DTR rejected.'
    rejectTargetId.value = null
    await refresh()
  }, {
    errorMessage: 'Failed to reject DTR.',
    clearMessage: false,
  })
}

onMounted(refresh)
</script>

<template>
  <div class="space-y-5">
    <PageHeader
      title="DTR Page"
      :subtitle="isSupervisor ? 'Review and decide pending attendance logs.' : 'Track attendance and rendered hours.'"
      icon="dtr"
    />

    <BaseCard v-if="isStudent" class="space-y-4">
      <template #title>Attendance Actions</template>
      <div class="flex flex-wrap gap-3">
        <button class="rounded-lg bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-500" @click="timeIn" :disabled="action.loading.value">
          Time In
        </button>
        <button class="rounded-lg bg-amber-600 px-4 py-2 text-white hover:bg-amber-500" @click="timeOut" :disabled="action.loading.value">
          Time Out
        </button>
      </div>
    </BaseCard>

    <BaseCard>
      <template #title>{{ isSupervisor ? 'Pending DTR Approvals' : 'DTR History' }}</template>

      <p v-if="dataSource.loading.value" class="mb-3 text-sm text-slate-500">Loading...</p>

      <BaseTable :headers="headers" :rows="rows">
        <template #col-status="{ row }">
          <span
            class="rounded px-2 py-1 text-xs font-medium"
            :class="row.status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700'"
          >
            {{ row.status }}
          </span>
        </template>

        <template #col-review_notes="{ row }">
          <span class="text-sm text-slate-700">{{ row.review_notes }}</span>
        </template>

        <template #col-actions="{ row }">
          <div v-if="isSupervisor" class="flex gap-2">
            <button class="rounded bg-emerald-100 px-3 py-1 text-emerald-700" @click="approve(row.id)">Approve</button>
            <button class="rounded bg-rose-100 px-3 py-1 text-rose-700" @click="requestReject(row.id)">Reject</button>
          </div>
        </template>
      </BaseTable>
    </BaseCard>

    <InputConfirmModal
      v-model="showRejectModal"
      title="Reject DTR Log"
      message="Provide remarks explaining why this DTR entry is being rejected."
      label="Rejection remarks"
      placeholder="Enter remarks for the student"
      confirm-text="Reject DTR"
      @confirm="reject"
    />
  </div>
</template>
