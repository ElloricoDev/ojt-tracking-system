<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import dayjs from 'dayjs'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import CivilServiceDtrTable from '../components/dtr/CivilServiceDtrTable.vue'
import InputConfirmModal from '../components/ui/InputConfirmModal.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { useAuthStore } from '../stores/auth'
import { dtrService } from '../services/dtrService'

const auth = useAuthStore()
const action = useAsyncAction()

const isStudent = computed(() => auth.role === 'student' || auth.role === 'intern')
const isSupervisor = computed(() => auth.role === 'supervisor')

const month = ref(dayjs().format('YYYY-MM'))
const currentTime = ref(dayjs())
let currentTimeTimer = null
const monthlyRows = ref([])
const monthlySummary = ref({
  total_hours: 0,
  overtime_hours: 0,
  late_days: 0,
  missing_timeout_days: 0,
})

const supervisorDataSource = usePaginatedResource(async () => {
  if (isSupervisor.value) {
    return dtrService.pending()
  }

  return { data: [] }
})

const showRejectModal = ref(false)
const rejectTargetId = ref(null)
const showPastProgressModal = ref(false)
const pastProgressForm = ref({
  date: dayjs().subtract(1, 'day').format('YYYY-MM-DD'),
  am_in: '08:00',
  am_out: '12:00',
  pm_in: '13:00',
  pm_out: '17:00',
  remarks: '',
})

const supervisorHeaders = [
  { key: 'date', label: 'Date' },
  { key: 'student_name', label: 'Student' },
  { key: 'time_in', label: 'Time In' },
  { key: 'time_out', label: 'Time Out' },
  { key: 'total_hours', label: 'Hours' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: 'Actions' },
]

const supervisorRows = computed(() =>
  supervisorDataSource.items.value.map((row) => ({
    ...row,
    student_name: row.student?.name || '-',
    time_in: row.time_in ? dayjs(row.time_in).format('hh:mm A') : '-',
    time_out: row.time_out ? dayjs(row.time_out).format('hh:mm A') : '-',
  })),
)

const isCurrentMonthSelected = computed(() => {
  const selectedMonth = dayjs(`${month.value}-01`)
  return selectedMonth.isValid() && selectedMonth.isSame(currentTime.value, 'month')
})

const formatTo12Hour = (value) => {
  if (!value) return '-'

  const normalizedValue = typeof value === 'string' && value.length <= 8
    ? `2000-01-01 ${value}`
    : value

  const parsed = dayjs(normalizedValue)
  return parsed.isValid() ? parsed.format('hh:mm A') : value
}

const todayRow = computed(() => {
  if (!isCurrentMonthSelected.value) {
    return null
  }

  const todayDay = currentTime.value.date()
  return monthlyRows.value.find((row) => Number(row.day) === todayDay) || null
})

const isMorningWindow = computed(() => currentTime.value.hour() < 12)
const isAfternoonWindow = computed(() => !isMorningWindow.value)
const hasPmOnlySession = computed(() => {
  const row = todayRow.value

  if (!row) {
    return false
  }

  return !row.am_in && !row.am_out && (!!row.pm_in || !!row.pm_out)
})
const hasAmIn = computed(() => !!todayRow.value?.am_in)
const hasAmOut = computed(() => !!todayRow.value?.am_out)
const hasPmIn = computed(() => !!todayRow.value?.pm_in)
const hasPmOut = computed(() => !!todayRow.value?.pm_out)
const isDayComplete = computed(() => hasPmOut.value)

const canMorningTimeIn = computed(() =>
  isCurrentMonthSelected.value
  && isMorningWindow.value
  && !isDayComplete.value
  && !hasAmIn.value,
)

const canMorningTimeOut = computed(() =>
  isCurrentMonthSelected.value
  && isMorningWindow.value
  && !isDayComplete.value
  && hasAmIn.value
  && !hasAmOut.value,
)

const canAfternoonTimeIn = computed(() =>
  isCurrentMonthSelected.value
  && isAfternoonWindow.value
  && !isDayComplete.value
  && !hasPmIn.value
  && !(hasAmIn.value && !hasAmOut.value),
)

