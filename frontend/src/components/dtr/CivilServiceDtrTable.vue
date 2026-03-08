<script setup>
import { computed } from 'vue'
import dayjs from 'dayjs'

const props = defineProps({
  rows: {
    type: Array,
    default: () => [],
  },
})

const cscRows = computed(() => props.rows || [])

const formatTo12Hour = (value) => {
  if (!value) return '-'

  const normalizedValue = typeof value === 'string' && value.length <= 8
    ? `2000-01-01 ${value}`
    : value

  const parsed = dayjs(normalizedValue)

  return parsed.isValid() ? parsed.format('hh:mm A') : value
}
</script>

<template>
  <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="min-w-[980px] w-full divide-y divide-slate-200 text-sm">
      <thead class="bg-slate-50">
        <tr>
          <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Day</th>
          <th colspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">AM</th>
          <th colspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">PM</th>
          <th colspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Undertime</th>
          <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Hours</th>
          <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">OT</th>
          <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Remarks</th>
        </tr>
        <tr>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Arrival</th>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Departure</th>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Arrival</th>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Departure</th>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">H</th>
          <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">M</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 bg-white">
        <tr v-if="!cscRows.length">
          <td colspan="10" class="px-4 py-6 text-center text-slate-400">No DTR rows available.</td>
        </tr>
        <tr v-for="row in cscRows" :key="row.day" class="hover:bg-slate-50/70">
          <td class="px-3 py-2 text-slate-700">{{ row.day }}</td>
          <td class="px-3 py-2 text-slate-700">{{ formatTo12Hour(row.am_in) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ formatTo12Hour(row.am_out) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ formatTo12Hour(row.pm_in) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ formatTo12Hour(row.pm_out) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ row.undertime_hours ?? '' }}</td>
          <td class="px-3 py-2 text-slate-700">{{ row.undertime_minutes ?? '' }}</td>
          <td class="px-3 py-2 text-slate-700">{{ Number(row.total_hours || 0).toFixed(2) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ Number(row.overtime_hours || 0).toFixed(2) }}</td>
          <td class="px-3 py-2 text-slate-700">{{ row.remarks || '-' }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
