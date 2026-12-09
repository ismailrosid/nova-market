<script setup lang="ts">
import { X } from 'lucide-vue-next'

interface Props {
  open: boolean
  title?: string
  maxWidth?: string
}

withDefaults(defineProps<Props>(), {
  maxWidth: 'max-w-lg',
})

const emit = defineEmits<{
  close: []
}>()
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        @click.self="emit('close')"
      >
        <div
          :class="[
            'w-full rounded-2xl border border-[#E5E5E5] bg-white shadow-xl overflow-hidden',
            maxWidth,
          ]"
        >
          <div class="flex items-center justify-between border-b border-[#E5E5E5] px-6 py-4">
            <h3 class="text-base font-semibold text-[#171717]">{{ title }}</h3>
            <button
              type="button"
              aria-label="Close modal"
              class="rounded-lg p-1.5 text-[#737373] hover:bg-[#FAFAF9] hover:text-[#171717] cursor-pointer"
              @click="emit('close')"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
          <div class="max-h-[80vh] overflow-y-auto p-6">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
