<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Search, Eye } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import SortableHeader from '@/components/ui/SortableHeader.vue'
import api from '@/services/api'
import type { AdminCustomerRow, Order, User } from '@/types'
import { formatCurrency, formatDate, formatOrderStatus } from '@/utils/format'

const loading = ref(true)
const customers = ref<AdminCustomerRow[]>([])
const search = ref('')
const sortBy = ref('created_at')
const sortDir = ref<'asc' | 'desc'>('desc')
const detailOpen = ref(false)
const detailCustomer = ref<User | null>(null)
const detailOrders = ref<Order[]>([])

function toggleSort(field: string) {
  if (sortBy.value === field) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = field
    sortDir.value = field === 'name' ? 'asc' : 'desc'
  }
  fetchCustomers()
}

async function fetchCustomers() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (search.value) params.search = search.value
    if (sortBy.value) {
      params.sort_by = sortBy.value
      params.sort_dir = sortDir.value
    }
    const { data } = await api.get('/admin/customers', { params })
    customers.value = data.data
  } finally {
    loading.value = false
  }
}

async function openCustomer(id: number) {
  const { data } = await api.get(`/admin/customers/${id}`)
  detailCustomer.value = data.customer
  detailOrders.value = data.orders
  detailOpen.value = true
}

onMounted(fetchCustomers)
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div>
        <h1 class="text-2xl font-semibold text-[#171717]">Customers</h1>
        <p class="text-sm text-[#737373]">View registered customer profiles and order history</p>
      </div>

      <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#E5E5E5] bg-white p-4">
        <form class="relative flex-1 min-w-[200px]" @submit.prevent="fetchCustomers">
          <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-[#737373]" />
          <input
            v-model="search"
            type="search"
            placeholder="Search customer name or email..."
            class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-9 pr-3 text-sm"
          />
        </form>
        <BaseButton variant="dark" size="sm" @click="fetchCustomers">Search</BaseButton>
      </div>

      <div class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white">
        <div v-if="loading" class="p-8 text-center text-sm text-[#737373]">Loading customers...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-[#E5E5E5] bg-[#FAFAF9] text-xs uppercase text-[#737373]">
              <tr>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Customer" field="name" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Orders" field="orders_count" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Total Spent" field="total_spent" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Joined" field="created_at" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium text-right">Details</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E5E5]">
              <tr v-for="c in customers" :key="c.id">
                <td class="px-5 py-3.5">
                  <p class="font-medium text-[#171717]">{{ c.name }}</p>
                  <p class="text-xs text-[#737373]">{{ c.email }}</p>
                </td>
                <td class="px-5 py-3.5">{{ c.orders_count }}</td>
                <td class="px-5 py-3.5 font-medium text-[#171717] whitespace-nowrap">{{ formatCurrency(c.total_spent) }}</td>
                <td class="px-5 py-3.5 text-[#737373]">{{ formatDate(c.created_at) }}</td>
                <td class="px-5 py-3.5 text-right">
                  <BaseButton variant="outline" size="sm" @click="openCustomer(c.id)">
                    <Eye class="h-3.5 w-3.5" />
                    <span>View</span>
                  </BaseButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <BaseModal :open="detailOpen" :title="detailCustomer?.name || 'Customer Details'" max-width="max-w-xl" @close="detailOpen = false">
      <div v-if="detailCustomer" class="space-y-4 text-sm">
        <div class="rounded-xl bg-[#FAFAF9] p-4 space-y-1">
          <p class="font-semibold text-[#171717]">{{ detailCustomer.name }}</p>
          <p class="text-[#737373]">{{ detailCustomer.email }}</p>
          <p class="text-[#737373]">{{ detailCustomer.phone || 'No phone provided' }}</p>
        </div>

        <div>
          <p class="font-semibold text-[#171717] mb-2">Order History ({{ detailOrders.length }})</p>
          <div v-if="detailOrders.length === 0" class="text-xs text-[#737373]">No orders yet.</div>
          <div v-else class="space-y-2">
            <div
              v-for="o in detailOrders"
              :key="o.id"
              class="flex items-center justify-between rounded-xl border border-[#E5E5E5] p-3"
            >
              <div>
                <p class="font-mono text-xs font-semibold">{{ o.order_number }}</p>
                <p class="text-xs text-[#737373]">{{ formatDate(o.created_at) }}</p>
              </div>
              <div class="flex items-center gap-2">
                <BaseBadge variant="primary">{{ formatOrderStatus(o.status) }}</BaseBadge>
                <span class="font-semibold">{{ formatCurrency(o.total) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </BaseModal>
  </AdminLayout>
</template>
