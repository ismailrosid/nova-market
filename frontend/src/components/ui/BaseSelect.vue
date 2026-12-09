<script setup lang="ts">
import { computed, ref } from 'vue'
import {
  SelectContent,
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  SelectPortal,
  SelectRoot,
  SelectTrigger,
  SelectValue,
  SelectViewport,
} from 'reka-ui'
import { Check, ChevronDown, Search } from 'lucide-vue-next'
import { cn } from '@/utils/cn'

export interface SelectOption {
  label: string
  value: string | number
}

interface Props {
  modelValue?: string | number | null
  options: SelectOption[]
  label?: string
  placeholder?: string
  required?: boolean
  disabled?: boolean
  searchable?: boolean
  size?: 'sm' | 'md'
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  placeholder: 'Select an option',
  required: false,
  disabled: false,
  searchable: undefined,
  size: 'md',
})

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
  change: [value: string | number]
}>()

const EMPTY_SENTINEL = '__empty__'
const searchQuery = ref('')

const showSearch = computed(() =>
  props.searchable !== undefined ? props.searchable : props.options.length > 5
)

const normalizedOptions = computed(() =>
  props.options.map((opt) => ({
    label: opt.label,
    rawValue: opt.value,
    strValue: opt.value === '' || opt.value === null || opt.value === undefined ? EMPTY_SENTINEL : String(opt.value),
  }))
)

const filteredOptions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return normalizedOptions.value
  return normalizedOptions.value.filter((opt) => opt.label.toLowerCase().includes(q))
})

const internalValue = computed({
  get() {
    if (props.modelValue === '' || props.modelValue === null || props.modelValue === undefined) {
      return EMPTY_SENTINEL
    }
    return String(props.modelValue)
  },
  set(val: string) {
    const match = normalizedOptions.value.find((o) => o.strValue === val)
    const nextValue = match ? match.rawValue : val === EMPTY_SENTINEL ? '' : val
    emit('update:modelValue', nextValue)
    emit('change', nextValue)
  },
})

const selectedLabel = computed(() => {
  const match = normalizedOptions.value.find((o) => o.strValue === internalValue.value)
  return match?.label ?? ''
})

function handleOpenChange(open: boolean) {
  if (!open) {
    searchQuery.value = ''
  }
}
</script>

<template>
  <div class="space-y-1.5">
    <label v-if="label" class="block text-sm font-medium text-[#171717]">
      {{ label }} <span v-if="required" class="text-red-500">*</span>
    </label>

    <SelectRoot v-model="internalValue" :disabled="disabled" @update:open="handleOpenChange">
      <SelectTrigger
        :class="
          cn(
            'flex w-full items-center justify-between gap-2 rounded-xl border border-[#E5E5E5] bg-white px-3.5 text-sm text-[#171717] transition-colors hover:border-[#D4D4D4] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer',
            size === 'sm' ? 'h-10' : 'h-11'
          )
        "
      >
        <SelectValue :placeholder="placeholder" class="truncate text-left">
          {{ selectedLabel || placeholder }}
        </SelectValue>
        <ChevronDown class="h-4 w-4 shrink-0 text-[#737373]" />
      </SelectTrigger>

      <SelectPortal>
        <SelectContent
          position="popper"
          :side-offset="6"
          class="z-[100] min-w-[var(--reka-select-trigger-width)] overflow-hidden rounded-xl border border-[#E5E5E5] bg-white shadow-lg"
        >
          <div v-if="showSearch" class="border-b border-[#E5E5E5] p-2">
            <div class="relative">
              <Search class="pointer-events-none absolute left-2.5 top-2.5 h-3.5 w-3.5 text-[#737373]" />
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Search..."
                class="h-8.5 w-full rounded-lg border border-[#E5E5E5] bg-[#FAFAF9] pl-8 pr-2.5 text-xs text-[#171717] placeholder:text-[#737373] focus:border-[#2563EB] focus:bg-white focus:outline-none"
                @keydown.stop
                @pointerdown.stop
              />
            </div>
          </div>

          <SelectViewport class="max-h-60 overflow-y-auto p-1.5 space-y-0.5">
            <div
              v-if="filteredOptions.length === 0"
              class="px-3 py-4 text-center text-xs text-[#737373]"
            >
              No matching options
            </div>

            <SelectItem
              v-for="opt in filteredOptions"
              :key="opt.strValue"
              :value="opt.strValue"
              class="relative flex w-full cursor-pointer select-none items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm text-[#171717] outline-none transition-colors data-[highlighted]:bg-[#FAFAF9] data-[state=checked]:bg-[#2563EB]/10 data-[state=checked]:font-medium data-[state=checked]:text-[#2563EB]"
            >
              <SelectItemText class="truncate">{{ opt.label }}</SelectItemText>
              <SelectItemIndicator>
                <Check class="h-4 w-4 text-[#2563EB]" />
              </SelectItemIndicator>
            </SelectItem>
          </SelectViewport>
        </SelectContent>
      </SelectPortal>
    </SelectRoot>
  </div>
</template>
