<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Package, Users, ShoppingCart, DollarSign, AlertTriangle, ArrowRight } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import api from '@/services/api'
import type { Order, Product } from '@/types'
import { formatCurrency, formatDate, formatOrderStatus } from '@/utils/format'

const loading = ref(true)
const stats = ref({
  total_products: 0,
  total_customers: 0,
  total_orders: 0,
  total_sales: 0,
  low_stock_count: 0,
})
const recentOrders = ref<Order[]>([])
const bestSelling = ref<Product[]>([])

onMounted(async () => {
  try {
    const { data } = await api.get('/admin/dashboard')
    stats.value = data.stats
    recentOrders.value = data.recent_orders
    bestSelling.value = data.best_selling_products
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <AdminLayout>
    <div class="space-y-8">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-[#171717]">Dashboard Overview</h1>
          <p class="text-sm text-[#737373]">Store performance, recent transactions, and inventory health</p>
        </div>
        <RouterLink
          v-if="stats.low_stock_count > 0"
          to="/admin/inventory?filter=low"
          class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800"
        >
          <AlertTriangle class="h-4 w-4 text-amber-600" />
          <span>{{ stats.low_stock_count }} low-stock item(s)</span>
        </RouterLink>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#737373]">Total Sales</span>
            <DollarSign class="h-4 w-4 text-[#2563EB]" />
          </div>
          <p class="mt-3 text-2xl font-bold text-[#171717]">{{ formatCurrency(stats.total_sales) }}</p>
        </div>

        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#737373]">Total Orders</span>
            <ShoppingCart class="h-4 w-4 text-[#2563EB]" />
          </div>
          <p class="mt-3 text-2xl font-bold text-[#171717]">{{ stats.total_orders }}</p>
        </div>

        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#737373]">Total Products</span>
            <Package class="h-4 w-4 text-[#2563EB]" />
          </div>
          <p class="mt-3 text-2xl font-bold text-[#171717]">{{ stats.total_products }}</p>
        </div>

        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#737373]">Total Customers</span>
            <Users class="h-4 w-4 text-[#2563EB]" />
          </div>
          <p class="mt-3 text-2xl font-bold text-[#171717]">{{ stats.total_customers }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Recent Orders -->
        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 lg:col-span-7">
          <div class="flex items-center justify-between pb-4 border-b border-[#E5E5E5]">
            <h2 class="text-base font-semibold text-[#171717]">Recent Orders</h2>
            <RouterLink to="/admin/orders" class="inline-flex items-center gap-1 text-xs font-medium text-[#2563EB]">
              <span>View all</span>
              <ArrowRight class="h-3.5 w-3.5" />
            </RouterLink>
          </div>

          <div v-if="loading" class="mt-4 h-40 animate-pulse rounded-xl bg-[#FAFAF9]" />
          <div v-else class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
              <thead class="text-xs text-[#737373] border-b border-[#E5E5E5]">
                <tr>
                  <th class="pb-2.5 font-medium">Order</th>
                  <th class="pb-2.5 font-medium">Customer</th>
                  <th class="pb-2.5 font-medium">Status</th>
                  <th class="pb-2.5 font-medium text-right">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E5E5E5]">
                <tr v-for="order in recentOrders" :key="order.id">
                  <td class="py-3 font-mono text-xs font-semibold text-[#171717]">
                    {{ order.order_number }}
                    <span class="block font-sans font-normal text-[#737373]">{{ formatDate(order.created_at) }}</span>
                  </td>
                  <td class="py-3 text-[#171717]">{{ order.recipient_name }}</td>
                  <td class="py-3">
                    <BaseBadge :variant="order.status === 'delivered' ? 'success' : 'primary'">
                      {{ formatOrderStatus(order.status) }}
                    </BaseBadge>
                  </td>
                  <td class="py-3 text-right font-semibold text-[#171717] whitespace-nowrap">{{ formatCurrency(order.total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Best Selling Products -->
        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 lg:col-span-5">
          <div class="flex items-center justify-between pb-4 border-b border-[#E5E5E5]">
            <h2 class="text-base font-semibold text-[#171717]">Best-Selling Products</h2>
            <RouterLink to="/admin/products" class="inline-flex items-center gap-1 text-xs font-medium text-[#2563EB]">
              <span>Manage</span>
              <ArrowRight class="h-3.5 w-3.5" />
            </RouterLink>
          </div>

          <div class="mt-4 space-y-3.5">
            <div v-for="product in bestSelling" :key="product.id" class="flex items-start gap-3">
              <img
                :src="product.primary_image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=120&q=80'"
                :alt="product.name"
                class="h-11 w-11 shrink-0 rounded-lg object-cover bg-[#F5F5F4]"
              />
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium leading-snug text-[#171717] break-words">{{ product.name }}</p>
                <p class="mt-0.5 text-xs text-[#737373]">{{ product.sold_count }} sold · {{ formatCurrency(product.price) }}</p>
              </div>
              <BaseBadge class="shrink-0" :variant="product.stock <= product.low_stock_threshold ? 'warning' : 'default'">
                {{ product.stock }} left
              </BaseBadge>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
