<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Landmark, Building2, QrCode, Wallet, Banknote, Lock } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import api from '@/services/api'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import type { Address, ShippingMethod } from '@/types'
import { formatCurrency } from '@/utils/format'

const router = useRouter()
const cart = useCartStore()
const auth = useAuthStore()
const toast = useToastStore()

const shippingMethods = ref<ShippingMethod[]>([])
const savedAddresses = ref<Address[]>([])
const submitting = ref(false)
const errors = ref<Record<string, string[]>>({})

const form = reactive({
  recipient_name: auth.user?.name || '',
  recipient_email: auth.user?.email || '',
  recipient_phone: auth.user?.phone || '',
  shipping_address: '',
  shipping_city: '',
  shipping_state: '',
  shipping_postal_code: '',
  shipping_country: 'Indonesia',
  shipping_method_id: 0,
  payment_method: 'virtual_account',
  notes: '',
})

const paymentMethods = [
  { id: 'bank_transfer', label: 'Bank Transfer (Simulated)', icon: Landmark },
  { id: 'virtual_account', label: 'Virtual Account (Simulated)', icon: Building2 },
  { id: 'qris', label: 'QRIS (Simulated)', icon: QrCode },
  { id: 'e_wallet', label: 'E-Wallet (GoPay / OVO / DANA)', icon: Wallet },
  { id: 'cod', label: 'Cash on Delivery (COD)', icon: Banknote },
]

const selectedShipping = computed(() =>
  shippingMethods.value.find((m) => m.id === form.shipping_method_id)
)

const total = computed(() => cart.subtotal + (selectedShipping.value?.price ?? 0))

function applyAddress(addr: Address) {
  form.recipient_name = addr.recipient_name
  form.recipient_phone = addr.phone
  form.shipping_address = addr.street_address
  form.shipping_city = addr.city
  form.shipping_state = addr.state
  form.shipping_postal_code = addr.postal_code
  form.shipping_country = addr.country
}

