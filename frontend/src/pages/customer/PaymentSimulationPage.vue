<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CheckCircle2, XCircle, Clock, ShieldAlert } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import api from '@/services/api'
import type { Order } from '@/types'
import { formatCurrency, formatPaymentMethod, formatPaymentStatus } from '@/utils/format'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const loading = ref(true)
const processing = ref(false)
const order = ref<Order | null>(null)

async function loadOrder() {
  loading.value = true
  try {
    const { data } = await api.get(`/orders/${route.params.orderNumber}/confirmation`)
    order.value = data.data
  } finally {
    loading.value = false
  }
}

async function simulate(outcome: 'success' | 'failed' | 'pending') {
  if (!order.value) return
  processing.value = true
  try {
    const { data } = await api.post(`/orders/${order.value.order_number}/simulate-payment`, {
      outcome,
    })
    order.value = data.data
    if (outcome === 'success') {
      toast.success('Payment successful!', `Order ${order.value?.order_number} confirmed.`)
      router.push(`/orders/${order.value?.order_number}/confirmation`)
    } else if (outcome === 'failed') {
      toast.error('Payment failed', 'Simulated payment declined. You may retry below.')
    } else {
      toast.info('Payment pending', 'Transaction is awaiting confirmation.')
    }
  } finally {
    processing.value = false
  }
}

onMounted(loadOrder)
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
      <div v-if="loading" class="h-80 rounded-2xl border border-[#E5E5E5] bg-white animate-pulse" />

      <div v-else-if="order" class="rounded-2xl border border-[#E5E5E5] bg-white p-6 sm:p-8 space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-[#E5E5E5] pb-5">
          <div>
            <div class="inline-flex items-center gap-1.5 rounded-full bg-[#2563EB]/10 px-3 py-1 text-xs font-medium text-[#2563EB]">
              <ShieldAlert class="h-3.5 w-3.5" />
              <span>Payment Simulation Gateway</span>
            </div>
            <h1 class="mt-3 text-2xl font-semibold text-[#171717]">Complete Simulated Payment</h1>
            <p class="mt-1 text-sm text-[#737373]">
              Order <span class="font-medium text-[#171717]">{{ order.order_number }}</span>
            </p>
          </div>
          <div class="text-right">
            <p class="text-xs text-[#737373]">Amount Due</p>
            <p class="text-2xl font-bold text-[#171717]">{{ formatCurrency(order.total) }}</p>
          </div>
        </div>

        <!-- Current State Banner -->
        <div
          v-if="order.payment_status === 'failed'"
          data-testid="payment-failed-banner"
          class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
          <XCircle class="h-5 w-5 shrink-0 text-red-600 mt-0.5" />
          <div>
            <p class="font-semibold">Simulated Payment Failed</p>
            <p class="mt-0.5 text-xs">
              The simulated gateway returned a decline. Choose "Simulate Successful Payment" below to complete the order.
            </p>
          </div>
        </div>

        <div
          v-else-if="order.payment_status === 'pending' && order.payment?.simulated_outcome === 'pending'"
          data-testid="payment-pending-banner"
          class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
        >
          <Clock class="h-5 w-5 shrink-0 text-amber-600 mt-0.5" />
          <div>
            <p class="font-semibold">Payment Pending Confirmation</p>
            <p class="mt-0.5 text-xs">
              This simulated transaction is marked as pending. You can finalize it as paid below.
            </p>
          </div>
        </div>

        <div class="rounded-xl bg-[#FAFAF9] p-4 space-y-2 text-sm">
          <div class="flex justify-between">
            <span class="text-[#737373]">Payment Method</span>
            <span class="font-medium text-[#171717]">
              {{ formatPaymentMethod(order.payment?.payment_method) }}
            </span>
          </div>
          <div class="flex justify-between">
            <span class="text-[#737373]">Transaction Ref</span>
            <span class="font-mono text-xs text-[#171717]">{{ order.payment?.transaction_reference }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-[#737373]">Payment Status</span>
            <BaseBadge
              :variant="order.payment_status === 'paid' ? 'success' : order.payment_status === 'failed' ? 'danger' : 'warning'"
            >
              {{ formatPaymentStatus(order.payment_status) }}
            </BaseBadge>
          </div>
        </div>

        <div class="space-y-3 pt-2">
          <p class="text-xs text-[#737373]">
            This is a demo payment simulator for portfolio testing. Select an outcome to test:
          </p>

          <BaseButton
            variant="primary"
            size="lg"
            block
            :loading="processing"
            data-testid="simulate-success-btn"
            @click="simulate('success')"
          >
            <CheckCircle2 class="h-4 w-4" />
            <span>Simulate Successful Payment</span>
          </BaseButton>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <BaseButton
              variant="outline"
              :loading="processing"
              data-testid="simulate-pending-btn"
              @click="simulate('pending')"
            >
              <Clock class="h-4 w-4 text-amber-600" />
              <span>Simulate Pending</span>
            </BaseButton>

            <BaseButton
              variant="outline"
              :loading="processing"
              data-testid="simulate-failed-btn"
              @click="simulate('failed')"
            >
              <XCircle class="h-4 w-4 text-red-600" />
              <span>Simulate Failed</span>
            </BaseButton>
          </div>
        </div>
      </div>
    </div>
  </CustomerLayout>
</template>
