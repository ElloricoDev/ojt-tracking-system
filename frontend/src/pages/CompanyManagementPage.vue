<script setup>
import { onMounted, reactive, ref } from 'vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseModal from '../components/ui/BaseModal.vue'
import BaseTable from '../components/ui/BaseTable.vue'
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
    <PageHeader title="Company Management" subtitle="Manage internship partner companies." icon="company">
      <template #actions>
        <button class="w-full rounded-lg bg-slate-900 px-4 py-2 text-white sm:w-auto" @click="showModal = true">Add Company</button>
      </template>
    </PageHeader>

    <BaseCard>
      <p v-if="table.loading.value" class="mb-3 text-sm text-slate-500">Loading companies...</p>
      <BaseTable :headers="headers" :rows="table.items.value">
        <template #col-company_name="{ row }">
          <span class="break-words">{{ row.company_name }}</span>
        </template>

        <template #col-address="{ row }">
          <span class="break-words">{{ row.address }}</span>
        </template>

        <template #col-contact_person="{ row }">
          <span class="break-words">{{ row.contact_person }}</span>
        </template>

        <template #col-contact_email="{ row }">
          <span class="break-all">{{ row.contact_email }}</span>
        </template>
      </BaseTable>
    </BaseCard>

    <BaseModal v-model="showModal" title="Create Company">
      <form class="space-y-4" @submit.prevent="create">
        <div class="grid gap-3 sm:grid-cols-2">
          <input v-model="form.company_name" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Company name" required />
          <input v-model="form.address" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Address" required />
          <input v-model="form.industry" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Industry" />
          <input v-model="form.contact_person" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Contact person" required />
          <input v-model="form.contact_email" type="email" class="w-full rounded border border-slate-300 px-3 py-2 sm:col-span-2" placeholder="Contact email" required />
        </div>
        <div class="flex justify-end">
          <button class="w-full rounded bg-slate-900 px-4 py-2 text-white sm:w-auto" type="submit" :disabled="createCompany.loading.value">
            {{ createCompany.loading.value ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
