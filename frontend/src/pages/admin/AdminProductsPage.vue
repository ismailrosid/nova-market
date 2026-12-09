<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import {
  Plus,
  Search,
  Pencil,
  Trash2,
  ImagePlus,
  Star,
  ChevronLeft,
  ChevronRight,
  X,
  Link as LinkIcon,
  RefreshCw,
} from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import SortableHeader from '@/components/ui/SortableHeader.vue'
import api from '@/services/api'
import type { Brand, Category, PaginationMeta, Product } from '@/types'
import { formatCurrency } from '@/utils/format'
import { useToastStore } from '@/stores/toast'

interface VariantDraft {
  name: string
  value: string
  sku: string
  price_adjustment: number
  stock: number
}

const MAX_IMAGES = 8
const toast = useToastStore()

const loading = ref(true)
const products = ref<Product[]>([])
const categories = ref<Category[]>([])
const brands = ref<Brand[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })

const search = ref('')
const statusFilter = ref('')
const sortBy = ref('')
const sortDir = ref<'asc' | 'desc'>('asc')

function toggleSort(field: string) {
  if (sortBy.value === field) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = field
    sortDir.value = 'asc'
  }
  fetchProducts(1)
}

const modalOpen = ref(false)
const deleteTarget = ref<Product | null>(null)
const editingId = ref<number | null>(null)
const saving = ref(false)
const uploading = ref(false)
const dragging = ref(false)
const showUrlInput = ref(false)
const urlDraft = ref('')

const form = reactive({
  name: '',
  sku: '',
  category_id: 0,
  brand_id: '' as number | '',
  short_description: '',
  description: '',
  price: '',
  compare_at_price: '',
  stock: '10',
  low_stock_threshold: '5',
  status: 'active',
  is_featured: false,
  is_trending: false,
  image_urls: [] as string[],
  variants: [] as VariantDraft[],
})

async function fetchProducts(page = 1) {
  loading.value = true
  try {
    const params: Record<string, any> = { page }
    if (search.value) params.search = search.value
    if (statusFilter.value) params.status = statusFilter.value
    if (sortBy.value) {
      params.sort_by = sortBy.value
      params.sort_dir = sortDir.value
    }
    const { data } = await api.get('/admin/products', { params })
    products.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.name = ''
  form.sku = `NM-${Math.floor(1000 + Math.random() * 9000)}`
  form.category_id = categories.value[0]?.id || 0
  form.brand_id = brands.value[0]?.id || ''
  form.short_description = ''
  form.description = ''
  form.price = ''
  form.compare_at_price = ''
  form.stock = '15'
  form.low_stock_threshold = '5'
  form.status = 'active'
  form.is_featured = false
  form.is_trending = false
  form.image_urls = []
  form.variants = []
  showUrlInput.value = false
  urlDraft.value = ''
  modalOpen.value = true
}

function openEdit(product: Product) {
  editingId.value = product.id
  form.name = product.name
  form.sku = product.sku
  form.category_id = product.category?.id || categories.value[0]?.id || 0
  form.brand_id = product.brand?.id || ''
  form.short_description = product.short_description || ''
  form.description = product.description
  form.price = String(product.price)
  form.compare_at_price = product.compare_at_price ? String(product.compare_at_price) : ''
  form.stock = String(product.stock)
  form.low_stock_threshold = String(product.low_stock_threshold)
  form.status = product.status
  form.is_featured = product.is_featured
  form.is_trending = product.is_trending
  const imgs = product.images?.length
    ? product.images.map((img) => img.url)
    : product.primary_image
      ? [product.primary_image]
      : []
  form.image_urls = [...imgs]
  form.variants = (product.variants || []).map((v) => ({
    name: v.name,
    value: v.value,
    sku: v.sku || '',
    price_adjustment: Number(v.price_adjustment || 0),
    stock: Number(v.stock || 0),
  }))
  showUrlInput.value = false
  urlDraft.value = ''
  modalOpen.value = true
}

async function uploadFiles(files: FileList | File[], replaceIndex?: number) {
  const fileArray = Array.from(files)
  if (fileArray.length === 0) return

  const availableSlots = replaceIndex !== undefined ? 1 : MAX_IMAGES - form.image_urls.length
  if (availableSlots <= 0) {
    toast.error('Maximum reached', `You can upload up to ${MAX_IMAGES} product images.`)
    return
  }

  uploading.value = true
  try {
    for (const file of fileArray.slice(0, availableSlots)) {
      const fd = new FormData()
      fd.append('image', file)
      const { data } = await api.post('/admin/products/upload-image', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      if (replaceIndex !== undefined) {
        form.image_urls.splice(replaceIndex, 1, data.url)
      } else {
        form.image_urls.push(data.url)
      }
    }
    toast.success('Image uploaded')
  } catch (err: any) {
    toast.error('Upload failed', err.response?.data?.message || 'Invalid image file (max 4MB).')
  } finally {
    uploading.value = false
  }
}

function handleFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files) {
    uploadFiles(input.files)
    input.value = ''
  }
}

