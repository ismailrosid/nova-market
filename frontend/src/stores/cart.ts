import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import api from '@/services/api'
import type { Cart } from '@/types'

export const useCartStore = defineStore('cart', () => {
  const cart = ref<Cart | null>(null)
  const loading = ref(false)
  const mutating = ref(false)

  const items = computed(() => cart.value?.items ?? [])
  const itemCount = computed(() => cart.value?.item_count ?? 0)
  const subtotal = computed(() => cart.value?.subtotal ?? 0)

  async function fetchCart() {
    loading.value = true
    try {
      const { data } = await api.get('/cart')
      cart.value = data.data
      if (data.data?.session_token) {
        localStorage.setItem('nova_cart_token', data.data.session_token)
      }
    } finally {
      loading.value = false
    }
  }

  async function addItem(productId: number, quantity = 1, productVariantId?: number | null) {
    mutating.value = true
    try {
      const { data } = await api.post('/cart/items', {
        product_id: productId,
        product_variant_id: productVariantId ?? null,
        quantity,
      })
      cart.value = data.data
      if (data.data?.session_token) {
        localStorage.setItem('nova_cart_token', data.data.session_token)
      }
      return data.data as Cart
    } finally {
      mutating.value = false
    }
  }

  async function updateQuantity(itemId: number, quantity: number) {
    mutating.value = true
    try {
      const { data } = await api.patch(`/cart/items/${itemId}`, { quantity })
      cart.value = data.data
    } finally {
      mutating.value = false
    }
  }

  async function removeItem(itemId: number) {
    mutating.value = true
    try {
      const { data } = await api.delete(`/cart/items/${itemId}`)
      cart.value = data.data
    } finally {
      mutating.value = false
    }
  }

  async function clearCart() {
    mutating.value = true
    try {
      const { data } = await api.delete('/cart')
      cart.value = data.data
    } finally {
      mutating.value = false
    }
  }

  return {
    cart,
    items,
    itemCount,
    subtotal,
    loading,
    mutating,
    fetchCart,
    addItem,
    updateQuantity,
    removeItem,
    clearCart,
  }
})
