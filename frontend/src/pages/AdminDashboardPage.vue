<script setup>
import { computed, onMounted } from 'vue'
import BarChart from '../components/charts/BarChart.vue'
import LineChart from '../components/charts/LineChart.vue'
import DoughnutChart from '../components/charts/DoughnutChart.vue'
import BaseCard from '../components/ui/BaseCard.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatCard from '../components/ui/StatCard.vue'
import { useDashboardStore } from '../stores/dashboard'

const dashboard = useDashboardStore()

onMounted(() => {
  dashboard.loadAdmin()
})

const stats = computed(() => dashboard.data?.stats || {})
const totalRenderedHours = computed(() => Number(stats.value.total_rendered_hours || 0).toFixed(2))

const attendanceData = computed(() => {
  const trends = dashboard.data?.charts?.attendance_trends || []

  return {
    labels: trends.map((item) => item.date),
    datasets: [
      {
        label: 'Rendered Hours',
        data: trends.map((item) => Number(item.rendered_hours || 0)),
        borderColor: '#0f766e',
        backgroundColor: 'rgba(15, 118, 110, 0.2)',
      },
    ],
  }
})

const lateData = computed(() => {
  const trends = dashboard.data?.charts?.late_statistics || []

  return {
    labels: trends.map((item) => item.date),
    datasets: [
      {
        label: 'Late Count',
        data: trends.map((item) => Number(item.late_count || 0)),
        backgroundColor: '#f97316',
      },
    ],
  }
})

const hoursData = computed(() => {
  const distribution = dashboard.data?.charts?.hours_distribution || {}

  return {
    labels: ['Rendered', 'Required'],
    datasets: [
      {
        data: [Number(distribution.rendered_hours || 0), Number(distribution.required_hours || 0)],
        backgroundColor: ['#0f766e', '#1e293b'],
      },
    ],
  }
})
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="Admin Dashboard" subtitle="Monitor users, attendance, and OJT performance trends." icon="admin" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
      <StatCard label="Total Students" :value="stats.total_students || 0" icon="student" accent="from-cyan-500 to-teal-500" />
      <StatCard label="Total Supervisors" :value="stats.total_supervisors || 0" icon="supervisor" accent="from-indigo-500 to-blue-500" />
      <StatCard label="Active Internships" :value="stats.active_internships || 0" icon="assignment" accent="from-emerald-500 to-lime-500" />
      <StatCard label="Attendance Logs" :value="stats.attendance_logs || 0" icon="dtr" accent="from-amber-500 to-orange-500" />
      <StatCard label="Late Attendance" :value="stats.late_attendance || 0" icon="clock" accent="from-rose-500 to-red-500" />
      <StatCard label="Rendered Hours" :value="totalRenderedHours" icon="reports" accent="from-sky-500 to-cyan-500" />
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
      <BaseCard>
        <template #title>Attendance Trends</template>
        <LineChart :chart-data="attendanceData" />
      </BaseCard>

      <BaseCard>
        <template #title>Late Statistics</template>
        <BarChart :chart-data="lateData" />
      </BaseCard>
    </div>

    <BaseCard>
      <template #title>Total Rendered Hours</template>
      <DoughnutChart :chart-data="hoursData" />
    </BaseCard>
  </div>
</template>