const canAfternoonTimeOut = computed(() =>
  isCurrentMonthSelected.value
  && isAfternoonWindow.value
  && !isDayComplete.value
  && ((hasPmIn.value && !hasPmOut.value) || (hasAmIn.value && !hasAmOut.value && !hasPmIn.value)),
)

const attendanceWindowHint = computed(() => {
  if (!isCurrentMonthSelected.value) {
    return 'Select the current month to use live attendance buttons.'
  }

  if (isMorningWindow.value) {
    return 'Morning buttons are active from 12:00 AM to 11:59 AM. PM buttons unlock at 12:00 PM.'
  }

  return 'PM buttons are active from 12:00 PM onward. If AM was missed, this will be treated as a PM-only session.'
})

const todayAttendanceState = computed(() => {
  if (!isCurrentMonthSelected.value) {
    return 'Select current month to view today status.'
  }

  if (!todayRow.value) {
    if (isAfternoonWindow.value) {
      return 'No AM attendance logged yet. PM-only session can be recorded this afternoon.'
    }

    return 'No attendance row for today yet.'
  }

  const row = todayRow.value

  if (!row.am_in && !row.pm_in) {
    if (isAfternoonWindow.value) {
      return 'No AM attendance logged. PM-only session is available.'
    }

    return 'Not yet timed in.'
  }

  if (hasPmOnlySession.value && !row.pm_out) {
    return 'PM-only session in progress.'
  }

  if (hasPmOnlySession.value && row.pm_out) {
    return 'PM-only session completed.'
  }

  if (row.pm_out) {
    return 'Day completed.'
  }

  if (row.am_in && !row.am_out) {
    return 'Timed in (AM session open).'
  }

  if (row.pm_in && !row.pm_out) {
    return 'Timed in (PM session open).'
  }

  return 'Attendance in progress.'
})

const loadStudentMonthly = async () => {
  const payload = await dtrService.monthly(month.value)
  monthlyRows.value = payload.rows || []
  monthlySummary.value = payload.summary || monthlySummary.value
}

const upsertRecordRow = (record) => {
  if (!record?.date) return

  const recordDate = dayjs(record.date)
  if (!recordDate.isValid()) return

  const selectedMonth = dayjs(`${month.value}-01`)
  if (!selectedMonth.isValid() || !recordDate.isSame(selectedMonth, 'month')) {
    return
  }

  const row = {
    day: recordDate.date(),
    date: recordDate.format('YYYY-MM-DD'),
    am_in: record.am_in ?? null,
    am_out: record.am_out ?? null,
    pm_in: record.pm_in ?? null,
    pm_out: record.pm_out ?? null,
    total_hours: Number(record.total_hours || 0),
    overtime_hours: Number(record.overtime_hours || 0),
    remarks: record.remarks ?? null,
    status: record.status ?? 'incomplete',
  }

  const index = monthlyRows.value.findIndex((item) => Number(item.day) === Number(row.day))
  if (index >= 0) {
    monthlyRows.value[index] = { ...monthlyRows.value[index], ...row }
    return
  }

  monthlyRows.value = [...monthlyRows.value, row].sort((a, b) => Number(a.day) - Number(b.day))
}

const refresh = async () => {
  if (isStudent.value) {
    await loadStudentMonthly()
    return
  }

  if (isSupervisor.value) {
    await supervisorDataSource.load()
  }
}

const timeIn = async () => {
  await action.run(async () => {
    const res = await dtrService.timeIn({})
    action.message.value = res.message
    month.value = dayjs().format('YYYY-MM')
    upsertRecordRow(res.data)
    await loadStudentMonthly()
    return res
  }, {
    errorMessage: 'Time-in failed.',
    clearMessage: false,
  })
}

const timeOut = async () => {
  await action.run(async () => {
    const res = await dtrService.timeOut({})
    action.message.value = res.message
    month.value = dayjs().format('YYYY-MM')
    upsertRecordRow(res.data)
    await loadStudentMonthly()
    return res
  }, {
    errorMessage: 'Time-out failed.',
    clearMessage: false,
  })
}

const exportPdf = async () => {
  await action.run(async () => {
    await dtrService.monthlyPdf(month.value)
    return { message: 'Civil Service DTR PDF generated.' }
  }, {
    errorMessage: 'PDF export failed.',
  })
}