function handleReplaceFile(index: number, e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files[0]) {
    uploadFiles([input.files[0]], index)
    input.value = ''
  }
}

function handleDrop(e: DragEvent) {
  dragging.value = false
  if (e.dataTransfer?.files) {
    uploadFiles(e.dataTransfer.files)
  }
}

function addImageFromUrl() {
  const trimmed = urlDraft.value.trim()
  if (!trimmed) return
  if (form.image_urls.length >= MAX_IMAGES) {
    toast.error('Maximum reached', `Up to ${MAX_IMAGES} images allowed.`)
    return
  }
  form.image_urls.push(trimmed)
  urlDraft.value = ''
  showUrlInput.value = false
}

function setAsCover(index: number) {
  if (index === 0) return
  const [selected] = form.image_urls.splice(index, 1)
  form.image_urls.unshift(selected)
}

function moveImage(index: number, direction: -1 | 1) {
  const target = index + direction
  if (target < 0 || target >= form.image_urls.length) return
  const copy = [...form.image_urls]
  ;[copy[index], copy[target]] = [copy[target], copy[index]]
  form.image_urls = copy
}

function removeImage(index: number) {
  form.image_urls.splice(index, 1)
}

function addVariant() {
  form.variants.push({
    name: 'Color',
    value: '',
    sku: '',
    price_adjustment: 0,
    stock: 10,
  })
}

function removeVariant(index: number) {
  form.variants.splice(index, 1)
}

