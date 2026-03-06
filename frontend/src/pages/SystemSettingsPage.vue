<script setup>
import { onMounted } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { adminService } from '../services/adminService'

const settingsTable = usePaginatedResource(() => adminService.settings(), (payload) => payload?.data || [])
const saveSettings = useAsyncAction()

const save = async () => {
  await saveSettings.run(async () => {
    const payload = settingsTable.items.value.map((setting) => ({
      key: setting.key,
      value: setting.value,
      type: setting.type || 'string',
    }))

    const res = await adminService.updateSettings(payload)
    settingsTable.items.value = res.data || []
    saveSettings.message.value = res.message || 'Settings updated.'
  }, {
    errorMessage: 'Failed to update settings.',
    clearMessage: false,
  })
}

onMounted(settingsTable.load)
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="System Settings" subtitle="Configure global behavior for attendance and reporting." />

    <FeedbackAlert :message="settingsTable.error.value" type="error" />
    <FeedbackAlert :message="saveSettings.message.value" type="success" />
    <FeedbackAlert :message="saveSettings.error.value" type="error" />

    <BaseCard>
      <div class="space-y-3">
        <div v-if="settingsTable.loading.value" class="text-sm text-slate-500">Loading settings...</div>

        <div v-for="setting in settingsTable.items.value" :key="setting.id" class="grid gap-2 md:grid-cols-[280px_1fr]">
          <label class="self-center text-sm font-medium text-slate-700">{{ setting.key }}</label>
          <input v-model="setting.value" class="w-full rounded border border-slate-300 px-3 py-2" />
        </div>

        <div class="flex items-center gap-3 pt-2">
          <button class="rounded bg-slate-900 px-4 py-2 text-white" @click="save" :disabled="saveSettings.loading.value">
            {{ saveSettings.loading.value ? 'Saving...' : 'Save Settings' }}
          </button>
        </div>
      </div>
    </BaseCard>
  </div>
</template>
