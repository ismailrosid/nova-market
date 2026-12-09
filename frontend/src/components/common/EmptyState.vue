<script setup lang="ts">
import { PackageOpen } from 'lucide-vue-next'

interface Props {
  title: string
  description?: string
}

defineProps<Props>()
</script>

<template>
  <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#E5E5E5] bg-white px-6 py-14 text-center">
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAFAF9] text-[#737373]">
      <PackageOpen class="h-6 w-6" />
    </div>
    <h3 class="mt-4 text-base font-semibold text-[#171717]">{{ title }}</h3>
    <p v-if="description" class="mt-1.5 max-w-sm text-sm text-[#737373]">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5">
      <slot name="action" />
    </div>
  </div>
</template>
