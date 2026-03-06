<script setup>
import { onMounted, ref } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import { adminService } from '../services/adminService'

const students = ref([])
const supervisors = ref([])

const studentHeaders = [
  { key: 'name', label: 'Student' },
  { key: 'school', label: 'School' },
  { key: 'course', label: 'Course' },
  { key: 'completed_hours', label: 'Completed Hours' },
  { key: 'internship_status', label: 'Status' },
]

const supervisorHeaders = [
  { key: 'name', label: 'Supervisor' },
  { key: 'company', label: 'Company' },
  { key: 'position', label: 'Position' },
]

const load = async () => {
  const [studentsRes, supervisorsRes] = await Promise.all([
    adminService.students(),
    adminService.supervisors(),
  ])

  students.value = (studentsRes.data || []).map((row) => ({
    ...row,
    name: row.user?.name,
  }))

  supervisors.value = (supervisorsRes.data || []).map((row) => ({
    ...row,
    name: row.user?.name,
    company: row.company?.company_name,
  }))
}

onMounted(load)
</script>

<template>
  <div class="space-y-5">
    <h2 class="text-2xl font-bold text-slate-900">Intern Management</h2>

    <BaseCard>
      <template #title>Students</template>
      <BaseTable :headers="studentHeaders" :rows="students" />
    </BaseCard>

    <BaseCard>
      <template #title>Supervisors</template>
      <BaseTable :headers="supervisorHeaders" :rows="supervisors" />
    </BaseCard>
  </div>
</template>
