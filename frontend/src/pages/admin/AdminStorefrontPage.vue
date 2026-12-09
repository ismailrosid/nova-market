<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { ArrowRight, Sparkles, Upload } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import api from '@/services/api'
import { useToastStore } from '@/stores/toast'

interface ProductOption {
  id: number
  name: string
  slug: string
  image?: string | null
}

interface CategoryOption {
  id: number
  name: string
  slug: string
}

const toast = useToastStore()
const loading = ref(true)
const saving = ref(false)
const uploadingField = ref<string | null>(null)
const activeTab = ref<'spotlight' | 'promos'>('spotlight')
const products = ref<ProductOption[]>([])
const categories = ref<CategoryOption[]>([])

const form = reactive({
  spotlight_product_id: 0,
  spotlight_label: 'Spotlight',
  spotlight_title: '',
  spotlight_image: '',

  promo1_badge: 'Workspace Architecture',
  promo1_title: 'Tactile Precision for Your Desk',
  promo1_description: 'CNC-milled mechanical keyboards, merino wool mats, and CRI 97+ studio lighting.',
  promo1_button_text: 'Explore Workspace',
  promo1_category_slug: 'ruang-kerja-tech',
  promo1_image: '',

  promo2_badge: 'Carry & Travel',
  promo2_title: 'Built for Seamless Transit',
  promo2_description: 'Weatherproof ballistic nylon packs and modular organizers for studio-to-flight commutes.',
  promo2_button_text: 'Shop Carry',
  promo2_category_slug: 'tas-perjalanan',
  promo2_image: '',
})

const selectedProduct = computed(() =>
  products.value.find((p) => p.id === Number(form.spotlight_product_id))
)

const previewTitle = computed(
  () => form.spotlight_title.trim() || selectedProduct.value?.name || 'Featured Product'
)

const previewImage = computed(
  () =>
    form.spotlight_image.trim() ||
    selectedProduct.value?.image ||
    'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1200&q=85'
)

const categoryOptions = computed(() => [
  { label: 'All Products (Catalog)', value: '' },
  ...categories.value.map((c) => ({ label: c.name, value: c.slug })),
])

async function loadSettings() {
  loading.value = true
  try {
    const { data } = await api.get('/admin/storefront-settings')
    products.value = data.products
    categories.value = data.categories || []
    Object.assign(form, data.settings)
    if (!form.spotlight_product_id && data.products[0]?.id) {
      form.spotlight_product_id = data.products[0].id
    }
  } finally {
    loading.value = false
  }
}

async function handleImageUpload(
  field: 'spotlight_image' | 'promo1_image' | 'promo2_image',
  e: Event
) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  uploadingField.value = field
  try {
    const fd = new FormData()
    fd.append('image', file)
    const { data } = await api.post('/admin/products/upload-image', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    form[field] = data.url
    toast.success('Image uploaded')
  } catch (err: any) {
    toast.error('Upload failed', err.response?.data?.message || 'Invalid image file.')
  } finally {
    uploadingField.value = null
  }
}

