<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { Search, ShoppingBag, User, LayoutDashboard, LogOut, Menu, X } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'

const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()

const searchQuery = ref('')
const mobileMenuOpen = ref(false)
const accountMenuOpen = ref(false)

function handleSearch() {
  const q = searchQuery.value.trim()
  mobileMenuOpen.value = false
  router.push({ path: '/catalog', query: q ? { search: q } : {} })
}

async function handleLogout() {
  accountMenuOpen.value = false
  await auth.logout()
  await cart.fetchCart()
  router.push('/')
}
</script>

<template>
  <header class="sticky top-0 z-40 border-b border-[#E5E5E5] bg-white/95 backdrop-blur-md">
    <!-- Promotional announcement bar -->
    <div class="bg-[#171717] px-4 py-2 text-center text-xs font-medium tracking-wide text-white">
      <span>Complimentary express shipping on orders over Rp1.500.000</span>
      <span class="mx-2 text-white/40">·</span>
      <RouterLink to="/catalog?sort=newest" class="underline underline-offset-2 hover:text-[#F59E0B]">
        Explore New Arrivals
      </RouterLink>
    </div>

    <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
      <!-- Brand -->
      <div class="flex items-center gap-3">
        <button
          type="button"
          aria-label="Toggle navigation menu"
          class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E5E5] text-[#171717] lg:hidden cursor-pointer"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <X v-if="mobileMenuOpen" class="h-5 w-5" />
          <Menu v-else class="h-5 w-5" />
        </button>

        <RouterLink to="/" class="flex items-center gap-2.5 shrink-0">
          <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#171717] text-sm font-bold text-white">
            N
          </span>
          <span class="text-base font-bold tracking-tight text-[#171717] sm:text-lg">
            NOVA MARKET
          </span>
        </RouterLink>
      </div>

      <!-- Desktop Nav -->
      <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-[#737373]">
        <RouterLink to="/" class="hover:text-[#171717] transition-colors" active-class="text-[#171717] font-semibold">
          Home
        </RouterLink>
        <RouterLink to="/catalog" class="hover:text-[#171717] transition-colors" active-class="text-[#171717] font-semibold">
          Catalog
        </RouterLink>
        <RouterLink to="/catalog?featured=1" class="hover:text-[#171717] transition-colors">
          Featured
        </RouterLink>
        <RouterLink to="/catalog?trending=1" class="hover:text-[#171717] transition-colors">
          Trending
        </RouterLink>
      </nav>

      <!-- Desktop Search -->
      <form class="hidden md:flex flex-1 max-w-sm items-center relative" @submit.prevent="handleSearch">
        <Search class="pointer-events-none absolute left-3.5 h-4 w-4 text-[#737373]" />
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Search products, brands..."
          aria-label="Search products"
          class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-10 pr-4 text-sm text-[#171717] placeholder:text-[#737373] focus:border-[#2563EB] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
        />
      </form>

      <!-- Actions -->
      <div class="flex items-center gap-2 sm:gap-3">
        <RouterLink
          to="/cart"
          aria-label="Shopping Cart"
          data-testid="header-cart-link"
          class="relative inline-flex h-10 items-center gap-2 rounded-xl border border-[#E5E5E5] bg-white px-3 text-sm font-medium text-[#171717] hover:bg-[#FAFAF9] transition-colors"
        >
          <ShoppingBag class="h-4 w-4" />
          <span class="hidden sm:inline">Cart</span>
          <span
            v-if="cart.itemCount > 0"
            data-testid="cart-badge"
            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#2563EB] px-1.5 text-[11px] font-semibold text-white"
          >
            {{ cart.itemCount }}
          </span>
        </RouterLink>

        <div v-if="auth.isAuthenticated" class="relative">
          <button
            type="button"
            class="inline-flex h-10 items-center gap-2 rounded-xl border border-[#E5E5E5] bg-white px-3 text-sm font-medium text-[#171717] hover:bg-[#FAFAF9] cursor-pointer"
            @click="accountMenuOpen = !accountMenuOpen"
          >
            <User class="h-4 w-4" />
            <span class="hidden sm:inline max-w-[100px] truncate">{{ auth.user?.name }}</span>
          </button>

          <div
            v-if="accountMenuOpen"
            class="absolute right-0 mt-2 w-52 rounded-2xl border border-[#E5E5E5] bg-white p-1.5 shadow-lg z-50"
          >
            <RouterLink
              v-if="auth.isAdmin"
              to="/admin"
              class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[#2563EB] hover:bg-[#FAFAF9]"
              @click="accountMenuOpen = false"
            >
              <LayoutDashboard class="h-4 w-4" />
              Admin Dashboard
            </RouterLink>
            <RouterLink
              to="/account"
              class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-[#171717] hover:bg-[#FAFAF9]"
              @click="accountMenuOpen = false"
            >
              <User class="h-4 w-4" />
              My Account
            </RouterLink>
            <button
              type="button"
              class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-red-600 hover:bg-red-50 cursor-pointer"
              @click="handleLogout"
            >
              <LogOut class="h-4 w-4" />
              Sign Out
            </button>
          </div>
        </div>

        <RouterLink
          v-else
          to="/login"
          class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#171717] px-4 text-sm font-medium text-white hover:bg-[#262626] transition-colors"
        >
          Sign In
        </RouterLink>
      </div>
    </div>

    <!-- Mobile Search & Drawer -->
    <div v-if="mobileMenuOpen" class="border-t border-[#E5E5E5] bg-white px-4 py-4 lg:hidden space-y-4">
      <form class="relative" @submit.prevent="handleSearch">
        <Search class="pointer-events-none absolute left-3.5 top-3.5 h-4 w-4 text-[#737373]" />
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Search products..."
          class="h-11 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-10 pr-4 text-sm text-[#171717] focus:border-[#2563EB] focus:bg-white focus:outline-none"
        />
      </form>
      <nav class="flex flex-col gap-1 text-sm font-medium">
        <RouterLink to="/" class="rounded-xl px-3 py-2.5 hover:bg-[#FAFAF9]" @click="mobileMenuOpen = false">
          Home
        </RouterLink>
        <RouterLink to="/catalog" class="rounded-xl px-3 py-2.5 hover:bg-[#FAFAF9]" @click="mobileMenuOpen = false">
          All Products
        </RouterLink>
        <RouterLink to="/catalog?featured=1" class="rounded-xl px-3 py-2.5 hover:bg-[#FAFAF9]" @click="mobileMenuOpen = false">
          Featured
        </RouterLink>
        <RouterLink to="/catalog?trending=1" class="rounded-xl px-3 py-2.5 hover:bg-[#FAFAF9]" @click="mobileMenuOpen = false">
          Trending
        </RouterLink>
        <RouterLink
          v-if="auth.isAdmin"
          to="/admin"
          class="rounded-xl px-3 py-2.5 text-[#2563EB] hover:bg-[#FAFAF9]"
          @click="mobileMenuOpen = false"
        >
          Admin Dashboard
        </RouterLink>
      </nav>
    </div>
  </header>
</template>
