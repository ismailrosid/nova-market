import { defineStore } from 'pinia'
import { ref } from 'vue'

export type ToastType = 'success' | 'error' | 'info'

export interface ToastMessage {
  id: number
  type: ToastType
  title: string
  description?: string
}

export const useToastStore = defineStore('toast', () => {
  const toasts = ref<ToastMessage[]>([])
  let nextId = 1

  function show(type: ToastType, title: string, description?: string, duration = 3500) {
    const id = nextId++
    toasts.value.push({ id, type, title, description })
    setTimeout(() => {
      dismiss(id)
    }, duration)
  }

  function success(title: string, description?: string) {
    show('success', title, description)
  }

  function error(title: string, description?: string) {
    show('error', title, description, 4500)
  }

  function info(title: string, description?: string) {
    show('info', title, description)
  }

  function dismiss(id: number) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return { toasts, show, success, error, info, dismiss }
})