const openPastProgressModal = () => {
  pastProgressForm.value = {
    date: dayjs().subtract(1, 'day').format('YYYY-MM-DD'),
    am_in: '08:00',
    am_out: '12:00',
    pm_in: '13:00',
    pm_out: '17:00',
    remarks: '',
  }
  showPastProgressModal.value = true
}

const submitPastProgress = async () => {
  await action.run(async () => {
    const payload = { ...pastProgressForm.value }
    const response = await dtrService.addPastProgress(payload)
    action.message.value = response.message
    month.value = dayjs(payload.date).format('YYYY-MM')
    showPastProgressModal.value = false
    await loadStudentMonthly()
    return response
  }, {
    errorMessage: 'Failed to add past progress.',
    clearMessage: false,
  })
}

const clearAmSession = () => {
  pastProgressForm.value.am_in = ''
  pastProgressForm.value.am_out = ''
}

const clearPmSession = () => {
  pastProgressForm.value.pm_in = ''
  pastProgressForm.value.pm_out = ''
}

const approve = async (id) => {
  await action.run(async () => {
    await dtrService.approve(id)
    action.message.value = 'DTR approved.'
    await supervisorDataSource.load()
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
    await supervisorDataSource.load()
  }, {
    errorMessage: 'Failed to reject DTR.',
    clearMessage: false,
  })
}

onMounted(refresh)

onMounted(() => {
  currentTimeTimer = window.setInterval(() => {
    currentTime.value = dayjs()
  }, 30000)
})

onUnmounted(() => {
  if (currentTimeTimer !== null) {
    window.clearInterval(currentTimeTimer)
    currentTimeTimer = null
  }
})
</script>

