<script setup lang="ts">
import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-vue-next'

interface Props {
  label: string
  field: string
  sortBy: string
  sortDir: 'asc' | 'desc'
}

defineProps<Props>()

const emit = defineEmits<{
  sort: [field: string]
}>()
</script>

<template>
  <button
    type="button"
    class="inline-flex items-center gap-1.5 font-medium uppercase tracking-wider text-xs transition-colors hover:text-[#171717] cursor-pointer select-none"
    :class="sortBy === field ? 'text-[#2563EB]' : 'text-[#737373]'"
    @click="emit('sort', field)"
  >
    <span>{{ label }}</span>
    <ArrowUp v-if="sortBy === field && sortDir === 'asc'" class="h-3.5 w-3.5" />
    <ArrowDown v-else-if="sortBy === field && sortDir === 'desc'" class="h-3.5 w-3.5" />
    <ArrowUpDown v-else class="h-3.5 w-3.5 opacity-45" />
  </button>
</template>