async function saveProduct() {
  saving.value = true
  try {
    const resolvedCategoryId = Number(form.category_id) || categories.value[0]?.id || 0
    const cleanVariants = form.variants
      .filter((v) => v.name.trim() && v.value.trim())
      .map((v) => ({
        name: v.name.trim(),
        value: v.value.trim(),
        sku: v.sku.trim() || null,
        price_adjustment: Number(v.price_adjustment || 0),
        stock: Number(v.stock || 0),
      }))

    const payload = {
      name: form.name,
      sku: form.sku,
      category_id: resolvedCategoryId,
      brand_id: form.brand_id ? Number(form.brand_id) : null,
      short_description: form.short_description || null,
      description: form.description,
      price: Number(form.price),
      compare_at_price: form.compare_at_price ? Number(form.compare_at_price) : null,
      stock: Number(form.stock),
      low_stock_threshold: Number(form.low_stock_threshold || 5),
      status: form.status,
      is_featured: form.is_featured,
      is_trending: form.is_trending,
      image_urls: form.image_urls,
      variants: cleanVariants,
    }

    if (editingId.value) {
      await api.put(`/admin/products/${editingId.value}`, payload)
      toast.success('Product updated')
    } else {
      await api.post('/admin/products', payload)
      toast.success('Product created')
    }
    modalOpen.value = false
    await fetchProducts(meta.value.current_page)
  } catch (err: any) {
    toast.error('Save failed', err.response?.data?.message || 'Please verify all required fields.')
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  await api.delete(`/admin/products/${deleteTarget.value.id}`)
  toast.success('Product deleted')
  deleteTarget.value = null
  await fetchProducts(meta.value.current_page)
}

onMounted(async () => {
  const [catRes, brandRes] = await Promise.all([api.get('/admin/categories'), api.get('/brands')])
  categories.value = catRes.data.data
  brands.value = brandRes.data.data
  await fetchProducts()
})

watch(categories, (list) => {
  if (!form.category_id && list.length > 0) {
    form.category_id = list[0].id
  }
})
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-[#171717]">Products</h1>
          <p class="text-sm text-[#737373]">Create, edit, and manage catalog products</p>
        </div>
        <BaseButton variant="primary" data-testid="admin-add-product-btn" @click="openCreate">
          <Plus class="h-4 w-4" />
          <span>Add Product</span>
        </BaseButton>
      </div>

      <!-- Search & Filter -->
      <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#E5E5E5] bg-white p-4">
        <form class="relative flex-1 min-w-[200px]" @submit.prevent="fetchProducts(1)">
          <Search class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-[#737373]" />
          <input
            v-model="search"
            type="search"
            placeholder="Search by name or SKU..."
            class="h-10 w-full rounded-xl border border-[#E5E5E5] bg-[#FAFAF9] pl-9 pr-3 text-sm focus:border-[#2563EB] focus:bg-white focus:outline-none"
          />
        </form>
        <div class="w-40">
          <BaseSelect
            v-model="statusFilter"
            size="sm"
            :options="[
              { label: 'All Statuses', value: '' },
              { label: 'Active', value: 'active' },
              { label: 'Draft', value: 'draft' },
              { label: 'Archived', value: 'archived' },
            ]"
            @change="fetchProducts(1)"
          />
        </div>
        <BaseButton variant="dark" size="sm" @click="fetchProducts(1)">Search</BaseButton>
      </div>

      <!-- Table -->
      <div class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white">
        <div v-if="loading" class="p-8 text-center text-sm text-[#737373]">Loading products...</div>
        <div v-else-if="products.length === 0" class="p-10 text-center text-sm text-[#737373]">
          No products found.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-[#E5E5E5] bg-[#FAFAF9] text-xs uppercase text-[#737373]">
              <tr>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Product" field="name" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">SKU</th>
                <th class="px-5 py-3.5 font-medium">Category</th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Price" field="price" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">
                  <SortableHeader label="Stock" field="stock" :sort-by="sortBy" :sort-dir="sortDir" @sort="toggleSort" />
                </th>
                <th class="px-5 py-3.5 font-medium">Status</th>
                <th class="px-5 py-3.5 font-medium text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E5E5]">
              <tr v-for="product in products" :key="product.id" data-testid="admin-product-row">
                <td class="px-5 py-3.5">
                  <div class="flex items-center gap-3">
                    <img
                      :src="product.primary_image || 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=100&q=80'"
                      :alt="product.name"
                      class="h-10 w-10 rounded-lg object-cover bg-[#F5F5F4]"
                    />
                    <span class="font-medium text-[#171717]">{{ product.name }}</span>
                  </div>
                </td>
                <td class="px-5 py-3.5 font-mono text-xs text-[#737373]">{{ product.sku }}</td>
                <td class="px-5 py-3.5 text-[#525252]">{{ product.category?.name }}</td>
                <td class="px-5 py-3.5 font-medium text-[#171717] whitespace-nowrap">{{ formatCurrency(product.price) }}</td>
                <td class="px-5 py-3.5">{{ product.stock }}</td>
                <td class="px-5 py-3.5">
                  <BaseBadge :variant="product.status === 'active' ? 'success' : 'default'">
                    {{ product.status }}
                  </BaseBadge>
                </td>
                <td class="px-5 py-3.5 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      aria-label="Edit product"
                      data-testid="edit-product-btn"
                      class="rounded-lg p-2 text-[#525252] hover:bg-[#FAFAF9] hover:text-[#2563EB] cursor-pointer"
                      @click="openEdit(product)"
                    >
                      <Pencil class="h-4 w-4" />
                    </button>
                    <button
                      type="button"
                      aria-label="Delete product"
                      data-testid="delete-product-btn"
                      class="rounded-lg p-2 text-[#525252] hover:bg-red-50 hover:text-red-600 cursor-pointer"
                      @click="deleteTarget = product"
                    >
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal (Shopee-style Media & Variant Editor) -->
    <BaseModal
      :open="modalOpen"
      :title="editingId ? 'Edit Product' : 'Create Product'"
      max-width="max-w-3xl"
      @close="modalOpen = false"
    >
      <form class="space-y-6" @submit.prevent="saveProduct">
        <!-- Shopee-style Multi-Image Gallery -->
        <div
          class="space-y-3 rounded-2xl border border-[#E5E5E5] bg-[#FAFAF9] p-4"
          @dragover.prevent="dragging = true"
          @dragleave.prevent="dragging = false"
          @drop.prevent="handleDrop"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <label class="block text-sm font-semibold text-[#171717]">
                Product Images ({{ form.image_urls.length }}/{{ MAX_IMAGES }})
              </label>
              <p class="text-xs text-[#737373]">
                First image is the cover photo. Drag &amp; drop, reorder, replace, or set cover.
              </p>
            </div>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 text-xs font-medium text-[#2563EB] hover:underline cursor-pointer"
              @click="showUrlInput = !showUrlInput"
            >
              <LinkIcon class="h-3.5 w-3.5" />
              <span>{{ showUrlInput ? 'Hide URL input' : 'Add via URL' }}</span>
            </button>
          </div>

          <!-- Optional Add via URL bar -->
          <div v-if="showUrlInput" class="flex gap-2">
            <input
              v-model="urlDraft"
              type="url"
              placeholder="https://images.unsplash.com/..."
              class="h-10 flex-1 rounded-xl border border-[#E5E5E5] bg-white px-3 text-sm focus:border-[#2563EB] focus:outline-none"
              @keydown.enter.prevent="addImageFromUrl"
            />
            <BaseButton type="button" variant="dark" size="sm" @click="addImageFromUrl">Add</BaseButton>
          </div>

          <!-- Thumbnail Grid -->
          <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
            <div
              v-for="(url, index) in form.image_urls"
              :key="`${url}-${index}`"
              class="group relative aspect-square overflow-hidden rounded-xl border border-[#E5E5E5] bg-white"
            >
              <img :src="url" :alt="`Product image ${index + 1}`" class="h-full w-full object-cover" />

              <!-- Cover Badge -->
              <span
                v-if="index === 0"
                class="absolute left-1.5 top-1.5 rounded-md bg-[#2563EB] px-1.5 py-0.5 text-[10px] font-semibold text-white shadow-xs"
              >
                Cover
              </span>

              <!-- Remove Button -->
              <button
                type="button"
                aria-label="Remove image"
                class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-black/65 text-white opacity-90 hover:bg-red-600 cursor-pointer"
                @click="removeImage(index)"
              >
                <X class="h-3.5 w-3.5" />
              </button>

              <!-- Bottom Edit Controls (Set Cover, Move, Replace) -->
              <div class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-1 bg-black/70 px-1.5 py-1 text-white opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                <div class="flex items-center gap-0.5">
                  <button
                    type="button"
                    title="Move left"
                    :disabled="index === 0"
                    class="rounded p-0.5 hover:bg-white/20 disabled:opacity-30 cursor-pointer"
                    @click="moveImage(index, -1)"
                  >
                    <ChevronLeft class="h-3.5 w-3.5" />
                  </button>
                  <button
                    type="button"
                    title="Move right"
                    :disabled="index === form.image_urls.length - 1"
                    class="rounded p-0.5 hover:bg-white/20 disabled:opacity-30 cursor-pointer"
                    @click="moveImage(index, 1)"
                  >
                    <ChevronRight class="h-3.5 w-3.5" />
                  </button>
                </div>

                <div class="flex items-center gap-1">
                  <button
                    v-if="index !== 0"
                    type="button"
                    title="Set as Cover"
                    class="rounded p-0.5 hover:bg-white/20 text-[#F59E0B] cursor-pointer"
                    @click="setAsCover(index)"
                  >
                    <Star class="h-3.5 w-3.5" />
                  </button>
                  <label title="Replace image" class="rounded p-0.5 hover:bg-white/20 cursor-pointer">
                    <RefreshCw class="h-3.5 w-3.5" />
                    <input
                      type="file"
                      accept="image/*"
                      class="hidden"
                      @change="(e) => handleReplaceFile(index, e)"
                    />
                  </label>
                </div>
              </div>
            </div>

            <!-- Add Photo Tile -->
            <label
              v-if="form.image_urls.length < MAX_IMAGES"
              :class="[
                'flex aspect-square flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed bg-white text-center transition-colors cursor-pointer',
                dragging
                  ? 'border-[#2563EB] bg-[#2563EB]/5 text-[#2563EB]'
                  : 'border-[#D4D4D4] text-[#737373] hover:border-[#2563EB] hover:text-[#2563EB]',
              ]"
            >
              <ImagePlus class="h-6 w-6" />
              <span class="px-2 text-[11px] font-medium leading-tight">
                {{ uploading ? 'Uploading...' : `Add Photo (${form.image_urls.length}/${MAX_IMAGES})` }}
              </span>
              <input
                type="file"
                accept="image/*"
                multiple
                class="hidden"
                :disabled="uploading"
                @change="handleFileSelect"
              />
            </label>
          </div>
        </div>

        <!-- Basic Info -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <BaseInput v-model="form.name" label="Product Name" required />
          <BaseInput v-model="form.sku" label="SKU" required />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <BaseSelect
            v-model="form.category_id"
            label="Category"
            :options="categories.map((cat) => ({ label: cat.name, value: cat.id }))"
          />
          <BaseSelect
            v-model="form.brand_id"
            label="Brand"
            :options="[{ label: 'None', value: '' }, ...brands.map((b) => ({ label: b.name, value: b.id }))]"
          />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <BaseInput v-model="form.price" label="Price (Rp)" type="number" required />
          <BaseInput v-model="form.compare_at_price" label="Compare At (Rp)" type="number" />
          <BaseInput v-model="form.stock" label="Stock" type="number" required />
        </div>

        <BaseInput v-model="form.short_description" label="Short Description" />

        <div>
          <label class="block text-sm font-medium text-[#171717]">Description <span class="text-red-500">*</span></label>
          <textarea
            v-model="form.description"
            rows="3"
            required
            class="mt-1.5 w-full rounded-xl border border-[#E5E5E5] p-3 text-sm focus:border-[#2563EB] focus:outline-none"
          />
        </div>

        <!-- Variants Editor -->
        <div class="space-y-3 rounded-2xl border border-[#E5E5E5] bg-[#FAFAF9] p-4">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-semibold text-[#171717]">Product Variants (Optional)</p>
              <p class="text-xs text-[#737373]">Add options like Color, Size, or Switch with custom stock</p>
            </div>
            <BaseButton type="button" variant="outline" size="sm" @click="addVariant">
              <Plus class="h-3.5 w-3.5" />
              <span>Add Variant</span>
            </BaseButton>
          </div>

          <div v-if="form.variants.length > 0" class="space-y-2">
            <div
              v-for="(v, idx) in form.variants"
              :key="idx"
              class="grid grid-cols-2 gap-2 rounded-xl border border-[#E5E5E5] bg-white p-3 sm:grid-cols-12 items-end"
            >
              <div class="sm:col-span-3">
                <label class="block text-[11px] font-medium text-[#737373]">Option</label>
                <input
                  v-model="v.name"
                  type="text"
                  placeholder="Color"
                  class="mt-1 h-9 w-full rounded-lg border border-[#E5E5E5] px-2.5 text-xs"
                />
              </div>
              <div class="sm:col-span-3">
                <label class="block text-[11px] font-medium text-[#737373]">Value</label>
                <input
                  v-model="v.value"
                  type="text"
                  placeholder="Obsidian Black"
                  class="mt-1 h-9 w-full rounded-lg border border-[#E5E5E5] px-2.5 text-xs"
                />
              </div>
              <div class="sm:col-span-3">
                <label class="block text-[11px] font-medium text-[#737373]">Price +/- (Rp)</label>
                <input
                  v-model.number="v.price_adjustment"
                  type="number"
                  class="mt-1 h-9 w-full rounded-lg border border-[#E5E5E5] px-2.5 text-xs"
                />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-medium text-[#737373]">Stock</label>
                <input
                  v-model.number="v.stock"
                  type="number"
                  min="0"
                  class="mt-1 h-9 w-full rounded-lg border border-[#E5E5E5] px-2.5 text-xs"
                />
              </div>
              <div class="col-span-2 sm:col-span-1 flex justify-end">
                <button
                  type="button"
                  aria-label="Remove variant"
                  class="rounded-lg p-2 text-[#737373] hover:bg-red-50 hover:text-red-600 cursor-pointer"
                  @click="removeVariant(idx)"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 items-center">
          <BaseSelect
            v-model="form.status"
            label="Status"
            :options="[
              { label: 'Active', value: 'active' },
              { label: 'Draft', value: 'draft' },
              { label: 'Archived', value: 'archived' },
            ]"
          />
          <label class="flex items-center gap-2 text-sm pt-5">
            <input v-model="form.is_featured" type="checkbox" class="h-4 w-4 rounded" />
            <span>Featured</span>
          </label>
          <label class="flex items-center gap-2 text-sm pt-5">
            <input v-model="form.is_trending" type="checkbox" class="h-4 w-4 rounded" />
            <span>Trending</span>
          </label>
        </div>

        <div class="flex justify-end gap-3 pt-3 border-t border-[#E5E5E5]">
          <BaseButton variant="outline" @click="modalOpen = false">Cancel</BaseButton>
          <BaseButton
            type="submit"
            variant="primary"
            :loading="saving"
            :disabled="categories.length === 0 || uploading"
            data-testid="save-product-btn"
          >
            {{ editingId ? 'Update Product' : 'Create Product' }}
          </BaseButton>
        </div>
      </form>
    </BaseModal>

    <!-- Delete Confirmation Modal -->
    <BaseModal :open="Boolean(deleteTarget)" title="Confirm Delete" @close="deleteTarget = null">
      <p class="text-sm text-[#525252]">
        Are you sure you want to delete <span class="font-semibold text-[#171717]">{{ deleteTarget?.name }}</span>?
      </p>
      <div class="mt-6 flex justify-end gap-3">
        <BaseButton variant="outline" @click="deleteTarget = null">Cancel</BaseButton>
        <BaseButton variant="danger" data-testid="confirm-delete-product-btn" @click="confirmDelete">
          Delete Product
        </BaseButton>
      </div>
    </BaseModal>
  </AdminLayout>
</template>
