<script setup>
defineProps({ name: String })
const line = {
  user: 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM3.5 21v-2a4 4 0 0 1 4-4h9a4 4 0 0 1 4 4v2Z',
  home: 'M3.5 9.5 12 2.5l8.500 7V21h-17ZM9 21v-8h6v8',
  users: 'M9 11.500a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM1.500 20.500v-2a4 4 0 0 1 4-4h7a4 4 0 0 1 4 4v2M16 3.700a4 4 0 0 1 0 7.700M19 14.700a4 4 0 0 1 3.500 4v1.800',
  search: 'M10 16.500a6.500 6.500 0 1 0 0-13 6.500 6.500 0 0 0 0 13ZM15 15l6 6',
  exit: 'M9 21H4V3h5M15 7l5 5-5 5M20 12H9',
}
const solid = {
  dots: 'M5 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z',
  edit: 'M3 17.250V21h3.750L17.810 9.940l-3.750-3.750ZM20.710 7.040a1 1 0 0 0 0-1.410l-2.340-2.340a1 1 0 0 0-1.410 0l-1.830 1.830 3.750 3.750Z',
  trash: 'M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6ZM19 4h-3.500l-1-1h-5l-1 1H5v2h14Z',
  check: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-2 15-5-5 1.410-1.410L10 14.170l7.590-7.590L19 8Z',
  panel: 'M4 3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Zm2 4h3v10H6Z',
}
</script>

<template>
  <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
    <path v-if="line[name]" :d="line[name]" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" />
    <path v-else :d="solid[name]" fill="currentColor" fill-rule="evenodd" />
  </svg>
</template>
