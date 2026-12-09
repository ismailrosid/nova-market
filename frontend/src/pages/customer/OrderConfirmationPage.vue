<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { CheckCircle2, ArrowRight, Package } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import api from '@/services/api'
import type { Order } from '@/types'
import { formatCurrency, formatDateTime, formatOrderStatus, formatPaymentStatus } from '@/utils/format'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const loading = ref(true)
const order = ref<Order | null>(null)

onMounted(async () => {
  try {
    const { data } = await api.get(`/orders/${route.params.orderNumber}/confirmation`)
    order.value = data.data
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
      <div v-if="loading" class="h-96 rounded-2xl border border-[#E5E5E5] bg-white animate-pulse" />

      <div v-else-if="order" class="space-y-6">
        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 sm:p-8 text-center">
          <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <CheckCircle2 class="h-8 w-8" />
          </div>
          <h1 class="mt-4 text-2xl font-semibold text-[#171717] sm:text-3xl">Order Confirmed</h1>
          <p class="mt-1.5 text-sm text-[#737373]">
            Thank you, {{ order.recipient_name }}. We have received your order.
          </p>
          <p data-testid="confirmed-order-number" class="mt-3 font-mono text-sm font-semibold text-[#2563EB]">
            {{ order.order_number }}
          </p>

          <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            <BaseBadge :variant="order.payment_status === 'paid' ? 'success' : 'warning'">
              Payment: {{ formatPaymentStatus(order.payment_status) }}
            </BaseBadge>
            <BaseBadge variant="primary">Order: {{ formatOrderStatus(order.status) }}</BaseBadge>
            <span class="text-xs text-[#737373]">{{ formatDateTime(order.created_at) }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-2 text-sm">
            <h2 class="font-semibold text-[#171717]">Customer &amp; Shipping</h2>
            <p class="text-[#171717]">{{ order.recipient_name }}</p>
            <p class="text-[#737373]">{{ order.recipient_email }} · {{ order.recipient_phone }}</p>
            <p class="text-[#737373]">
              {{ order.shipping_address }}, {{ order.shipping_city }}, {{ order.shipping_state }}
              {{ order.shipping_postal_code }}
            </p>
          </div>

          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-2 text-sm">
            <h2 class="font-semibold text-[#171717]">Summary</h2>
            <div class="flex justify-between text-[#737373]">
              <span>Subtotal</span>
              <span class="text-[#171717]">{{ formatCurrency(order.subtotal) }}</span>
            </div>
            <div class="flex justify-between text-[#737373]">
              <span>Shipping ({{ order.shipping_method?.name }})</span>
              <span class="text-[#171717]">{{ formatCurrency(order.shipping_cost) }}</span>
            </div>
            <div class="flex justify-between border-t border-[#E5E5E5] pt-2 font-semibold text-[#171717]">
              <span>Total</span>
              <span>{{ formatCurrency(order.total) }}</span>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
          <h2 class="flex items-center gap-2 text-base font-semibold text-[#171717]">
            <Package class="h-4 w-4 text-[#2563EB]" />
            <span>Items Ordered</span>
          </h2>
          <div class="divide-y divide-[#E5E5E5]">
            <div v-for="item in order.items" :key="item.id" class="flex items-center justify-between gap-4 py-3 text-sm">
              <div>
                <p class="font-medium text-[#171717]">{{ item.product_name }}</p>
                <p class="text-xs text-[#737373]">
                  SKU {{ item.sku }} · Qty {{ item.quantity }}
                  <span v-if="item.variant_label">· {{ item.variant_label }}</span>
                </p>
              </div>
              <span class="font-semibold text-[#171717]">{{ formatCurrency(item.line_total) }}</span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3">
          <RouterLink v-if="auth.isAuthenticated" to="/account">
            <BaseButton variant="dark">
              <span>View Order History</span>
              <ArrowRight class="h-4 w-4" />
            </BaseButton>
          </RouterLink>
          <RouterLink to="/catalog">
            <BaseButton variant="outline">Continue Shopping</BaseButton>
          </RouterLink>
        </div>
      </div>
    </div>
  </CustomerLayout>
</template>
