<script setup>
import { useIcon } from '@/js/components/icon'

defineProps({
  name: { type: String, default: 'info' },
  size: { type: Number, default: 18 },
})
const { PATHS } = useIcon()
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <template v-if="name === 'access'">
      <circle class="access-icon-ring" cx="12" cy="12" r="9" stroke-width="2.2" />
      <circle class="access-icon-head" cx="12" cy="6.5" r="2.2" />
      <path class="access-icon-person" d="M5.5 9.5Q12 11.5 18.5 9.5M12 10.5v7m0 0-2 4m2-4 2 4" stroke-width="2.8" />
    </template>
    <path v-else :d="PATHS[name] || PATHS.info" />
  </svg>
</template>
