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
  <div class="md:hidden space-y-3">
    <article
      v-for="(row, index) in rows"
      :key="row.id || `mobile-${index}`"
      class="surface-card rounded-xl p-4"
    >
      <div
        v-for="header in headers"
        :key="`mobile-cell-${header.key}`"
        class="grid grid-cols-[116px_1fr] items-start gap-2 border-t border-slate-100 py-2 first:border-t-0 first:pt-0"
      >
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ header.label }}</p>
        <div class="text-sm text-slate-800 break-words">
          <slot :name="`col-${header.key}`" :row="row">
            {{ row[header.key] }}
          </slot>
        </div>
      </div>
    </article>
    <div v-if="!rows.length" class="rounded-xl border border-dashed border-slate-300 bg-white/80 px-4 py-6 text-center text-sm text-slate-500">
      No data available.
    </div>
  </div>

  <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white/95 shadow-sm md:block">
    <table class="min-w-[680px] w-full divide-y divide-slate-200 text-sm">
      <thead class="sticky top-0 z-10 bg-slate-100/90 backdrop-blur">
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
        <tr v-for="(row, index) in rows" :key="row.id || index" class="transition-colors hover:bg-cyan-50/45">
          <td v-for="header in headers" :key="header.key" class="px-4 py-3 text-slate-700 align-top">
            <slot :name="`col-${header.key}`" :row="row">
              {{ row[header.key] }}
            </slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
