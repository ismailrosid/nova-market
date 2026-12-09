<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { User, MapPin, Package, LogOut, Plus, Trash2, Eye } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import type { Address, Order } from '@/types'
import { formatCurrency, formatDateTime, formatOrderStatus, formatPaymentStatus } from '@/utils/format'

const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const toast = useToastStore()

const activeTab = ref<'orders' | 'addresses' | 'profile'>('orders')
const orders = ref<Order[]>([])
const addresses = ref<Address[]>([])
const selectedOrder = ref<Order | null>(null)
const addressModalOpen = ref(false)
const savingProfile = ref(false)
const savingAddress = ref(false)

const profileForm = reactive({
  name: auth.user?.name || '',
  email: auth.user?.email || '',
  phone: auth.user?.phone || '',
})

const addressForm = reactive({
  label: 'Home',
  recipient_name: auth.user?.name || '',
  phone: auth.user?.phone || '',
  street_address: '',
  city: '',
  state: '',
  postal_code: '',
  country: 'Indonesia',
  is_default: false,
})

async function loadAccountData() {
  const [ordersRes, addrRes] = await Promise.all([api.get('/orders'), api.get('/addresses')])
  orders.value = ordersRes.data.data
  addresses.value = addrRes.data.data
}

async function saveProfile() {
  savingProfile.value = true
  try {
    await auth.updateProfile(profileForm)
    toast.success('Profile updated')
  } catch (err: any) {
    toast.error('Update failed', err.response?.data?.message || 'Check your inputs.')
  } finally {
    savingProfile.value = false
  }
}

async function createAddress() {
  savingAddress.value = true
  try {
    await api.post('/addresses', addressForm)
    addressModalOpen.value = false
    addressForm.street_address = ''
    addressForm.city = ''
    addressForm.state = ''
    addressForm.postal_code = ''
    await loadAccountData()
    toast.success('Address saved')
  } catch (err: any) {
    toast.error('Failed to save address', err.response?.data?.message || 'Check fields.')
  } finally {
    savingAddress.value = false
  }
}

async function deleteAddress(id: number) {
  await api.delete(`/addresses/${id}`)
  addresses.value = addresses.value.filter((a) => a.id !== id)
  toast.info('Address removed')
}

async function handleLogout() {
  await auth.logout()
  await cart.fetchCart()
  router.push('/login')
}

