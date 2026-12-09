<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ShoppingBag, Star } from 'lucide-vue-next'
import type { Product } from '@/types'
import { formatPrice } from '@/utils/format'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'

interface Props {
  product: Product
}

const props = defineProps<Props>()
const cartStore = useCartStore()
const toast = useToastStore()
const adding = ref(false)

async function quickAdd(e: Event) {
  e.preventDefault()
  e.stopPropagation()
  if (!props.product.in_stock || adding.value) return
  adding.value = true
  try {
    await cartStore.addItem(props.product.id, 1)
    toast.success('Added to cart', props.product.name)
  } catch (err: any) {
    toast.error('Unable to add item', err.response?.data?.message || 'Please check stock availability.')
  } finally {
    adding.value = false
  }
}
</script>

<template>
  <RouterLink
    :to="`/products/${product.slug}`"
    class="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
    data-testid="product-card"
  >
    <div class="relative aspect-square overflow-hidden bg-[#F5F5F4]">
      <img
        :src="product.primary_image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80'"
        :alt="product.name"
        loading="lazy"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
      />

      <div class="absolute left-3 top-3 flex flex-col gap-1.5">
        <span
          v-if="product.discount_percentage > 0"
          class="rounded-full bg-[#171717] px-2.5 py-0.5 text-[11px] font-semibold text-white"
        >
          -{{ product.discount_percentage }}%
        </span>
        <span
          v-if="!product.in_stock"
          class="rounded-full bg-red-600 px-2.5 py-0.5 text-[11px] font-semibold text-white"
        >
          Out of Stock
        </span>
      </div>

      <button
        type="button"
        :disabled="!product.in_stock || adding"
        aria-label="Quick add to cart"
        class="absolute bottom-3 right-3 flex h-10 w-10 items-center justify-center rounded-xl bg-white/95 text-[#171717] shadow-sm backdrop-blur-xs transition-all duration-200 hover:bg-[#2563EB] hover:text-white disabled:opacity-40 cursor-pointer"
        @click="quickAdd"
      >
        <ShoppingBag class="h-4 w-4" />
      </button>
    </div>

    <div class="flex flex-1 flex-col p-3.5 sm:p-4">
      <div class="flex items-center justify-between gap-2 text-xs text-[#737373]">
        <span class="truncate font-medium">{{ product.brand?.name || product.category?.name || 'Nova' }}</span>
        <span class="inline-flex items-center gap-1 shrink-0">
          <Star class="h-3.5 w-3.5 fill-[#F59E0B] text-[#F59E0B]" />
          <span class="font-medium text-[#171717]">{{ product.rating_avg.toFixed(1) }}</span>
        </span>
      </div>

      <h3 class="mt-1.5 line-clamp-2 text-sm font-medium text-[#171717] group-hover:text-[#2563EB] transition-colors">
        {{ product.name }}
      </h3>

      <div class="mt-auto pt-3 flex items-baseline gap-2">
        <span class="text-base font-semibold text-[#171717]">{{ formatPrice(product.price) }}</span>
        <span
          v-if="product.compare_at_price && product.compare_at_price > product.price"
          class="text-xs text-[#737373] line-through"
        >
          {{ formatPrice(product.compare_at_price) }}
        </span>
      </div>
    </div>
  </RouterLink>
</template>
