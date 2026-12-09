<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Star, Minus, Plus, ShoppingBag, Zap, CheckCircle2, ShieldCheck, Truck } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import api from '@/services/api'
import type { Product, ProductVariant } from '@/types'
import { formatDate, formatPrice } from '@/utils/format'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const auth = useAuthStore()
const toast = useToastStore()

const loading = ref(true)
const product = ref<Product | null>(null)
const related = ref<Product[]>([])
const activeImage = ref('')
const selectedVariant = ref<ProductVariant | null>(null)
const quantity = ref(1)
const adding = ref(false)

const reviewForm = ref({
  rating: 5,
  title: '',
  comment: '',
})
const submittingReview = ref(false)

const displayPrice = computed(() => {
  if (!product.value) return 0
  return product.value.price + (selectedVariant.value?.price_adjustment ?? 0)
})

const availableStock = computed(() => {
  if (!product.value) return 0
  return selectedVariant.value ? selectedVariant.value.stock : product.value.stock
})

async function loadProduct() {
  loading.value = true
  try {
    const { data } = await api.get(`/products/${route.params.slug}`)
    product.value = data.data
    related.value = data.related || []
    activeImage.value =
      data.data.images?.[0]?.url ||
      data.data.primary_image ||
      'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'
    selectedVariant.value = data.data.variants?.length ? data.data.variants[0] : null
    quantity.value = 1
  } finally {
    loading.value = false
  }
}

async function handleAddToCart(redirectToCheckout = false) {
  if (!product.value || availableStock.value <= 0) return
  adding.value = true
  try {
    await cart.addItem(product.value.id, quantity.value, selectedVariant.value?.id ?? null)
    toast.success('Added to cart', `${product.value.name} × ${quantity.value}`)
    if (redirectToCheckout) {
      router.push('/checkout')
    }
  } catch (err: any) {
    toast.error('Unable to add item', err.response?.data?.message || 'Stock limit reached.')
  } finally {
    adding.value = false
  }
}

async function submitReview() {
  if (!product.value) return
  submittingReview.value = true
  try {
    const { data } = await api.post(`/products/${product.value.id}/reviews`, reviewForm.value)
    product.value.reviews = [data.data, ...(product.value.reviews || [])]
    reviewForm.value = { rating: 5, title: '', comment: '' }
    toast.success('Thank you!', 'Your review has been published.')
  } catch (err: any) {
    toast.error('Review failed', err.response?.data?.message || 'Please check your input.')
  } finally {
    submittingReview.value = false
  }
}

