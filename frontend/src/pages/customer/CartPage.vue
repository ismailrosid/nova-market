<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { Minus, Plus, Trash2, ArrowRight, ShoppingBag } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import { formatCurrency } from '@/utils/format'

const router = useRouter()
const cart = useCartStore()
const toast = useToastStore()

async function updateQty(itemId: number, qty: number) {
  try {
    await cart.updateQuantity(itemId, qty)
  } catch (err: any) {
    toast.error('Stock limit', err.response?.data?.message || 'Unable to update quantity.')
  }
}

async function removeItem(itemId: number) {
  await cart.removeItem(itemId)
  toast.info('Removed from cart')
}

onMounted(() => {
  cart.fetchCart()
})
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between border-b border-[#E5E5E5] pb-5">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-[#171717] sm:text-3xl">Shopping Cart</h1>
          <p class="mt-1 text-sm text-[#737373]">{{ cart.itemCount }} item(s) in your bag</p>
        </div>
        <RouterLink to="/catalog" class="text-sm font-medium text-[#2563EB] hover:underline">
          Continue Shopping
        </RouterLink>
      </div>

      <div v-if="cart.loading" class="mt-8 space-y-4 animate-pulse">
        <div class="h-28 rounded-2xl bg-white border border-[#E5E5E5]" />
        <div class="h-28 rounded-2xl bg-white border border-[#E5E5E5]" />
      </div>

      <div v-else-if="cart.items.length === 0" class="mt-10">
        <EmptyState
          title="Your shopping cart is empty"
          description="Explore our curated catalog to find objects designed for your workspace and home."
        >
          <template #action>
            <RouterLink to="/catalog">
              <BaseButton variant="primary">
                <ShoppingBag class="h-4 w-4" />
                <span>Browse Catalog</span>
              </BaseButton>
            </RouterLink>
          </template>
        </EmptyState>
      </div>

      <div v-else class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
        <!-- Items -->
        <div class="lg:col-span-8 space-y-4">
          <div
            v-for="item in cart.items"
            :key="item.id"
            data-testid="cart-item"
            class="flex gap-4 rounded-2xl border border-[#E5E5E5] bg-white p-4 sm:p-5"
          >
            <RouterLink
              :to="`/products/${item.slug}`"
              class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-[#F5F5F4]"
            >
              <img
                :src="item.image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=300&q=80'"
                :alt="item.name"
                class="h-full w-full object-cover"
              />
            </RouterLink>

            <div class="flex flex-1 flex-col justify-between min-w-0">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p v-if="item.brand" class="text-xs font-medium text-[#737373]">{{ item.brand }}</p>
                  <RouterLink
                    :to="`/products/${item.slug}`"
                    class="block truncate text-sm font-semibold text-[#171717] hover:text-[#2563EB] sm:text-base"
                  >
                    {{ item.name }}
                  </RouterLink>
                  <p v-if="item.variant_label" class="mt-0.5 text-xs text-[#737373]">
                    {{ item.variant_label }}
                  </p>
                </div>

                <button
                  type="button"
                  aria-label="Remove item"
                  data-testid="remove-cart-item"
                  class="rounded-lg p-1.5 text-[#737373] hover:bg-red-50 hover:text-red-600 cursor-pointer"
                  @click="removeItem(item.id)"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>

              <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex h-9 items-center rounded-xl border border-[#E5E5E5] bg-[#FAFAF9]">
                  <button
                    type="button"
                    aria-label="Decrease quantity"
                    data-testid="decrease-qty"
                    class="flex h-full w-9 items-center justify-center text-[#171717] hover:bg-white rounded-l-xl cursor-pointer"
                    @click="updateQty(item.id, item.quantity - 1)"
                  >
                    <Minus class="h-3.5 w-3.5" />
                  </button>
                  <span data-testid="item-qty" class="w-8 text-center text-xs font-semibold">{{ item.quantity }}</span>
                  <button
                    type="button"
                    aria-label="Increase quantity"
                    data-testid="increase-qty"
                    :disabled="item.quantity >= item.available_stock"
                    class="flex h-full w-9 items-center justify-center text-[#171717] hover:bg-white rounded-r-xl disabled:opacity-40 cursor-pointer"
                    @click="updateQty(item.id, item.quantity + 1)"
                  >
                    <Plus class="h-3.5 w-3.5" />
                  </button>
                </div>

                <div class="text-right">
                  <p class="text-sm font-semibold text-[#171717]">{{ formatCurrency(item.line_total) }}</p>
                  <p class="text-[11px] text-[#737373]">{{ formatCurrency(item.unit_price) }} each</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Summary -->
        <div class="lg:col-span-4">
          <div class="sticky top-28 rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-5">
            <h2 class="text-lg font-semibold text-[#171717]">Order Summary</h2>

            <div class="space-y-3 border-b border-[#E5E5E5] pb-4 text-sm">
              <div class="flex justify-between">
                <span class="text-[#737373]">Subtotal</span>
                <span data-testid="cart-subtotal" class="font-medium text-[#171717]">
                  {{ formatCurrency(cart.subtotal) }}
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#737373]">Shipping</span>
                <span class="text-[#737373]">Calculated at checkout</span>
              </div>
            </div>

            <div class="flex justify-between text-base font-semibold text-[#171717]">
              <span>Estimated Total</span>
              <span>{{ formatCurrency(cart.subtotal) }}</span>
            </div>

            <BaseButton
              variant="primary"
              size="lg"
              block
              data-testid="proceed-checkout-btn"
              @click="router.push('/checkout')"
            >
              <span>Proceed to Checkout</span>
              <ArrowRight class="h-4 w-4" />
            </BaseButton>
          </div>
        </div>
      </div>
    </div>
  </CustomerLayout>
</template>
