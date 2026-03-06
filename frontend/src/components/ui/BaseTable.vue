<script setup>
defineProps({
  headers: {
    type: Array,
    required: true,
  },
  rows: {
    type: Array,
    default: () => [],
  },
})
</script>

<template>
  <div class="overflow-x-auto rounded-xl border border-slate-200">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
      <thead class="bg-slate-50">
        <tr>
          <th
            v-for="header in headers"
            :key="header.key"
            class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase"
          >
            {{ header.label }}
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 bg-white">
        <tr v-if="!rows.length">
          <td :colspan="headers.length" class="px-4 py-6 text-center text-slate-400">No data available.</td>
        </tr>
        <tr v-for="(row, index) in rows" :key="row.id || index">
          <td v-for="header in headers" :key="header.key" class="px-4 py-3 text-slate-700">
            <slot :name="`col-${header.key}`" :row="row">
              {{ row[header.key] }}
            </slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
