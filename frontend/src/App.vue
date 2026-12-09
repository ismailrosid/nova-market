<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'

const auth = useAuthStore()
const cart = useCartStore()

onMounted(async () => {
  if (auth.token) {
    await auth.fetchMe()
  }
  await cart.fetchCart()
})
</script>

<template>
  <RouterView />
</template>
