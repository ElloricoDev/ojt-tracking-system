<script setup>
import { computed, onMounted } from 'vue'
import dayjs from 'dayjs'
import LineChart from '../components/charts/LineChart.vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatCard from '../components/ui/StatCard.vue'
import { useDashboardStore } from '../stores/dashboard'

const dashboard = useDashboardStore()

onMounted(() => {
  dashboard.loadStudent()
})

const student = computed(() => dashboard.data?.student || {})
const attendance = computed(() => dashboard.data?.attendance || {})
const recentLogs = computed(() => dashboard.data?.recent_logs || [])
const recentLogRows = computed(() =>
  recentLogs.value.map((row) => ({
    ...row,
    time_in: formatTo12Hour(row.time_in),
    time_out: formatTo12Hour(row.time_out),
  })),
)
const totalRenderedHours = computed(() => Number(attendance.value.total_rendered_hours || 0).toFixed(2))

const formatTo12Hour = (value) => {
  if (!value) return '-'

  const normalizedValue = typeof value === 'string' && value.length <= 8
    ? `2000-01-01 ${value}`
    : value

  const parsed = dayjs(normalizedValue)
  return parsed.isValid() ? parsed.format('hh:mm A') : value
}

const attendanceChart = computed(() => ({
  labels: recentLogs.value.map((log) => log.date),
  datasets: [
    {
      label: 'Rendered Hours',
      data: recentLogs.value.map((log) => Number(log.total_hours || 0)),
      borderColor: '#0f766e',
      backgroundColor: 'rgba(15, 118, 110, 0.2)',
    },
  ],
}))

const headers = [
  { key: 'date', label: 'Date' },
  { key: 'time_in', label: 'Time In' },
  { key: 'time_out', label: 'Time Out' },
  { key: 'total_hours', label: 'Hours' },
  { key: 'status', label: 'Status' },
]
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="Student Dashboard" subtitle="Track hours rendered, attendance, and progress." icon="student" />

    <div class="grid gap-4 md:grid-cols-5">
      <StatCard label="Required Hours" :value="student.required_hours || 0" icon="clock" accent="from-cyan-500 to-sky-500" />
      <StatCard label="Total Time" :value="totalRenderedHours" icon="reports" accent="from-blue-500 to-cyan-500" />
      <StatCard label="Completed Hours" :value="student.completed_hours || 0" icon="checkCircle" accent="from-emerald-500 to-teal-500" />
      <StatCard label="Remaining Hours" :value="student.remaining_hours || 0" icon="assignment" accent="from-indigo-500 to-blue-500" />
      <StatCard label="Late Count" :value="attendance.late_count || 0" icon="alertCircle" accent="from-rose-500 to-orange-500" />
    </div>

    <BaseCard>
      <template #title>Attendance Trend</template>
      <LineChart :chart-data="attendanceChart" />
    </BaseCard>

    <BaseCard>
      <template #title>Recent DTR Logs</template>
      <BaseTable :headers="headers" :rows="recentLogRows" />
    </BaseCard>
  </div>
</template>
