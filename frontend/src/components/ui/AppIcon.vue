<script setup>
import { computed } from 'vue'

const props = defineProps({
  name: {
    type: String,
    required: true,
  },
  size: {
    type: [Number, String],
    default: 18,
  },
  className: {
    type: String,
    default: '',
  },
})

const icons = {
  dashboard: [
    'M4 5h7v7H4z',
    'M13 5h7v4h-7z',
    'M13 11h7v8h-7z',
    'M4 14h7v5H4z',
  ],
  assignment: [
    'M8 7h8',
    'M8 12h8',
    'M8 17h8',
    'M4 7h.01',
    'M4 12h.01',
    'M4 17h.01',
  ],
  company: [
    'M3 21h18',
    'M5 21V7l7-4 7 4v14',
    'M9 10h.01',
    'M15 10h.01',
    'M9 14h.01',
    'M15 14h.01',
  ],
  users: [
    'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
    'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
    'M22 21v-2a4 4 0 0 0-3-3.87',
    'M16 3.13a4 4 0 0 1 0 7.75',
  ],
  settings: [
    'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z',
    'M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8.92 4a1.65 1.65 0 0 0 1-1.51V2a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15Z',
  ],
  reports: [
    'M3 3v18h18',
    'M7 15v-3',
    'M12 15V9',
    'M17 15V6',
  ],
  dtr: [
    'M8 2v4',
    'M16 2v4',
    'M3 10h18',
    'M5 6h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z',
  ],
  dailyReport: [
    'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z',
    'M14 2v6h6',
    'M8 13h8',
    'M8 17h8',
    'M8 9h2',
  ],
  logout: [
    'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4',
    'M16 17l5-5-5-5',
    'M21 12H9',
  ],
  menu: [
    'M4 6h16',
    'M4 12h16',
    'M4 18h16',
  ],
  admin: [
    'M12 3l9 4.5-9 4.5-9-4.5L12 3Z',
    'M4.5 10.5V15c0 2.5 3.5 4.5 7.5 4.5s7.5-2 7.5-4.5v-4.5',
  ],
  supervisor: [
    'M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2',
    'M8.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
    'M17 11l2 2 4-4',
  ],
  student: [
    'M4 19.5V18a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v1.5',
    'M12 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
    'M6 6.5h12',
  ],
  file: [
    'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z',
    'M14 2v6h6',
  ],
  clock: [
    'M12 6v6l4 2',
    'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',
  ],
  checkCircle: [
    'M9 12l2 2 4-4',
    'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',
  ],
  alertCircle: [
    'M12 8v4',
    'M12 16h.01',
    'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',
  ],
  plus: [
    'M12 5v14',
    'M5 12h14',
  ],
  edit: [
    'M12 20h9',
    'M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z',
  ],
  trash: [
    'M3 6h18',
    'M8 6V4h8v2',
    'M6 6l1 14h10l1-14',
  ],
  mail: [
    'M4 6h16v12H4z',
    'M4 8l8 6 8-6',
  ],
  refresh: [
    'M20 11a8 8 0 1 0 2 5',
    'M20 4v7h-7',
  ],
}

const paths = computed(() => icons[props.name] || icons.alertCircle)
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    :class="['shrink-0', className]"
    aria-hidden="true"
  >
    <path v-for="(path, index) in paths" :key="`${name}-${index}`" :d="path" />
  </svg>
</template>
