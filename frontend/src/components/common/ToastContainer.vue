<script setup lang="ts">
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next'
import { useToastStore } from '@/stores/toast'

const toastStore = useToastStore()
</script>

<template>
  <div class="fixed top-4 right-4 z-[60] flex flex-col gap-2 sm:top-6 sm:right-6 w-[calc(100vw-2rem)] max-w-sm pointer-events-none">
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="-translate-y-2 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-xl border border-[#E5E5E5] bg-white p-4 shadow-lg"
      >
        <CheckCircle2 v-if="toast.type === 'success'" class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" />
        <AlertCircle v-else-if="toast.type === 'error'" class="h-5 w-5 shrink-0 text-red-600 mt-0.5" />
        <Info v-else class="h-5 w-5 shrink-0 text-[#2563EB] mt-0.5" />
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-[#171717]">{{ toast.title }}</p>
          <p v-if="toast.description" class="mt-0.5 text-xs text-[#737373]">{{ toast.description }}</p>
        </div>
        <button
          type="button"
          class="rounded-md p-1 text-[#737373] hover:text-[#171717] cursor-pointer"
          @click="toastStore.dismiss(toast.id)"
        >
          <X class="h-4 w-4" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
