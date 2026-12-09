<script setup lang="ts">
import { computed } from 'vue'
import { Loader2 } from 'lucide-vue-next'
import { cn } from '@/utils/cn'

interface Props {
  variant?: 'primary' | 'dark' | 'outline' | 'ghost' | 'danger'
  size?: 'sm' | 'md' | 'lg'
  type?: 'button' | 'submit' | 'reset'
  disabled?: boolean
  loading?: boolean
  block?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  type: 'button',
  disabled: false,
  loading: false,
  block: false,
})

const classes = computed(() => {
  const base =
    'inline-flex items-center justify-center gap-2 font-medium rounded-xl transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB]/40 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer select-none'

  const variants: Record<string, string> = {
    primary: 'bg-[#2563EB] text-white hover:bg-[#1D4ED8] shadow-xs',
    dark: 'bg-[#171717] text-white hover:bg-[#262626] shadow-xs',
    outline: 'border border-[#E5E5E5] bg-white text-[#171717] hover:bg-[#FAFAF9] hover:border-[#D4D4D4]',
    ghost: 'bg-transparent text-[#171717] hover:bg-[#F5F5F4]',
    danger: 'bg-red-600 text-white hover:bg-red-700 shadow-xs',
  }

  const sizes: Record<string, string> = {
    sm: 'h-9 px-3.5 text-sm',
    md: 'h-11 px-5 text-sm',
    lg: 'h-12 px-6 text-base',
  }

  return cn(base, variants[props.variant], sizes[props.size], props.block && 'w-full')
})
</script>

<template>
  <button :type="type" :disabled="disabled || loading" :class="classes">
    <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
    <slot />
  </button>
</template>