<template>
  <div class="space-y-5">
    <PageHeader
      title="DTR"
      :subtitle="isSupervisor ? 'Review pending attendance logs.' : 'Civil Service Form 48 auto-generated from attendance logs.'"
      icon="dtr"
    />

    <template v-if="isStudent">
      <BaseCard class="space-y-4">
        <template #title>Attendance Actions</template>

        <div class="grid gap-3 md:grid-cols-2">
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
            <p class="font-semibold text-slate-800">Today Attendance Status</p>
            <p class="mt-1 text-xs text-slate-500">{{ todayAttendanceState }}</p>
            <p class="mt-1">AM In: {{ formatTo12Hour(todayRow?.am_in) }}</p>
            <p>AM Out: {{ formatTo12Hour(todayRow?.am_out) }}</p>
            <p>PM In: {{ formatTo12Hour(todayRow?.pm_in) }}</p>
            <p>PM Out: {{ formatTo12Hour(todayRow?.pm_out) }}</p>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
            <p class="font-semibold text-slate-800">Monthly Summary</p>
            <p class="mt-1">Total Hours: {{ Number(monthlySummary.total_hours || 0).toFixed(2) }}</p>
            <p>Overtime Hours: {{ Number(monthlySummary.overtime_hours || 0).toFixed(2) }}</p>
            <p>Late Days: {{ monthlySummary.late_days || 0 }}</p>
            <p>Missing Timeout Days: {{ monthlySummary.missing_timeout_days || 0 }}</p>
          </div>
        </div>

        <div class="flex flex-wrap items-end gap-3">
          <button
            class="rounded-lg bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-500 disabled:cursor-not-allowed disabled:bg-emerald-300"
            :disabled="action.loading.value || !canMorningTimeIn"
            @click="timeIn"
          >
            Morning Time In
          </button>
          <button
            class="rounded-lg bg-amber-600 px-4 py-2 text-white hover:bg-amber-500 disabled:cursor-not-allowed disabled:bg-amber-300"
            :disabled="action.loading.value || !canMorningTimeOut"
            @click="timeOut"
          >
            Morning Time Out
          </button>
          <button
            class="rounded-lg bg-blue-700 px-4 py-2 text-white hover:bg-blue-600 disabled:cursor-not-allowed disabled:bg-blue-300"
            :disabled="action.loading.value || !canAfternoonTimeIn"
            @click="timeIn"
          >
            PM Time In
          </button>
          <button
            class="rounded-lg bg-violet-700 px-4 py-2 text-white hover:bg-violet-600 disabled:cursor-not-allowed disabled:bg-violet-300"
            :disabled="action.loading.value || !canAfternoonTimeOut"
            @click="timeOut"
          >
            PM Time Out
          </button>
          <button class="rounded-lg bg-cyan-700 px-4 py-2 text-white hover:bg-cyan-600" :disabled="action.loading.value" @click="openPastProgressModal">
            Add Past Progress
          </button>
          <div class="ml-auto flex flex-wrap items-center gap-2">
            <label for="month" class="text-sm font-medium text-slate-600">Month</label>
            <input id="month" v-model="month" type="month" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @change="loadStudentMonthly">
            <button class="rounded-lg bg-slate-800 px-4 py-2 text-white hover:bg-slate-700" :disabled="action.loading.value" @click="exportPdf">
              Export CSC PDF
            </button>
          </div>
        </div>

        <p class="text-xs text-slate-500">
          {{ attendanceWindowHint }}
        </p>
      </BaseCard>

      <BaseCard>
        <template #title>Civil Service Form No. 48 (Monthly View)</template>
        <CivilServiceDtrTable :rows="monthlyRows" />
      </BaseCard>
    </template>

    <template v-else-if="isSupervisor">
      <BaseCard>
        <template #title>Pending DTR Approvals</template>

        <p v-if="supervisorDataSource.loading.value" class="mb-3 text-sm text-slate-500">Loading...</p>

        <BaseTable :headers="supervisorHeaders" :rows="supervisorRows">
          <template #col-status="{ row }">
            <span class="rounded px-2 py-1 text-xs font-medium bg-slate-100 text-slate-700">
              {{ row.status }}
            </span>
          </template>

          <template #col-actions="{ row }">
            <div class="flex gap-2">
              <button class="rounded bg-emerald-100 px-3 py-1 text-emerald-700" @click="approve(row.id)">Approve</button>
              <button class="rounded bg-rose-100 px-3 py-1 text-rose-700" @click="requestReject(row.id)">Reject</button>
            </div>
          </template>
        </BaseTable>
      </BaseCard>
    </template>

    <InputConfirmModal
      v-model="showRejectModal"
      title="Reject DTR Log"
      message="Provide remarks explaining why this DTR entry is being rejected."
      label="Rejection remarks"
      placeholder="Enter remarks for the student"
      confirm-text="Reject DTR"
      @confirm="reject"
    />

    <BaseModal v-model="showPastProgressModal" title="Add Past Progress">
      <div class="space-y-3">
        <p class="text-sm text-slate-600">
          Add attendance for a past date. This will create raw attendance logs and regenerate the DTR row.
        </p>

        <div class="grid gap-3 md:grid-cols-2">
          <label class="text-sm text-slate-700">
            Date
            <input v-model="pastProgressForm.date" type="date" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
          </label>
          <div class="flex items-end justify-end">
            <button
              type="button"
              class="rounded border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
              @click="clearAmSession"
            >
              Clear AM
            </button>
          </div>
          <label class="text-sm text-slate-700">
            AM In
            <input v-model="pastProgressForm.am_in" type="time" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
          </label>
          <label class="text-sm text-slate-700">
            AM Out
            <input v-model="pastProgressForm.am_out" type="time" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
          </label>
          <div class="flex items-end justify-start md:justify-end">
            <button
              type="button"
              class="rounded border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
              @click="clearPmSession"
            >
              Clear PM
            </button>
          </div>
          <div />
          <label class="text-sm text-slate-700">
            PM In
            <input v-model="pastProgressForm.pm_in" type="time" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
          </label>
          <label class="text-sm text-slate-700">
            PM Out
            <input v-model="pastProgressForm.pm_out" type="time" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
          </label>
        </div>

        <label class="text-sm text-slate-700">
          Remarks (optional)
          <textarea
            v-model="pastProgressForm.remarks"
            rows="3"
            class="mt-1 w-full rounded border border-slate-300 px-3 py-2"
            placeholder="Example: January backfill from company attendance sheet"
          />
        </label>

        <div class="flex justify-end gap-2 pt-2">
          <button class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700" @click="showPastProgressModal = false">
            Cancel
          </button>
          <button class="rounded bg-cyan-700 px-4 py-2 text-sm text-white hover:bg-cyan-600" :disabled="action.loading.value" @click="submitPastProgress">
            Save Past Progress
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