watch(() => route.params.slug, loadProduct)
onMounted(loadProduct)
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8 pb-24 md:pb-12">
      <!-- Loading Skeleton -->
      <div v-if="loading" class="grid grid-cols-1 gap-8 lg:grid-cols-12 animate-pulse">
        <div class="lg:col-span-6 aspect-square rounded-2xl bg-[#F5F5F4]" />
        <div class="lg:col-span-6 space-y-4">
          <div class="h-4 w-24 rounded bg-[#F5F5F4]" />
          <div class="h-8 w-3/4 rounded bg-[#F5F5F4]" />
          <div class="h-6 w-32 rounded bg-[#F5F5F4]" />
          <div class="h-24 w-full rounded bg-[#F5F5F4]" />
        </div>
      </div>

      <template v-else-if="product">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12">
          <!-- Gallery -->
          <div class="lg:col-span-6 space-y-4">
            <div class="aspect-square overflow-hidden rounded-2xl border border-[#E5E5E5] bg-[#F5F5F4]">
              <img :src="activeImage" :alt="product.name" class="h-full w-full object-cover" />
            </div>
            <div v-if="product.images && product.images.length > 1" class="flex gap-3 overflow-x-auto">
              <button
                v-for="img in product.images"
                :key="img.id"
                type="button"
                :class="[
                  'h-20 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition-all cursor-pointer',
                  activeImage === img.url ? 'border-[#2563EB]' : 'border-[#E5E5E5] opacity-75 hover:opacity-100',
                ]"
                @click="activeImage = img.url"
              >
                <img :src="img.url" :alt="img.alt_text || product.name" class="h-full w-full object-cover" />
              </button>
            </div>
          </div>

          <!-- Info -->
          <div class="lg:col-span-6 space-y-6">
            <div>
              <div class="flex items-center gap-2 text-xs font-medium text-[#737373]">
                <span>{{ product.brand?.name || 'Nova' }}</span>
                <span>·</span>
                <span>{{ product.category?.name }}</span>
                <span>·</span>
                <span>SKU {{ product.sku }}</span>
              </div>

              <h1 class="mt-2 text-2xl font-semibold tracking-tight text-[#171717] sm:text-3xl">
                {{ product.name }}
              </h1>

              <div class="mt-3 flex items-center gap-3">
                <div class="flex items-center gap-1">
                  <Star class="h-4 w-4 fill-[#F59E0B] text-[#F59E0B]" />
                  <span class="text-sm font-semibold text-[#171717]">{{ product.rating_avg.toFixed(1) }}</span>
                </div>
                <span class="text-sm text-[#737373]">({{ product.rating_count }} reviews)</span>
                <BaseBadge v-if="availableStock > 0" variant="success">
                  In Stock ({{ availableStock }})
                </BaseBadge>
                <BaseBadge v-else variant="danger">Out of Stock</BaseBadge>
              </div>
            </div>

            <div class="flex items-baseline gap-3 border-y border-[#E5E5E5] py-4">
              <span class="text-3xl font-semibold text-[#171717]">{{ formatPrice(displayPrice) }}</span>
              <span
                v-if="product.compare_at_price && product.compare_at_price > product.price"
                class="text-base text-[#737373] line-through"
              >
                {{ formatPrice(product.compare_at_price) }}
              </span>
              <BaseBadge v-if="product.discount_percentage > 0" variant="dark">
                Save {{ product.discount_percentage }}%
              </BaseBadge>
            </div>

            <p class="text-sm leading-relaxed text-[#525252]">
              {{ product.description }}
            </p>

            <!-- Variants -->
            <div v-if="product.variants && product.variants.length > 0" class="space-y-2.5">
              <label class="block text-sm font-medium text-[#171717]">
                Select {{ product.variants[0].name }}:
                <span class="text-[#737373] font-normal">{{ selectedVariant?.value }}</span>
              </label>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="variant in product.variants"
                  :key="variant.id"
                  type="button"
                  :disabled="variant.stock <= 0"
                  :class="[
                    'h-10 rounded-xl border px-4 text-sm font-medium transition-all cursor-pointer disabled:opacity-40',
                    selectedVariant?.id === variant.id
                      ? 'border-[#2563EB] bg-[#2563EB]/10 text-[#2563EB]'
                      : 'border-[#E5E5E5] bg-white text-[#171717] hover:border-[#171717]',
                  ]"
                  @click="selectedVariant = variant; quantity = 1"
                >
                  {{ variant.value }}
                  <span v-if="variant.price_adjustment !== 0" class="ml-1 text-xs opacity-75">
                    (+{{ formatPrice(variant.price_adjustment) }})
                  </span>
                </button>
              </div>
            </div>

            <!-- Quantity & Actions -->
            <div class="space-y-4 pt-2">
              <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-[#171717]">Quantity</span>
                <div class="inline-flex h-11 items-center rounded-xl border border-[#E5E5E5] bg-white">
                  <button
                    type="button"
                    aria-label="Decrease quantity"
                    class="flex h-full w-11 items-center justify-center text-[#171717] hover:bg-[#FAFAF9] rounded-l-xl cursor-pointer"
                    @click="quantity = Math.max(1, quantity - 1)"
                  >
                    <Minus class="h-4 w-4" />
                  </button>
                  <span class="w-10 text-center text-sm font-semibold">{{ quantity }}</span>
                  <button
                    type="button"
                    aria-label="Increase quantity"
                    class="flex h-full w-11 items-center justify-center text-[#171717] hover:bg-[#FAFAF9] rounded-r-xl cursor-pointer"
                    @click="quantity = Math.min(availableStock || 1, quantity + 1)"
                  >
                    <Plus class="h-4 w-4" />
                  </button>
                </div>
              </div>

              <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <BaseButton
                  variant="primary"
                  size="lg"
                  :loading="adding"
                  :disabled="availableStock <= 0"
                  data-testid="add-to-cart-btn"
                  @click="handleAddToCart(false)"
                >
                  <ShoppingBag class="h-4 w-4" />
                  <span>Add to Cart</span>
                </BaseButton>

                <BaseButton
                  variant="dark"
                  size="lg"
                  :loading="adding"
                  :disabled="availableStock <= 0"
                  data-testid="buy-now-btn"
                  @click="handleAddToCart(true)"
                >
                  <Zap class="h-4 w-4" />
                  <span>Buy Now</span>
                </BaseButton>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-3 rounded-2xl border border-[#E5E5E5] bg-white p-4 sm:grid-cols-2">
              <div class="flex items-center gap-3 text-xs text-[#525252]">
                <Truck class="h-4 w-4 text-[#2563EB] shrink-0" />
                <span>Fast dispatch within 24 hours</span>
              </div>
              <div class="flex items-center gap-3 text-xs text-[#525252]">
                <ShieldCheck class="h-4 w-4 text-[#2563EB] shrink-0" />
                <span>30-day hassle-free returns</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Reviews Section -->
        <section class="mt-16 border-t border-[#E5E5E5] pt-12">
          <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5 space-y-4">
              <h2 class="text-xl font-semibold text-[#171717]">Customer Reviews</h2>
              <div class="flex items-center gap-3">
                <span class="text-4xl font-bold text-[#171717]">{{ product.rating_avg.toFixed(1) }}</span>
                <div>
                  <div class="flex items-center gap-1">
                    <Star
                      v-for="n in 5"
                      :key="n"
                      :class="[
                        'h-4 w-4',
                        n <= Math.round(product.rating_avg)
                          ? 'fill-[#F59E0B] text-[#F59E0B]'
                          : 'text-[#E5E5E5]',
                      ]"
                    />
                  </div>
                  <p class="mt-0.5 text-xs text-[#737373]">Based on {{ product.rating_count }} reviews</p>
                </div>
              </div>

              <form
                v-if="auth.isAuthenticated"
                class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-4"
                @submit.prevent="submitReview"
              >
                <h3 class="text-sm font-semibold text-[#171717]">Write a Review</h3>
                <BaseSelect
                  v-model="reviewForm.rating"
                  label="Rating"
                  size="sm"
                  :options="[
                    { label: '5 Stars — Exceptional', value: 5 },
                    { label: '4 Stars — Very Good', value: 4 },
                    { label: '3 Stars — Solid', value: 3 },
                    { label: '2 Stars — Fair', value: 2 },
                    { label: '1 Star — Poor', value: 1 },
                  ]"
                />
                <input
                  v-model="reviewForm.title"
                  type="text"
                  placeholder="Review headline (optional)"
                  class="h-10 w-full rounded-xl border border-[#E5E5E5] px-3 text-sm"
                />
                <textarea
                  v-model="reviewForm.comment"
                  rows="3"
                  required
                  placeholder="Share your experience with this product..."
                  class="w-full rounded-xl border border-[#E5E5E5] p-3 text-sm"
                />
                <BaseButton type="submit" variant="dark" size="sm" :loading="submittingReview">
                  Submit Review
                </BaseButton>
              </form>
            </div>

            <div class="lg:col-span-7 space-y-4">
              <div
                v-for="review in product.reviews"
                :key="review.id"
                class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-2"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-[#171717]">{{ review.author }}</span>
                    <span
                      v-if="review.is_verified_purchase"
                      class="inline-flex items-center gap-1 text-xs text-emerald-700"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" /> Verified
                    </span>
                  </div>
                  <span class="text-xs text-[#737373]">{{ formatDate(review.created_at) }}</span>
                </div>
                <div class="flex items-center gap-1">
                  <Star
                    v-for="n in 5"
                    :key="n"
                    :class="['h-3.5 w-3.5', n <= review.rating ? 'fill-[#F59E0B] text-[#F59E0B]' : 'text-[#E5E5E5]']"
                  />
                </div>
                <p v-if="review.title" class="text-sm font-medium text-[#171717]">{{ review.title }}</p>
                <p class="text-sm text-[#525252]">{{ review.comment }}</p>
              </div>
            </div>
          </div>
        </section>

        <!-- Related Products -->
        <section v-if="related.length > 0" class="mt-16 border-t border-[#E5E5E5] pt-12">
          <h2 class="text-xl font-semibold text-[#171717]">You May Also Like</h2>
          <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4 lg:gap-6">
            <ProductCard v-for="item in related" :key="item.id" :product="item" />
          </div>
        </section>
      </template>

      <!-- Sticky Mobile Add to Cart -->
      <div
        v-if="product"
        class="fixed bottom-16 inset-x-0 z-30 flex items-center justify-between gap-3 border-t border-[#E5E5E5] bg-white/95 px-4 py-3 backdrop-blur-md md:hidden"
      >
        <div>
          <p class="text-xs text-[#737373] truncate max-w-[160px]">{{ product.name }}</p>
          <p class="text-base font-semibold text-[#171717]">{{ formatPrice(displayPrice) }}</p>
        </div>
        <BaseButton
          variant="primary"
          size="sm"
          :loading="adding"
          :disabled="availableStock <= 0"
          @click="handleAddToCart(false)"
        >
          Add to Cart
        </BaseButton>
      </div>
    </div>
  </CustomerLayout>
</template>
