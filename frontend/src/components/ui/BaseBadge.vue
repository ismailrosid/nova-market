<script setup lang="ts">
import { computed } from 'vue'
import { cn } from '@/utils/cn'

interface Props {
  variant?: 'default' | 'primary' | 'success' | 'warning' | 'danger' | 'dark'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'default',
})

const badgeClass = computed(() => {
  const variants: Record<string, string> = {
    default: 'bg-[#F5F5F4] text-[#525252] border-[#E5E5E5]',
    primary: 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20',
    success: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    warning: 'bg-amber-50 text-amber-700 border-amber-200',
    danger: 'bg-red-50 text-red-700 border-red-200',
    dark: 'bg-[#171717] text-white border-[#171717]',
  }
  return cn(
    'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium',
    variants[props.variant]
  )
})
</script>

<template>
  <span :class="badgeClass">
    <slot />
  </span>
</template>