async function saveSettings() {
  saving.value = true
  try {
    await api.put('/admin/storefront-settings', {
      spotlight_product_id: Number(form.spotlight_product_id),
      spotlight_label: form.spotlight_label,
      spotlight_title: form.spotlight_title || null,
      spotlight_image: form.spotlight_image || null,

      promo1_badge: form.promo1_badge,
      promo1_title: form.promo1_title,
      promo1_description: form.promo1_description,
      promo1_button_text: form.promo1_button_text,
      promo1_category_slug: form.promo1_category_slug || null,
      promo1_image: form.promo1_image || null,

      promo2_badge: form.promo2_badge,
      promo2_title: form.promo2_title,
      promo2_description: form.promo2_description,
      promo2_button_text: form.promo2_button_text,
      promo2_category_slug: form.promo2_category_slug || null,
      promo2_image: form.promo2_image || null,
    })
    toast.success('Storefront updated', 'Homepage banners have been saved.')
  } catch (err: any) {
    toast.error('Save failed', err.response?.data?.message || 'Please check the fields.')
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-[#171717]">Storefront Banners</h1>
          <p class="text-sm text-[#737373]">Customize the hero spotlight card and promotional bento banners</p>
        </div>
        <BaseButton variant="primary" :loading="saving" @click="saveSettings">
          <Sparkles class="h-4 w-4" />
          <span>Save All Changes</span>
        </BaseButton>
      </div>

      <!-- Tabs -->
      <div class="flex gap-2 border-b border-[#E5E5E5] pb-px">
        <button
          type="button"
          :class="[
            'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer',
            activeTab === 'spotlight'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-[#737373] hover:text-[#171717]',
          ]"
          @click="activeTab = 'spotlight'"
        >
          Hero Spotlight
        </button>
        <button
          type="button"
          :class="[
            'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer',
            activeTab === 'promos'
              ? 'border-[#2563EB] text-[#2563EB]'
              : 'border-transparent text-[#737373] hover:text-[#171717]',
          ]"
          @click="activeTab = 'promos'"
        >
          Bento Promo Banners
        </button>
      </div>

      <div v-if="loading" class="h-72 rounded-2xl border border-[#E5E5E5] bg-white animate-pulse" />

      <!-- Hero Spotlight Tab -->
      <div v-else-if="activeTab === 'spotlight'" class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <form
          class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-5 lg:col-span-6"
          @submit.prevent="saveSettings"
        >
          <div>
            <BaseSelect
              v-model="form.spotlight_product_id"
              label="Linked Product"
              :options="products.map((p) => ({ label: p.name, value: p.id }))"
            />
            <p class="mt-1 text-xs text-[#737373]">
              Clicking "View" on the homepage will open this product's detail page.
            </p>
          </div>

          <BaseInput
            v-model="form.spotlight_label"
            label="Badge Label"
            required
            placeholder="Spotlight"
          />

          <BaseInput
            v-model="form.spotlight_title"
            label="Custom Title (optional)"
            placeholder="Leave blank to use the selected product name"
          />

          <div class="space-y-2">
            <BaseInput
              v-model="form.spotlight_image"
              label="Custom Banner Image URL (optional)"
              placeholder="Leave blank to use the product's primary image"
            />
            <label class="inline-flex items-center gap-2 text-xs font-medium text-[#2563EB] cursor-pointer">
              <Upload class="h-3.5 w-3.5" />
              <span>{{ uploadingField === 'spotlight_image' ? 'Uploading...' : 'Or upload custom image' }}</span>
              <input type="file" accept="image/*" class="hidden" @change="(e) => handleImageUpload('spotlight_image', e)" />
            </label>
          </div>
        </form>

        <!-- Live Preview -->
        <div class="lg:col-span-6 space-y-3">
          <p class="text-xs font-semibold uppercase tracking-wider text-[#737373]">Live Homepage Preview</p>
          <div class="relative overflow-hidden rounded-2xl border border-[#E5E5E5] bg-[#F5F5F4] aspect-[5/4]">
            <img :src="previewImage" :alt="previewTitle" class="h-full w-full object-cover" />
            <div class="absolute inset-x-4 bottom-4 rounded-xl bg-white/90 p-4 backdrop-blur-md border border-white/60 shadow-sm flex items-center justify-between gap-4">
              <div>
                <p class="text-xs font-medium uppercase tracking-wider text-[#737373]">
                  {{ form.spotlight_label || 'Spotlight' }}
                </p>
                <p class="text-sm font-semibold text-[#171717]">{{ previewTitle }}</p>
              </div>
              <span class="shrink-0 rounded-lg bg-[#2563EB] px-3.5 py-2 text-xs font-medium text-white">
                View
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Bento Promo Banners Tab -->
      <div v-else class="space-y-8">
        <!-- Live Preview -->
        <div class="space-y-3">
          <p class="text-xs font-semibold uppercase tracking-wider text-[#737373]">Live Bento Preview</p>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
            <div class="relative overflow-hidden rounded-2xl bg-[#171717] text-white md:col-span-7 min-h-[240px] flex flex-col justify-end p-6">
              <img
                :src="form.promo1_image || 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=1000&q=80'"
                class="absolute inset-0 h-full w-full object-cover opacity-45"
              />
              <div class="relative z-10 max-w-md space-y-2.5">
                <span class="inline-block rounded-full bg-white/15 px-3 py-1 text-xs font-medium">
                  {{ form.promo1_badge }}
                </span>
                <h3 class="text-xl font-semibold">{{ form.promo1_title }}</h3>
                <p class="text-xs text-white/80">{{ form.promo1_description }}</p>
                <span class="inline-flex h-9 items-center gap-2 rounded-xl bg-white px-4 text-xs font-semibold text-[#171717]">
                  {{ form.promo1_button_text }}
                  <ArrowRight class="h-3.5 w-3.5" />
                </span>
              </div>
            </div>

            <div class="relative overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white md:col-span-5 min-h-[240px] flex flex-col justify-end p-6">
              <img
                :src="form.promo2_image || 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'"
                class="absolute inset-0 h-full w-full object-cover opacity-20"
              />
              <div class="relative z-10 space-y-2.5">
                <span class="inline-block rounded-full bg-[#2563EB]/10 px-3 py-1 text-xs font-semibold text-[#2563EB]">
                  {{ form.promo2_badge }}
                </span>
                <h3 class="text-xl font-semibold text-[#171717]">{{ form.promo2_title }}</h3>
                <p class="text-xs text-[#737373]">{{ form.promo2_description }}</p>
                <span class="inline-flex h-9 items-center gap-2 rounded-xl bg-[#171717] px-4 text-xs font-semibold text-white">
                  {{ form.promo2_button_text }}
                  <ArrowRight class="h-3.5 w-3.5" />
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Editors -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <!-- Banner 1 -->
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#171717]">Left Banner (Dark Card)</h2>
            <BaseInput v-model="form.promo1_badge" label="Badge" required />
            <BaseInput v-model="form.promo1_title" label="Title" required />
            <div>
              <label class="block text-sm font-medium text-[#171717]">Description</label>
              <textarea
                v-model="form.promo1_description"
                rows="2"
                class="mt-1.5 w-full rounded-xl border border-[#E5E5E5] p-3 text-sm focus:border-[#2563EB] focus:outline-none"
              />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <BaseInput v-model="form.promo1_button_text" label="Button Text" required />
              <BaseSelect v-model="form.promo1_category_slug" label="Target Category" :options="categoryOptions" />
            </div>
            <div class="space-y-2">
              <BaseInput v-model="form.promo1_image" label="Background Image URL" />
              <label class="inline-flex items-center gap-2 text-xs font-medium text-[#2563EB] cursor-pointer">
                <Upload class="h-3.5 w-3.5" />
                <span>{{ uploadingField === 'promo1_image' ? 'Uploading...' : 'Or upload image' }}</span>
                <input type="file" accept="image/*" class="hidden" @change="(e) => handleImageUpload('promo1_image', e)" />
              </label>
            </div>
          </div>

          <!-- Banner 2 -->
          <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#171717]">Right Banner (Light Card)</h2>
            <BaseInput v-model="form.promo2_badge" label="Badge" required />
            <BaseInput v-model="form.promo2_title" label="Title" required />
            <div>
              <label class="block text-sm font-medium text-[#171717]">Description</label>
              <textarea
                v-model="form.promo2_description"
                rows="2"
                class="mt-1.5 w-full rounded-xl border border-[#E5E5E5] p-3 text-sm focus:border-[#2563EB] focus:outline-none"
              />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <BaseInput v-model="form.promo2_button_text" label="Button Text" required />
              <BaseSelect v-model="form.promo2_category_slug" label="Target Category" :options="categoryOptions" />
            </div>
            <div class="space-y-2">
              <BaseInput v-model="form.promo2_image" label="Background Image URL" />
              <label class="inline-flex items-center gap-2 text-xs font-medium text-[#2563EB] cursor-pointer">
                <Upload class="h-3.5 w-3.5" />
                <span>{{ uploadingField === 'promo2_image' ? 'Uploading...' : 'Or upload image' }}</span>
                <input type="file" accept="image/*" class="hidden" @change="(e) => handleImageUpload('promo2_image', e)" />
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
