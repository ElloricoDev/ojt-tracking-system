<script setup>
import { onMounted, reactive, ref } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import FeedbackAlert from '../components/ui/FeedbackAlert.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import { useAsyncAction } from '../composables/useAsyncAction'
import { usePaginatedResource } from '../composables/usePaginatedResource'
import { adminService } from '../services/adminService'

const showModal = ref(false)

const form = reactive({
  company_name: '',
  address: '',
  industry: '',
  contact_person: '',
  contact_email: '',
})

const headers = [
  { key: 'company_name', label: 'Company' },
  { key: 'address', label: 'Address' },
  { key: 'industry', label: 'Industry' },
  { key: 'contact_person', label: 'Contact Person' },
  { key: 'contact_email', label: 'Email' },
]

const table = usePaginatedResource(() => adminService.companies())
const createCompany = useAsyncAction()

const resetForm = () => {
  Object.assign(form, {
    company_name: '',
    address: '',
    industry: '',
    contact_person: '',
    contact_email: '',
  })
}

const create = async () => {
  await createCompany.run(async () => {
    await adminService.createCompany(form)
    resetForm()
    showModal.value = false
    await table.load()
  }, {
    successMessage: 'Company created successfully.',
    errorMessage: 'Failed to create company.',
  })
}

onMounted(table.load)
</script>

<template>
  <div class="space-y-5">
    <PageHeader title="Company Management" subtitle="Manage internship partner companies.">
      <template #actions>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-white" @click="showModal = true">Add Company</button>
      </template>
    </PageHeader>

    <FeedbackAlert :message="table.error.value" type="error" />
    <FeedbackAlert :message="createCompany.message.value" type="success" />
    <FeedbackAlert :message="createCompany.error.value" type="error" />

    <BaseCard>
      <p v-if="table.loading.value" class="mb-3 text-sm text-slate-500">Loading companies...</p>
      <BaseTable :headers="headers" :rows="table.items.value" />
    </BaseCard>

    <BaseModal v-model="showModal" title="Create Company">
      <form class="space-y-3" @submit.prevent="create">
        <input v-model="form.company_name" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Company name" required />
        <input v-model="form.address" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Address" required />
        <input v-model="form.industry" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Industry" />
        <input v-model="form.contact_person" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Contact person" required />
        <input v-model="form.contact_email" type="email" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Contact email" required />
        <div class="flex justify-end">
          <button class="rounded bg-slate-900 px-4 py-2 text-white" type="submit" :disabled="createCompany.loading.value">
            {{ createCompany.loading.value ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