onMounted(loadAccountData)
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E5E5E5] pb-6">
        <div>
          <h1 class="text-2xl font-semibold text-[#171717] sm:text-3xl">My Account</h1>
          <p class="mt-1 text-sm text-[#737373]">
            Signed in as <span class="font-medium text-[#171717]">{{ auth.user?.email }}</span>
          </p>
        </div>
        <BaseButton variant="outline" size="sm" @click="handleLogout">
          <LogOut class="h-4 w-4" />
          <span>Sign Out</span>
        </BaseButton>
      </div>

      <!-- Tabs -->
      <div class="mt-6 flex gap-2 overflow-x-auto border-b border-[#E5E5E5] pb-px">
        <button
          type="button"
          :class="[
            'inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer shrink-0',
            activeTab === 'orders'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-[#737373] hover:text-[#171717]',
          ]"
          @click="activeTab = 'orders'"
        >
          <Package class="h-4 w-4" />
          <span>Order History</span>
        </button>
        <button
          type="button"
          :class="[
            'inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer shrink-0',
            activeTab === 'addresses'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-[#737373] hover:text-[#171717]',
          ]"
          @click="activeTab = 'addresses'"
        >
          <MapPin class="h-4 w-4" />
          <span>Addresses</span>
        </button>
        <button
          type="button"
          :class="[
            'inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer shrink-0',
            activeTab === 'profile'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-[#737373] hover:text-[#171717]',
          ]"
          @click="activeTab = 'profile'"
        >
          <User class="h-4 w-4" />
          <span>Profile</span>
        </button>
      </div>

      <!-- Orders Tab -->
      <div v-if="activeTab === 'orders'" class="mt-6 space-y-4">
        <div
          v-if="orders.length === 0"
          class="rounded-2xl border border-[#E5E5E5] bg-white p-10 text-center text-sm text-[#737373]"
        >
          You have not placed any orders yet.
        </div>

        <div
          v-for="order in orders"
          :key="order.id"
          data-testid="account-order-row"
          class="rounded-2xl border border-[#E5E5E5] bg-white p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
              <span class="font-mono text-sm font-semibold text-[#171717]">{{ order.order_number }}</span>
              <BaseBadge :variant="order.payment_status === 'paid' ? 'success' : 'warning'">
                {{ formatPaymentStatus(order.payment_status) }}
              </BaseBadge>
              <BaseBadge variant="primary">{{ formatOrderStatus(order.status) }}</BaseBadge>
            </div>
            <p class="text-xs text-[#737373]">
              {{ formatDateTime(order.created_at) }} · {{ order.items?.length ?? 0 }} item(s)
            </p>
          </div>

          <div class="flex items-center gap-4">
            <span class="text-base font-semibold text-[#171717]">{{ formatCurrency(order.total) }}</span>
            <BaseButton variant="outline" size="sm" @click="selectedOrder = order">
              <Eye class="h-4 w-4" />
              <span>Details</span>
            </BaseButton>
          </div>
        </div>
      </div>

      <!-- Addresses Tab -->
      <div v-if="activeTab === 'addresses'" class="mt-6 space-y-4">
        <div class="flex justify-end">
          <BaseButton variant="primary" size="sm" @click="addressModalOpen = true">
            <Plus class="h-4 w-4" />
            <span>Add Address</span>
          </BaseButton>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <div
            v-for="addr in addresses"
            :key="addr.id"
            class="rounded-2xl border border-[#E5E5E5] bg-white p-5 flex flex-col justify-between gap-4"
          >
            <div class="space-y-1 text-sm">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-[#171717]">{{ addr.label }}</span>
                <BaseBadge v-if="addr.is_default" variant="primary">Default</BaseBadge>
              </div>
              <p class="font-medium text-[#171717]">{{ addr.recipient_name }}</p>
              <p class="text-[#737373]">{{ addr.street_address }}</p>
              <p class="text-[#737373]">{{ addr.city }}, {{ addr.state }} {{ addr.postal_code }}</p>
              <p class="text-xs text-[#737373]">{{ addr.phone }}</p>
            </div>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 text-xs font-medium text-red-600 hover:underline self-start cursor-pointer"
              @click="deleteAddress(addr.id)"
            >
              <Trash2 class="h-3.5 w-3.5" />
              <span>Remove</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Profile Tab -->
      <div v-if="activeTab === 'profile'" class="mt-6 max-w-lg">
        <form class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4" @submit.prevent="saveProfile">
          <BaseInput v-model="profileForm.name" label="Full Name" required />
          <BaseInput v-model="profileForm.email" label="Email Address" type="email" required />
          <BaseInput v-model="profileForm.phone" label="Phone Number" />
          <BaseButton type="submit" variant="primary" :loading="savingProfile">
            Save Changes
          </BaseButton>
        </form>
      </div>
    </div>

    <!-- Order Details Modal -->
    <BaseModal :open="Boolean(selectedOrder)" :title="`Order ${selectedOrder?.order_number}`" @close="selectedOrder = null">
      <div v-if="selectedOrder" class="space-y-4 text-sm">
        <div class="flex justify-between">
          <span class="text-[#737373]">Order Status</span>
          <BaseBadge variant="primary">{{ formatOrderStatus(selectedOrder.status) }}</BaseBadge>
        </div>
        <div class="flex justify-between">
          <span class="text-[#737373]">Payment Status</span>
          <BaseBadge :variant="selectedOrder.payment_status === 'paid' ? 'success' : 'warning'">
            {{ formatPaymentStatus(selectedOrder.payment_status) }}
          </BaseBadge>
        </div>
        <div class="border-t border-[#E5E5E5] pt-3">
          <p class="font-semibold text-[#171717]">Shipping To</p>
          <p class="text-[#737373]">
            {{ selectedOrder.recipient_name }} · {{ selectedOrder.shipping_address }},
            {{ selectedOrder.shipping_city }}, {{ selectedOrder.shipping_state }} {{ selectedOrder.shipping_postal_code }}
          </p>
        </div>
        <div class="border-t border-[#E5E5E5] pt-3 space-y-2">
          <p class="font-semibold text-[#171717]">Items</p>
          <div v-for="item in selectedOrder.items" :key="item.id" class="flex justify-between">
            <span>{{ item.product_name }} × {{ item.quantity }}</span>
            <span class="font-medium">{{ formatCurrency(item.line_total) }}</span>
          </div>
        </div>
        <div class="border-t border-[#E5E5E5] pt-3 flex justify-between font-semibold text-base">
          <span>Total</span>
          <span>{{ formatCurrency(selectedOrder.total) }}</span>
        </div>
      </div>
    </BaseModal>

    <!-- Add Address Modal -->
    <BaseModal :open="addressModalOpen" title="Add Shipping Address" @close="addressModalOpen = false">
      <form class="space-y-4" @submit.prevent="createAddress">
        <BaseInput v-model="addressForm.label" label="Label (e.g. Home, Office)" required />
        <BaseInput v-model="addressForm.recipient_name" label="Recipient Name" required />
        <BaseInput v-model="addressForm.phone" label="Phone" required />
        <BaseInput v-model="addressForm.street_address" label="Street Address" required />
        <div class="grid grid-cols-2 gap-3">
          <BaseInput v-model="addressForm.city" label="City / Regency" required />
          <BaseInput v-model="addressForm.state" label="Province" required />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <BaseInput v-model="addressForm.postal_code" label="Postal Code" required />
          <BaseInput v-model="addressForm.country" label="Country" required />
        </div>
        <label class="flex items-center gap-2 text-sm">
          <input v-model="addressForm.is_default" type="checkbox" class="h-4 w-4 rounded" />
          <span>Set as default address</span>
        </label>
        <BaseButton type="submit" variant="primary" block :loading="savingAddress">Save Address</BaseButton>
      </form>
    </BaseModal>
  </CustomerLayout>
</template>