async function placeOrder() {
  errors.value = {}
  submitting.value = true
  try {
    const { data } = await api.post('/checkout', form)
    await cart.fetchCart()
    toast.success('Order created', 'Proceeding to payment simulation.')
    router.push(`/payment/${data.data.order_number}`)
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      errors.value = err.response.data.errors
    }
    toast.error('Checkout error', err.response?.data?.message || 'Please check the required fields.')
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  const [, shipRes] = await Promise.all([
    cart.fetchCart(),
    api.get('/shipping-methods'),
  ])

  if (cart.items.length === 0) {
    router.replace('/cart')
    return
  }

  shippingMethods.value = shipRes.data.data
  if (shippingMethods.value.length > 0) {
    form.shipping_method_id = shippingMethods.value[0].id
  }

  if (auth.isAuthenticated) {
    try {
      const addrRes = await api.get('/addresses')
      savedAddresses.value = addrRes.data.data
      const def = savedAddresses.value.find((a) => a.is_default) || savedAddresses.value[0]
      if (def) applyAddress(def)
    } catch {
      // ignore
    }
  }
})
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <div class="border-b border-[#E5E5E5] pb-5">
        <h1 class="text-2xl font-semibold tracking-tight text-[#171717] sm:text-3xl">Checkout</h1>
        <p class="mt-1 text-sm text-[#737373]">Complete your shipping and payment details</p>
      </div>

      <form class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12" @submit.prevent="placeOrder">
        <!-- Left Column -->
        <div class="lg:col-span-7 space-y-6">
          <!-- Saved Addresses -->
          <div v-if="savedAddresses.length > 0" class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-3">
            <h2 class="text-sm font-semibold text-[#171717]">Saved Addresses</h2>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
              <button
                v-for="addr in savedAddresses"
                :key="addr.id"
                type="button"
                class="rounded-xl border border-[#E5E5E5] p-3 text-left text-xs hover:border-[#2563EB] cursor-pointer"
                @click="applyAddress(addr)"
              >
                <p class="font-semibold text-[#171717]">{{ addr.label }} · {{ addr.recipient_name }}</p>
                <p class="mt-0.5 text-[#737373] truncate">{{ addr.street_address }}, {{ addr.city }}</p>
              </button>
            </div>
          </div>

          <!-- Recipient & Shipping Address -->
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#171717]">Recipient &amp; Shipping Address</h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <BaseInput
                v-model="form.recipient_name"
                label="Full Name"
                required
                placeholder="Bima Pratama"
                :error="errors.recipient_name?.[0]"
              />
              <BaseInput
                v-model="form.recipient_email"
                label="Email Address"
                type="email"
                required
                placeholder="bima@example.com"
                :error="errors.recipient_email?.[0]"
              />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <BaseInput
                v-model="form.recipient_phone"
                label="Phone Number"
                required
                placeholder="+62 812-3456-7890"
                :error="errors.recipient_phone?.[0]"
              />
              <BaseInput
                v-model="form.shipping_country"
                label="Country"
                required
                placeholder="Indonesia"
                :error="errors.shipping_country?.[0]"
              />
            </div>

            <BaseInput
              v-model="form.shipping_address"
              label="Street Address"
              required
              placeholder="Jl. Senopati No. 48, Kel. Senayan, Kec. Kebayoran Baru"
              :error="errors.shipping_address?.[0]"
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <BaseInput
                v-model="form.shipping_city"
                label="City / Regency"
                required
                placeholder="Jakarta Selatan"
                :error="errors.shipping_city?.[0]"
              />
              <BaseInput
                v-model="form.shipping_state"
                label="Province"
                required
                placeholder="DKI Jakarta"
                :error="errors.shipping_state?.[0]"
              />
              <BaseInput
                v-model="form.shipping_postal_code"
                label="Postal Code"
                required
                placeholder="12190"
                :error="errors.shipping_postal_code?.[0]"
              />
            </div>
          </div>

          <!-- Shipping Method -->
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#171717]">Shipping Method</h2>
            <div class="space-y-2.5">
              <label
                v-for="method in shippingMethods"
                :key="method.id"
                :class="[
                  'flex items-center justify-between gap-4 rounded-xl border p-4 cursor-pointer transition-colors',
                  form.shipping_method_id === method.id
                    ? 'border-[#2563EB] bg-[#2563EB]/5'
                    : 'border-[#E5E5E5] hover:bg-[#FAFAF9]',
                ]"
              >
                <div class="flex items-center gap-3">
                  <input
                    v-model="form.shipping_method_id"
                    type="radio"
                    :value="method.id"
                    class="h-4 w-4 text-[#2563EB]"
                  />
                  <div>
                    <p class="text-sm font-medium text-[#171717]">{{ method.name }}</p>
                    <p class="text-xs text-[#737373]">{{ method.estimated_days }} · {{ method.description }}</p>
                  </div>
                </div>
                <span class="text-sm font-semibold text-[#171717]">{{ formatCurrency(method.price) }}</span>
              </label>
            </div>
          </div>

          <!-- Payment Method -->
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#171717]">Payment Method</h2>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
              <label
                v-for="pm in paymentMethods"
                :key="pm.id"
                :class="[
                  'flex items-center gap-3 rounded-xl border p-3.5 cursor-pointer transition-colors',
                  form.payment_method === pm.id
                    ? 'border-[#2563EB] bg-[#2563EB]/5'
                    : 'border-[#E5E5E5] hover:bg-[#FAFAF9]',
                ]"
              >
                <input
                  v-model="form.payment_method"
                  type="radio"
                  :value="pm.id"
                  class="h-4 w-4 text-[#2563EB]"
                />
                <component :is="pm.icon" class="h-4 w-4 shrink-0 text-[#525252]" />
                <span class="text-sm font-medium text-[#171717]">{{ pm.label }}</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-5">
          <div class="sticky top-28 rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-5">
            <h2 class="text-lg font-semibold text-[#171717]">Order Summary</h2>

            <div class="max-h-72 overflow-y-auto divide-y divide-[#E5E5E5]">
              <div v-for="item in cart.items" :key="item.id" class="flex items-center gap-3 py-3">
                <img
                  :src="item.image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=150&q=80'"
                  :alt="item.name"
                  class="h-14 w-14 rounded-lg object-cover bg-[#F5F5F4]"
                />
                <div class="flex-1 min-w-0">
                  <p class="truncate text-sm font-medium text-[#171717]">{{ item.name }}</p>
                  <p class="text-xs text-[#737373]">
                    Qty {{ item.quantity }} <span v-if="item.variant_label">· {{ item.variant_label }}</span>
                  </p>
                </div>
                <span class="text-sm font-medium text-[#171717]">{{ formatCurrency(item.line_total) }}</span>
              </div>
            </div>

            <div class="space-y-2.5 border-t border-[#E5E5E5] pt-4 text-sm">
              <div class="flex justify-between">
                <span class="text-[#737373]">Subtotal</span>
                <span class="font-medium text-[#171717]">{{ formatCurrency(cart.subtotal) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#737373]">Shipping</span>
                <span class="font-medium text-[#171717]">
                  {{ formatCurrency(selectedShipping?.price ?? 0) }}
                </span>
              </div>
              <div class="flex justify-between border-t border-[#E5E5E5] pt-3 text-base font-semibold text-[#171717]">
                <span>Total</span>
                <span>{{ formatCurrency(total) }}</span>
              </div>
            </div>

            <BaseButton
              type="submit"
              variant="primary"
              size="lg"
              block
              :loading="submitting"
              :disabled="!form.shipping_method_id"
              data-testid="place-order-btn"
            >
              <Lock class="h-4 w-4" />
              <span>Place Order &amp; Continue</span>
            </BaseButton>
          </div>
        </div>
      </form>
    </div>
  </CustomerLayout>
</template>
