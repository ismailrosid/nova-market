<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { SlidersHorizontal, Search, X, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductSkeleton from '@/components/common/ProductSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import api from '@/services/api'
import type { Brand, Category, PaginationMeta, Product } from '@/types'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const mobileFilterOpen = ref(false)
const products = ref<Product[]>([])
const categories = ref<Category[]>([])
const brands = ref<Brand[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 12, total: 0 })

const filters = reactive({
  search: '',
  category: '',
  brand: '',
  min_price: '',
  max_price: '',
  in_stock: false,
  featured: false,
  trending: false,
  sort: 'popularity',
  page: 1,
})

function syncFromRoute() {
  filters.search = (route.query.search as string) || ''
  filters.category = (route.query.category as string) || ''
  filters.brand = (route.query.brand as string) || ''
  filters.min_price = (route.query.min_price as string) || ''
  filters.max_price = (route.query.max_price as string) || ''
  filters.in_stock = route.query.in_stock === '1'
  filters.featured = route.query.featured === '1'
  filters.trending = route.query.trending === '1'
  filters.sort = (route.query.sort as string) || 'popularity'
  filters.page = Number(route.query.page || 1)
}

async function fetchProducts() {
  loading.value = true
  try {
    const params: Record<string, any> = {
      sort: filters.sort,
      page: filters.page,
      per_page: 12,
    }
    if (filters.search) params.search = filters.search
    if (filters.category) params.category = filters.category
    if (filters.brand) params.brand = filters.brand
    if (filters.min_price) params.min_price = filters.min_price
    if (filters.max_price) params.max_price = filters.max_price
    if (filters.in_stock) params.in_stock = 1
    if (filters.featured) params.featured = 1
    if (filters.trending) params.trending = 1

    const { data } = await api.get('/products', { params })
    products.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

function applyFilters(resetPage = true) {
  if (resetPage) filters.page = 1
  const query: Record<string, string> = {}
  if (filters.search) query.search = filters.search
  if (filters.category) query.category = filters.category
  if (filters.brand) query.brand = filters.brand
  if (filters.min_price) query.min_price = filters.min_price
  if (filters.max_price) query.max_price = filters.max_price
  if (filters.in_stock) query.in_stock = '1'
  if (filters.featured) query.featured = '1'
  if (filters.trending) query.trending = '1'
  if (filters.sort !== 'popularity') query.sort = filters.sort
  if (filters.page > 1) query.page = String(filters.page)

  mobileFilterOpen.value = false
  router.push({ path: '/catalog', query })
}

function clearFilters() {
  filters.search = ''
  filters.category = ''
  filters.brand = ''
  filters.min_price = ''
  filters.max_price = ''
  filters.in_stock = false
  filters.featured = false
  filters.trending = false
  filters.sort = 'popularity'
  filters.page = 1
  applyFilters(true)
}

function goToPage(page: number) {
  filters.page = page
  applyFilters(false)
}

watch(
  () => route.query,
  () => {
    syncFromRoute()
    fetchProducts()
  }
)

onMounted(async () => {
  syncFromRoute()
  const [catRes, brandRes] = await Promise.all([api.get('/categories'), api.get('/brands')])
  categories.value = catRes.data.data
  brands.value = brandRes.data.data
  await fetchProducts()
})
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="flex flex-col gap-4 border-b border-[#E5E5E5] pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-[#171717] sm:text-3xl">
            Product Catalog
          </h1>
          <p class="mt-1 text-sm text-[#737373]">
            Showing {{ products.length }} of {{ meta.total }} curated products
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <button
            type="button"
            data-testid="mobile-filter-btn"
            class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#E5E5E5] bg-white px-4 text-sm font-medium text-[#171717] lg:hidden cursor-pointer"
            @click="mobileFilterOpen = true"
          >
            <SlidersHorizontal class="h-4 w-4" />
            <span>Filters</span>
          </button>

          <div class="w-52" data-testid="sort-select">
            <BaseSelect
              v-model="filters.sort"
              :options="[
                { label: 'Sort: Most Popular', value: 'popularity' },
                { label: 'Sort: Newest', value: 'newest' },
                { label: 'Price: Low to High', value: 'price_asc' },
                { label: 'Price: High to Low', value: 'price_desc' },
              ]"
              @change="applyFilters(true)"
            />
          </div>
        </div>
      </div>

      <div class="mt-8 lg:grid lg:grid-cols-12 lg:gap-8">
        <!-- Desktop Sidebar Filters -->
        <aside class="hidden lg:block lg:col-span-3 space-y-6">
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-5 space-y-6">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373]">Search</label>
              <form class="mt-2 relative" @submit.prevent="applyFilters(true)">
                <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-[#737373]" />
                <input
                  v-model="filters.search"
                  type="search"
                  placeholder="Keyword or SKU..."
                  class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-9 pr-3 text-sm focus:border-[#2563EB] focus:bg-white focus:outline-none"
                />
              </form>
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373]">Category</label>
              <div class="mt-2.5 space-y-1.5">
                <button
                  type="button"
                  :class="[
                    'w-full text-left rounded-lg px-2.5 py-1.5 text-sm transition-colors cursor-pointer',
                    !filters.category ? 'bg-[#2563EB]/10 font-medium text-[#2563EB]' : 'text-[#525252] hover:bg-[#FAFAF9]',
                  ]"
                  @click="filters.category = ''; applyFilters(true)"
                >
                  All Categories
                </button>
                <button
                  v-for="cat in categories"
                  :key="cat.id"
                  type="button"
                  :class="[
                    'w-full text-left rounded-lg px-2.5 py-1.5 text-sm transition-colors cursor-pointer flex justify-between',
                    filters.category === cat.slug
                      ? 'bg-[#2563EB]/10 font-medium text-[#2563EB]'
                      : 'text-[#525252] hover:bg-[#FAFAF9]',
                  ]"
                  @click="filters.category = cat.slug; applyFilters(true)"
                >
                  <span>{{ cat.name }}</span>
                  <span class="text-xs opacity-60">{{ cat.products_count ?? 0 }}</span>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373] mb-2">Brand</label>
              <BaseSelect
                v-model="filters.brand"
                size="sm"
                :options="[{ label: 'All Brands', value: '' }, ...brands.map((b) => ({ label: b.name, value: b.slug }))]"
                @change="applyFilters(true)"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373]">Price Range (Rp)</label>
              <div class="mt-2 grid grid-cols-2 gap-2">
                <input
                  v-model="filters.min_price"
                  type="number"
                  min="0"
                  placeholder="Min"
                  class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] px-3 text-sm focus:border-[#2563EB] focus:outline-none"
                />
                <input
                  v-model="filters.max_price"
                  type="number"
                  min="0"
                  placeholder="Max"
                  class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] px-3 text-sm focus:border-[#2563EB] focus:outline-none"
                />
              </div>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-[#171717] cursor-pointer">
              <input
                v-model="filters.in_stock"
                type="checkbox"
                class="h-4 w-4 rounded border-[#E5E5E5] text-[#2563EB] focus:ring-[#2563EB]"
                @change="applyFilters(true)"
              />
              <span>In stock only</span>
            </label>

            <div class="flex flex-col gap-2 pt-2 border-t border-[#E5E5E5]">
              <BaseButton variant="dark" size="sm" block @click="applyFilters(true)">
                Apply Filters
              </BaseButton>
              <BaseButton variant="ghost" size="sm" block @click="clearFilters">
                Reset All
              </BaseButton>
            </div>
          </div>
        </aside>

        <!-- Product Grid -->
        <div class="lg:col-span-9">
          <ProductSkeleton v-if="loading" :count="8" />

          <EmptyState
            v-else-if="products.length === 0"
            title="No products match your filters"
            description="Try clearing your search query or adjusting the category and price range."
          >
            <template #action>
              <BaseButton variant="outline" @click="clearFilters">Clear Filters</BaseButton>
            </template>
          </EmptyState>

          <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:gap-6">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
          </div>

          <!-- Pagination -->
          <div
            v-if="meta.last_page > 1"
            class="mt-10 flex items-center justify-center gap-2"
          >
            <button
              type="button"
              :disabled="meta.current_page <= 1"
              class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E5E5] bg-white text-[#171717] disabled:opacity-40 cursor-pointer"
              @click="goToPage(meta.current_page - 1)"
            >
              <ChevronLeft class="h-4 w-4" />
            </button>
            <span class="px-3 text-sm text-[#737373]">
              Page {{ meta.current_page }} of {{ meta.last_page }}
            </span>
            <button
              type="button"
              :disabled="meta.current_page >= meta.last_page"
              class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#E5E5E5] bg-white text-[#171717] disabled:opacity-40 cursor-pointer"
              @click="goToPage(meta.current_page + 1)"
            >
              <ChevronRight class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Filter Drawer -->
    <Teleport to="body">
      <div
        v-if="mobileFilterOpen"
        class="fixed inset-0 z-50 flex justify-end bg-black/50 backdrop-blur-xs lg:hidden"
        @click.self="mobileFilterOpen = false"
      >
        <div
          data-testid="mobile-filter-drawer"
          class="flex h-full w-full max-w-xs flex-col bg-white shadow-xl"
        >
          <div class="flex items-center justify-between border-b border-[#E5E5E5] px-5 py-4">
            <h3 class="text-base font-semibold text-[#171717]">Filters</h3>
            <button
              type="button"
              class="rounded-lg p-1.5 text-[#737373] hover:bg-[#FAFAF9]"
              @click="mobileFilterOpen = false"
            >
              <X class="h-5 w-5" />
            </button>
          </div>

          <div class="flex-1 overflow-y-auto p-5 space-y-5">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373]">Search</label>
              <input
                v-model="filters.search"
                type="search"
                placeholder="Search products..."
                class="mt-2 h-11 w-full rounded-xl border border-[#E5E5E5] px-3 text-sm"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373] mb-2">Category</label>
              <BaseSelect
                v-model="filters.category"
                :options="[{ label: 'All Categories', value: '' }, ...categories.map((c) => ({ label: c.name, value: c.slug }))]"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373] mb-2">Brand</label>
              <BaseSelect
                v-model="filters.brand"
                :options="[{ label: 'All Brands', value: '' }, ...brands.map((b) => ({ label: b.name, value: b.slug }))]"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-[#737373]">Price Range (Rp)</label>
              <div class="mt-2 grid grid-cols-2 gap-2">
                <input
                  v-model="filters.min_price"
                  type="number"
                  min="0"
                  placeholder="Min"
                  class="h-11 w-full rounded-xl border border-[#E5E5E5] px-3 text-sm"
                />
                <input
                  v-model="filters.max_price"
                  type="number"
                  min="0"
                  placeholder="Max"
                  class="h-11 w-full rounded-xl border border-[#E5E5E5] px-3 text-sm"
                />
              </div>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-[#171717]">
              <input v-model="filters.in_stock" type="checkbox" class="h-4 w-4 rounded border-[#E5E5E5]" />
              <span>In stock only</span>
            </label>
          </div>

          <div class="border-t border-[#E5E5E5] p-4 grid grid-cols-2 gap-3">
            <BaseButton variant="outline" @click="clearFilters">Reset</BaseButton>
            <BaseButton variant="primary" @click="applyFilters(true)">Apply</BaseButton>
          </div>
        </div>
      </div>
    </Teleport>
  </CustomerLayout>
</template>
