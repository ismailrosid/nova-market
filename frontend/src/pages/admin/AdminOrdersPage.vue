<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Search, Eye } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import SortableHeader from '@/components/ui/SortableHeader.vue'
import api from '@/services/api'
import type { Order } from '@/types'
import {
  formatCurrency,
  formatDateTime,
  formatOrderStatus,
  formatPaymentMethod,
  formatPaymentStatus,
} from '@/utils/format'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const loading = ref(true)
const orders = ref<Order[]>([])
const selectedOrder = ref<Order | null>(null)
const search = ref('')
const statusFilter = ref('')
const sortBy = ref('created_at')
const sortDir = ref<'asc' | 'desc'>('desc')

function toggleSort(field: string) {
  if (sortBy.value === field) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = field
    sortDir.value = 'desc'
  }
  fetchOrders()
}

async function fetchOrders() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (search.value) params.search = search.value
    if (statusFilter.value) params.status = statusFilter.value
    if (sortBy.value) {
      params.sort_by = sortBy.value
      params.sort_dir = sortDir.value
    }
    const { data } = await api.get('/admin/orders', { params })
    orders.value = data.data
  } finally {
    loading.value = false
  }
}

async function openOrder(order: Order) {
  const { data } = await api.get(`/admin/orders/${order.id}`)
  selectedOrder.value = data.data
}

async function updateStatus(order: Order, newStatus: string) {
  const { data } = await api.patch(`/admin/orders/${order.id}/status`, { status: newStatus })
  selectedOrder.value = data.data
  const idx = orders.value.findIndex((o) => o.id === order.id)
  if (idx !== -1) orders.value[idx] = data.data
  toast.success('Order status updated', `${order.order_number} → ${formatOrderStatus(newStatus)}`)
}

onMounted(fetchOrders)
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div>
        <h1 class="text-2xl font-semibold text-[#171717]">Orders</h1>
        <p class="text-sm text-[#737373]">Review customer orders, payment status, and fulfillment</p>
      </div>

      <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#E5E5E5] bg-white p-4">
        <form class="relative flex-1 min-w-[200px]" @submit.prevent="fetchOrders">
          <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-[#737373]" />
          <input
            v-model="search"
            type="search"
            placeholder="Search order number, customer, email..."
            class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-9 pr-3 text-sm"
          />
        </form>
        <div class="w-40">
          <BaseSelect
            v-model="statusFilter"
            size="sm"
            :options="[
              { label: 'All Statuses', value: '' },
              { label: 'Pending', value: 'pending' },
              { label: 'Processing', value: 'processing' },
              { label: 'Shipped', value: 'shipped' },
              { label: 'Delivered', value: 'delivered' },
              { label: 'Cancelled', value: 'cancelled' },
            ]"
            @change="fetchOrders"
          />
        </div>
        <BaseButton variant="dark" size="sm" @click="fetchOrders">Search</BaseButton>
      </div>

      <div class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white">
        <div v-if="loading" class="p-8 text-center text-sm text-[#737373]">Loading orders...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-[#E5E5E5] bg-[#FAFAF9] text-xs uppercase text-[#737373]">
              <tr>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Order" field="created_at" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">Customer</th>
                <th class="px-5 py-3.5 font-medium">Payment</th>
                <th class="px-5 py-3.5 font-medium">Status</th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Total" field="total" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium text-right">Details</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E5E5]">
              <tr v-for="order in orders" :key="order.id" data-testid="admin-order-row">
                <td class="px-5 py-3.5">
                  <span class="font-mono text-xs font-semibold text-[#171717]">{{ order.order_number }}</span>
                  <p class="text-xs text-[#737373]">{{ formatDateTime(order.created_at) }}</p>
                </td>
                <td class="px-5 py-3.5">
                  <p class="font-medium text-[#171717]">{{ order.recipient_name }}</p>
                  <p class="text-xs text-[#737373]">{{ order.recipient_email }}</p>
                </td>
                <td class="px-5 py-3.5">
                  <BaseBadge :variant="order.payment_status === 'paid' ? 'success' : 'warning'">
                    {{ formatPaymentStatus(order.payment_status) }}
                  </BaseBadge>
                </td>
                <td class="px-5 py-3.5">
                  <BaseBadge variant="primary">{{ formatOrderStatus(order.status) }}</BaseBadge>
                </td>
                <td class="px-5 py-3.5 font-semibold text-[#171717] whitespace-nowrap">{{ formatCurrency(order.total) }}</td>
                <td class="px-5 py-3.5 text-right">
                  <BaseButton
                    variant="outline"
                    size="sm"
                    data-testid="view-order-btn"
                    @click="openOrder(order)"
                  >
                    <Eye class="h-3.5 w-3.5" />
                    <span>Manage</span>
                  </BaseButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <BaseModal
      :open="Boolean(selectedOrder)"
      :title="`Order ${selectedOrder?.order_number}`"
      max-width="max-w-2xl"
      @close="selectedOrder = null"
    >
      <div v-if="selectedOrder" class="space-y-5 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#FAFAF9] p-4">
          <div>
            <p class="text-xs text-[#737373]">Update Fulfillment Status</p>
            <p class="font-semibold text-[#171717]">Current: {{ formatOrderStatus(selectedOrder.status) }}</p>
          </div>
          <div class="w-44" data-testid="admin-order-status-select">
            <BaseSelect
              :model-value="selectedOrder.status"
              size="sm"
              :options="[
                { label: 'Pending', value: 'pending' },
                { label: 'Processing', value: 'processing' },
                { label: 'Shipped', value: 'shipped' },
                { label: 'Delivered', value: 'delivered' },
                { label: 'Cancelled', value: 'cancelled' },
              ]"
              @change="(val) => selectedOrder && updateStatus(selectedOrder, String(val))"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <p class="font-semibold text-[#171717]">Customer</p>
            <p class="text-[#525252]">{{ selectedOrder.recipient_name }}</p>
            <p class="text-[#737373]">{{ selectedOrder.recipient_email }} · {{ selectedOrder.recipient_phone }}</p>
            <p class="mt-1 text-[#737373]">
              {{ selectedOrder.shipping_address }}, {{ selectedOrder.shipping_city }},
              {{ selectedOrder.shipping_state }} {{ selectedOrder.shipping_postal_code }}
            </p>
          </div>
          <div>
            <p class="font-semibold text-[#171717]">Payment</p>
            <p class="text-[#525252]">{{ formatPaymentMethod(selectedOrder.payment?.payment_method) }}</p>
            <p class="font-mono text-xs text-[#737373]">{{ selectedOrder.payment?.transaction_reference }}</p>
            <p class="mt-1 font-medium">Status: {{ formatPaymentStatus(selectedOrder.payment_status) }}</p>
          </div>
        </div>

        <div class="border-t border-[#E5E5E5] pt-4 space-y-2">
          <p class="font-semibold text-[#171717]">Items</p>
          <div v-for="item in selectedOrder.items" :key="item.id" class="flex justify-between">
            <span>{{ item.product_name }} × {{ item.quantity }}</span>
            <span class="font-medium">{{ formatCurrency(item.line_total) }}</span>
          </div>
          <div class="border-t border-[#E5E5E5] pt-2 flex justify-between font-semibold text-base">
            <span>Total</span>
            <span>{{ formatCurrency(selectedOrder.total) }}</span>
          </div>
        </div>
      </div>
    </BaseModal>
  </AdminLayout>
</template>
