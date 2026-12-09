<script setup lang="ts">
import { RouterLink, useRoute } from 'vue-router'
import { Home, LayoutGrid, ShoppingBag, User } from 'lucide-vue-next'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const cart = useCartStore()
const auth = useAuthStore()
</script>

<template>
  <nav
    aria-label="Mobile bottom navigation"
    class="fixed bottom-0 inset-x-0 z-40 flex h-16 items-center justify-around border-t border-[#E5E5E5] bg-white/95 backdrop-blur-md md:hidden"
  >
    <RouterLink
      to="/"
      :class="[
        'flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-medium',
        route.path === '/' ? 'text-[#2563EB]' : 'text-[#737373]',
      ]"
    >
      <Home class="h-5 w-5" />
      <span>Home</span>
    </RouterLink>

    <RouterLink
      to="/catalog"
      :class="[
        'flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-medium',
        route.path.startsWith('/catalog') ? 'text-[#2563EB]' : 'text-[#737373]',
      ]"
    >
      <LayoutGrid class="h-5 w-5" />
      <span>Catalog</span>
    </RouterLink>

    <RouterLink
      to="/cart"
      :class="[
        'relative flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-medium',
        route.path === '/cart' ? 'text-[#2563EB]' : 'text-[#737373]',
      ]"
    >
      <div class="relative">
        <ShoppingBag class="h-5 w-5" />
        <span
          v-if="cart.itemCount > 0"
          class="absolute -right-2 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#2563EB] px-1 text-[10px] font-bold text-white"
        >
          {{ cart.itemCount }}
        </span>
      </div>
      <span>Cart</span>
    </RouterLink>

    <RouterLink
      :to="auth.isAuthenticated ? '/account' : '/login'"
      :class="[
        'flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-medium',
        route.path.startsWith('/account') || route.path === '/login' ? 'text-[#2563EB]' : 'text-[#737373]',
      ]"
    >
      <User class="h-5 w-5" />
      <span>{{ auth.isAuthenticated ? 'Account' : 'Sign In' }}</span>
    </RouterLink>
  </nav>
</template>
