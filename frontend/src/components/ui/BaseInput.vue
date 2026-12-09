<script setup lang="ts">
import { computed, useId } from 'vue'
import { cn } from '@/utils/cn'

interface Props {
  modelValue?: string | number | null
  label?: string
  type?: string
  placeholder?: string
  error?: string
  required?: boolean
  disabled?: boolean
  id?: string
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  type: 'text',
  required: false,
  disabled: false,
})

const generatedId = useId()
const inputId = computed(() => props.id || generatedId)

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()
</script>

<template>
  <div class="space-y-1.5">
    <label v-if="label" :for="inputId" class="block text-sm font-medium text-[#171717]">
      {{ label }} <span v-if="required" class="text-red-500">*</span>
    </label>
    <input
      :id="inputId"
      :type="type"
      :value="modelValue ?? ''"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      :class="
        cn(
          'h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-[#171717] placeholder:text-[#737373]/70 transition-colors focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20 focus:border-[#2563EB] disabled:bg-[#FAFAF9] disabled:opacity-60',
          error ? 'border-red-500' : 'border-[#E5E5E5]'
        )
      "
      @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
    <p v-if="error" class="text-xs text-red-600">{{ error }}</p>
  </div>
</template>
