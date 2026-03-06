<script setup>
import { computed, onMounted } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatCard from '../components/ui/StatCard.vue'
import { useDashboardStore } from '../stores/dashboard'

const dashboard = useDashboardStore()

onMounted(() => {
  dashboard.loadSupervisor()
})

const stats = computed(() => dashboard.data?.stats || {})
const interns = computed(() => dashboard.data?.interns || [])
const reports = computed(() => dashboard.data?.recent_reports || [])

const internHeaders = [
  { key: 'name', label: 'Intern' },
  { key: 'school', label: 'School' },
  { key: 'course', label: 'Course' },
  { key: 'completed_hours', label: 'Completed Hours' },
]

const reportHeaders = [
  { key: 'report_date', label: 'Date' },
  { key: 'student_name', label: 'Intern' },
  { key: 'status', label: 'Status' },
]

const reportRows = computed(() =>
  reports.value.map((report) => ({
    ...report,
    student_name: report.student?.name || 'N/A',
  })),
)
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="Supervisor Dashboard" subtitle="Review intern activity and pending attendance decisions." icon="supervisor" />

    <div class="grid gap-4 md:grid-cols-3">
      <StatCard label="Assigned Interns" :value="stats.assigned_interns || 0" icon="users" accent="from-cyan-500 to-sky-500" />
      <StatCard label="Pending Approvals" :value="stats.pending_approvals || 0" icon="assignment" accent="from-amber-500 to-orange-500" />
      <StatCard label="Late Attendance" :value="stats.late_attendance || 0" icon="clock" accent="from-rose-500 to-red-500" />
    </div>

    <BaseCard>
      <template #title>Assigned Interns</template>
      <BaseTable :headers="internHeaders" :rows="interns">
        <template #col-name="{ row }">
          {{ row.user?.name || row.name }}
        </template>
      </BaseTable>
    </BaseCard>

    <BaseCard>
      <template #title>Recent Daily Reports</template>
      <BaseTable :headers="reportHeaders" :rows="reportRows" />
    </BaseCard>
  </div>
</template>
