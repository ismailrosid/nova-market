<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Search, Save } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import SortableHeader from '@/components/ui/SortableHeader.vue'
import api from '@/services/api'
import type { Product } from '@/types'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const loading = ref(true)
const products = ref<Product[]>([])
const stockEdits = ref<Record<number, number>>({})
const search = ref('')
const stockFilter = ref('')
const sortBy = ref('stock')
const sortDir = ref<'asc' | 'desc'>('asc')

function toggleSort(field: string) {
  if (sortBy.value === field) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = field
    sortDir.value = 'asc'
  }
  fetchInventory()
}

async function fetchInventory() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (search.value) params.search = search.value
    if (stockFilter.value) params.stock_filter = stockFilter.value
    if (sortBy.value) {
      params.sort_by = sortBy.value
      params.sort_dir = sortDir.value
    }
    const { data } = await api.get('/admin/inventory', { params })
    products.value = data.data
    stockEdits.value = {}
    for (const p of data.data) {
      stockEdits.value[p.id] = p.stock
    }
  } finally {
    loading.value = false
  }
}

async function updateStock(product: Product) {
  const newStock = Number(stockEdits.value[product.id] ?? product.stock)
  try {
    const { data } = await api.patch(`/admin/inventory/${product.id}`, {
      stock: newStock,
      low_stock_threshold: product.low_stock_threshold,
    })
    const idx = products.value.findIndex((p) => p.id === product.id)
    if (idx !== -1) products.value[idx] = data.data
    toast.success('Stock updated', `${product.name} → ${newStock} units`)
  } catch (err: any) {
    toast.error('Update failed', err.response?.data?.message || 'Invalid stock value.')
  }
}

onMounted(fetchInventory)
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div>
        <h1 class="text-2xl font-semibold text-[#171717]">Inventory Management</h1>
        <p class="text-sm text-[#737373]">Monitor stock levels, low-stock alerts, and replenish quantities</p>
      </div>

      <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#E5E5E5] bg-white p-4">
        <form class="relative flex-1 min-w-[200px]" @submit.prevent="fetchInventory">
          <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-[#737373]" />
          <input
            v-model="search"
            type="search"
            placeholder="Search by product or SKU..."
            class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-9 pr-3 text-sm"
          />
        </form>
        <div class="w-44">
          <BaseSelect
            v-model="stockFilter"
            size="sm"
            :options="[
              { label: 'All Stock Levels', value: '' },
              { label: 'Low Stock', value: 'low' },
              { label: 'Out of Stock', value: 'out' },
              { label: 'In Stock', value: 'in' },
            ]"
            @change="fetchInventory"
          />
        </div>
        <BaseButton variant="dark" size="sm" @click="fetchInventory">Filter</BaseButton>
      </div>

      <div class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white">
        <div v-if="loading" class="p-8 text-center text-sm text-[#737373]">Loading inventory...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-[#E5E5E5] bg-[#FAFAF9] text-xs uppercase text-[#737373]">
              <tr>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Product" field="name" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">SKU</th>
                <th class="px-5 py-3.5 font-medium">Availability</th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Stock Quantity" field="stock" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium text-right">Save</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E5E5]">
              <tr v-for="product in products" :key="product.id" data-testid="inventory-row">
                <td class="px-5 py-3.5 font-medium text-[#171717]">{{ product.name }}</td>
                <td class="px-5 py-3.5 font-mono text-xs text-[#737373]">{{ product.sku }}</td>
                <td class="px-5 py-3.5">
                  <BaseBadge v-if="product.stock <= 0" variant="danger">Out of Stock</BaseBadge>
                  <BaseBadge v-else-if="product.is_low_stock" variant="warning">Low Stock</BaseBadge>
                  <BaseBadge v-else variant="success">Healthy</BaseBadge>
                </td>
                <td class="px-5 py-3.5">
                  <input
                    v-model.number="stockEdits[product.id]"
                    type="number"
                    min="0"
                    data-testid="inventory-stock-input"
                    class="h-9 w-24 rounded-lg border border-[#E5E5E5] px-2.5 text-sm"
                  />
                </td>
                <td class="px-5 py-3.5 text-right">
                  <BaseButton
                    variant="outline"
                    size="sm"
                    data-testid="inventory-save-btn"
                    @click="updateStock(product)"
                  >
                    <Save class="h-3.5 w-3.5" />
                    <span>Update</span>
                  </BaseButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
