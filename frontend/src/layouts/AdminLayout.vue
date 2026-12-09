<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Package,
  FolderTree,
  Boxes,
  ShoppingCart,
  Users,
  Sparkles,
  ArrowLeft,
  LogOut,
  Menu,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import ToastContainer from '@/components/common/ToastContainer.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const sidebarOpen = ref(false)

const navItems = [
  { label: 'Overview', to: '/admin', icon: LayoutDashboard },
  { label: 'Products', to: '/admin/products', icon: Package },
  { label: 'Categories', to: '/admin/categories', icon: FolderTree },
  { label: 'Inventory', to: '/admin/inventory', icon: Boxes },
  { label: 'Orders', to: '/admin/orders', icon: ShoppingCart },
  { label: 'Customers', to: '/admin/customers', icon: Users },
  { label: 'Storefront', to: '/admin/storefront', icon: Sparkles },
]

function isActive(to: string) {
  if (to === '/admin') return route.path === '/admin'
  return route.path.startsWith(to)
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-[#FAFAF9] lg:flex">
    <!-- Mobile Header -->
    <div class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-[#E5E5E5] bg-white px-4 lg:hidden">
      <div class="flex items-center gap-2.5">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#171717] text-sm font-bold text-white">
          N
        </span>
        <span class="font-bold text-[#171717]">NOVA ADMIN</span>
      </div>
      <button
        type="button"
        aria-label="Toggle admin menu"
        class="rounded-xl border border-[#E5E5E5] p-2 text-[#171717] cursor-pointer"
        @click="sidebarOpen = !sidebarOpen"
      >
        <X v-if="sidebarOpen" class="h-5 w-5" />
        <Menu v-else class="h-5 w-5" />
      </button>
    </div>

    <!-- Backdrop -->
    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-30 bg-black/40 lg:hidden"
      @click="sidebarOpen = false"
    />

    <!-- Sidebar -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-[#E5E5E5] bg-white transition-transform duration-200 lg:static lg:translate-x-0',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <div class="flex h-16 items-center gap-2.5 border-b border-[#E5E5E5] px-6">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#171717] text-sm font-bold text-white">
          N
        </span>
        <div>
          <p class="text-sm font-bold tracking-tight text-[#171717]">NOVA MARKET</p>
          <p class="text-[11px] text-[#737373]">Admin Console</p>
        </div>
      </div>

      <nav class="flex-1 space-y-1 p-4">
        <RouterLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          :class="[
            'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-colors',
            isActive(item.to)
              ? 'bg-[#2563EB] text-white'
              : 'text-[#525252] hover:bg-[#FAFAF9] hover:text-[#171717]',
          ]"
          @click="sidebarOpen = false"
        >
          <component :is="item.icon" class="h-4 w-4 shrink-0" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <div class="border-t border-[#E5E5E5] p-4 space-y-1">
        <RouterLink
          to="/"
          class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-[#525252] hover:bg-[#FAFAF9] hover:text-[#171717]"
        >
          <ArrowLeft class="h-4 w-4" />
          <span>Storefront</span>
        </RouterLink>
        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 cursor-pointer"
          @click="handleLogout"
        >
          <LogOut class="h-4 w-4" />
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 min-w-0">
      <div class="mx-auto max-w-[1280px] p-4 sm:p-6 lg:p-8">
        <slot />
      </div>
    </div>

    <ToastContainer />
  </div>
</template>
