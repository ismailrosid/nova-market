<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, Sparkles, ShieldCheck, Truck } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductSkeleton from '@/components/common/ProductSkeleton.vue'
import api from '@/services/api'
import type { Category, Product } from '@/types'

const loading = ref(true)
const spotlight = ref<{
  product_id: number
  label: string
  title: string
  image: string | null
  slug: string
} | null>(null)
const promos = ref<{
  primary: {
    badge: string
    title: string
    description: string
    button_text: string
    category_slug: string
    image: string
  }
  secondary: {
    badge: string
    title: string
    description: string
    button_text: string
    category_slug: string
    image: string
  }
} | null>(null)
const categories = ref<Category[]>([])
const featured = ref<Product[]>([])
const trending = ref<Product[]>([])
const recommended = ref<Product[]>([])

onMounted(async () => {
  try {
    const { data } = await api.get('/storefront/home')
    spotlight.value = data.spotlight
    promos.value = data.promos
    categories.value = data.categories
    featured.value = data.featured
    trending.value = data.trending
    recommended.value = data.recommended
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <CustomerLayout>
    <!-- Hero Banner -->
    <section class="border-b border-[#E5E5E5] bg-white">
      <div class="mx-auto grid max-w-[1280px] grid-cols-1 items-center gap-8 px-4 py-10 sm:px-6 md:py-16 lg:grid-cols-12 lg:gap-12 lg:px-8">
        <div class="lg:col-span-6 space-y-6">
          <div class="inline-flex items-center gap-2 rounded-full border border-[#E5E5E5] bg-[#FAFAF9] px-3.5 py-1.5 text-xs font-medium text-[#171717]">
            <Sparkles class="h-3.5 w-3.5 text-[#F59E0B]" />
            <span>Curated Collection 2026</span>
          </div>

          <h1 class="text-4xl font-semibold tracking-tight text-[#171717] sm:text-5xl lg:text-6xl leading-[1.08]">
            Objects designed for
            <span class="font-['Playfair_Display'] italic font-medium text-[#2563EB]">
              considered
            </span>
            living.
          </h1>

          <p class="max-w-lg text-base leading-relaxed text-[#737373] sm:text-lg">
            Discover tactile workspace tools, reference acoustics, and minimalist home essentials crafted to elevate your everyday ritual.
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <RouterLink
              to="/catalog"
              class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-[#171717] px-6 text-sm font-medium text-white transition-colors hover:bg-[#262626]"
            >
              <span>Shop Catalog</span>
              <ArrowRight class="h-4 w-4" />
            </RouterLink>
            <RouterLink
              to="/catalog?featured=1"
              class="inline-flex h-12 items-center justify-center rounded-xl border border-[#E5E5E5] bg-white px-6 text-sm font-medium text-[#171717] transition-colors hover:bg-[#FAFAF9]"
            >
              Featured Drops
            </RouterLink>
          </div>

          <div class="grid grid-cols-2 gap-4 pt-4 border-t border-[#E5E5E5] max-w-md">
            <div class="flex items-center gap-2.5 text-xs text-[#737373]">
              <Truck class="h-4 w-4 text-[#171717] shrink-0" />
              <span>Express tracked shipping</span>
            </div>
            <div class="flex items-center gap-2.5 text-xs text-[#737373]">
              <ShieldCheck class="h-4 w-4 text-[#171717] shrink-0" />
              <span>2-year craftsmanship warranty</span>
            </div>
          </div>
        </div>

        <div class="lg:col-span-6">
          <div v-if="loading" class="relative overflow-hidden rounded-2xl bg-[#F5F5F4] aspect-[4/3] lg:aspect-[5/4] animate-pulse">
            <div class="absolute inset-x-4 bottom-4 h-16 rounded-xl bg-white/80" />
          </div>
          <div v-else-if="spotlight" class="relative overflow-hidden rounded-2xl bg-[#F5F5F4] aspect-[4/3] lg:aspect-[5/4]">
            <img
              :src="spotlight.image || 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1200&q=85'"
              :alt="spotlight.title"
              class="h-full w-full object-cover"
            />
            <div class="absolute inset-x-4 bottom-4 rounded-xl bg-white/90 p-4 backdrop-blur-md border border-white/60 shadow-sm flex items-center justify-between gap-4">
              <div>
                <p class="text-xs font-medium uppercase tracking-wider text-[#737373]">
                  {{ spotlight.label }}
                </p>
                <p class="text-sm font-semibold text-[#171717]">
                  {{ spotlight.title }}
                </p>
              </div>
              <RouterLink
                :to="`/products/${spotlight.slug}`"
                class="shrink-0 rounded-lg bg-[#2563EB] px-3.5 py-2 text-xs font-medium text-white hover:bg-[#1D4ED8]"
              >
                View
              </RouterLink>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Categories -->
    <section class="mx-auto max-w-[1280px] px-4 py-12 sm:px-6 lg:px-8">
      <div class="flex items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Browse</p>
          <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#171717]">Shop by Category</h2>
        </div>
        <RouterLink to="/catalog" class="text-sm font-medium text-[#171717] hover:text-[#2563EB] inline-flex items-center gap-1">
          <span>All Categories</span>
          <ArrowRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <div class="mt-6 flex gap-4 overflow-x-auto pb-2 no-scrollbar md:grid md:grid-cols-3 lg:grid-cols-6 md:overflow-visible">
        <RouterLink
          v-for="cat in categories"
          :key="cat.id"
          :to="`/catalog?category=${cat.slug}`"
          class="group shrink-0 w-40 md:w-auto overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white transition-all hover:-translate-y-0.5 hover:shadow-sm"
        >
          <div class="aspect-[4/3] overflow-hidden bg-[#F5F5F4]">
            <img
              :src="cat.image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=400&q=80'"
              :alt="cat.name"
              loading="lazy"
              class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
          </div>
          <div class="p-3">
            <h3 class="truncate text-sm font-medium text-[#171717] group-hover:text-[#2563EB]">{{ cat.name }}</h3>
            <p class="text-xs text-[#737373]">{{ cat.products_count ?? 0 }} items</p>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Featured Products -->
    <section class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <div class="flex items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Editorial Pick</p>
          <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#171717]">Featured Products</h2>
        </div>
        <RouterLink to="/catalog?featured=1" class="text-sm font-medium text-[#171717] hover:text-[#2563EB] inline-flex items-center gap-1">
          <span>View all</span>
          <ArrowRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <div class="mt-6">
        <ProductSkeleton v-if="loading" :count="4" />
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          <ProductCard v-for="product in featured.slice(0, 4)" :key="product.id" :product="product" />
        </div>
      </div>
    </section>

    <!-- Bento Promotional Section -->
    <section class="mx-auto max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 gap-4 md:grid-cols-12 lg:gap-6">
        <div class="relative overflow-hidden rounded-2xl bg-[#171717] text-white md:col-span-7 min-h-[280px] flex flex-col justify-end p-6 sm:p-8">
          <img
            :src="promos?.primary.image || 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=1000&q=80'"
            :alt="promos?.primary.title || 'Workspace Setup'"
            class="absolute inset-0 h-full w-full object-cover opacity-45"
          />
          <div class="relative z-10 max-w-md space-y-3">
            <span class="inline-block rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur-xs">
              {{ promos?.primary.badge || 'Workspace Architecture' }}
            </span>
            <h3 class="text-2xl font-semibold sm:text-3xl">
              {{ promos?.primary.title || 'Tactile Precision for Your Desk' }}
            </h3>
            <p class="text-sm text-white/80">
              {{ promos?.primary.description || 'CNC-milled mechanical keyboards, merino wool mats, and CRI 97+ studio lighting.' }}
            </p>
            <RouterLink
              :to="promos?.primary.category_slug ? `/catalog?category=${promos.primary.category_slug}` : '/catalog'"
              class="inline-flex h-10 items-center gap-2 rounded-xl bg-white px-4 text-xs font-semibold text-[#171717] hover:bg-[#FAFAF9]"
            >
              <span>{{ promos?.primary.button_text || 'Explore Workspace' }}</span>
              <ArrowRight class="h-3.5 w-3.5" />
            </RouterLink>
          </div>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white md:col-span-5 min-h-[280px] flex flex-col justify-end p-6 sm:p-8">
          <img
            :src="promos?.secondary.image || 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'"
            :alt="promos?.secondary.title || 'Carry and Travel'"
            class="absolute inset-0 h-full w-full object-cover opacity-20"
          />
          <div class="relative z-10 space-y-3">
            <span class="inline-block rounded-full bg-[#2563EB]/10 px-3 py-1 text-xs font-semibold text-[#2563EB]">
              {{ promos?.secondary.badge || 'Carry & Travel' }}
            </span>
            <h3 class="text-2xl font-semibold text-[#171717]">
              {{ promos?.secondary.title || 'Built for Seamless Transit' }}
            </h3>
            <p class="text-sm text-[#737373]">
              {{ promos?.secondary.description || 'Weatherproof ballistic nylon packs and modular organizers for studio-to-flight commutes.' }}
            </p>
            <RouterLink
              :to="promos?.secondary.category_slug ? `/catalog?category=${promos.secondary.category_slug}` : '/catalog'"
              class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#171717] px-4 text-xs font-semibold text-white hover:bg-[#262626]"
            >
              <span>{{ promos?.secondary.button_text || 'Shop Carry' }}</span>
              <ArrowRight class="h-3.5 w-3.5" />
            </RouterLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Trending Products -->
    <section class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <div class="flex items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-[#F59E0B]">Most Popular</p>
          <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#171717]">Trending Now</h2>
        </div>
        <RouterLink to="/catalog?trending=1" class="text-sm font-medium text-[#171717] hover:text-[#2563EB] inline-flex items-center gap-1">
          <span>View all</span>
          <ArrowRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <div class="mt-6">
        <ProductSkeleton v-if="loading" :count="4" />
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          <ProductCard v-for="product in trending.slice(0, 4)" :key="product.id" :product="product" />
        </div>
      </div>
    </section>

    <!-- Recommended Products -->
    <section class="mx-auto max-w-[1280px] px-4 py-8 pb-16 sm:px-6 lg:px-8">
      <div class="flex items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-[#737373]">Top Rated</p>
          <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#171717]">Recommended for You</h2>
        </div>
        <RouterLink to="/catalog" class="text-sm font-medium text-[#171717] hover:text-[#2563EB] inline-flex items-center gap-1">
          <span>Browse catalog</span>
          <ArrowRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <div class="mt-6">
        <ProductSkeleton v-if="loading" :count="4" />
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          <ProductCard v-for="product in recommended.slice(0, 4)" :key="product.id" :product="product" />
        </div>
      </div>
    </section>
  </CustomerLayout>
</template>
