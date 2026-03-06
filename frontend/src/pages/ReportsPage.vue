<script setup>
import BaseCard from '../components/ui/BaseCard.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { useFileDownload } from '../composables/useFileDownload'
import { adminService } from '../services/adminService'

const exporter = useAsyncAction()
const { saveBlob } = useFileDownload()

const runExport = async (fetcher, fileName) => {
  await exporter.run(async () => {
    const blob = await fetcher()
    saveBlob(blob, fileName)
  }, {
    successMessage: `${fileName} downloaded.`,
    errorMessage: 'Export failed.',
  })
}

const exportActions = [
  { label: 'Export DTR (Excel)', run: () => runExport(adminService.exportDtrExcel, 'dtr-report.xlsx') },
  { label: 'Export Attendance (Excel)', run: () => runExport(adminService.exportAttendanceExcel, 'attendance-report.xlsx') },
  { label: 'Export Progress (Excel)', run: () => runExport(adminService.exportProgressExcel, 'student-progress-report.xlsx') },
  { label: 'Export DTR (PDF)', run: () => runExport(adminService.exportDtrPdf, 'dtr-report.pdf') },
]
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="Reports" subtitle="Export OJT and attendance reports for compliance and review." />

    <FeedbackAlert :message="exporter.message.value" type="success" />
    <FeedbackAlert :message="exporter.error.value" type="error" />

    <BaseCard>
      <template #title>Export Reports</template>
      <div class="grid gap-3 sm:grid-cols-2">
        <button
          v-for="action in exportActions"
          :key="action.label"
          class="rounded-lg bg-slate-900 px-4 py-2 text-white disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="exporter.loading.value"
          @click="action.run"
        >
          {{ exporter.loading.value ? 'Processing...' : action.label }}
        </button>
      </div>
    </BaseCard>
  </div>
</template>
