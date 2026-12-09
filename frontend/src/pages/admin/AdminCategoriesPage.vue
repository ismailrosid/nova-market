<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import api from '@/services/api'
import type { Category } from '@/types'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const loading = ref(true)
const categories = ref<Category[]>([])
const modalOpen = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)
const deleteTarget = ref<Category | null>(null)

const form = reactive({
  name: '',
  description: '',
  image: '',
  is_active: true,
  sort_order: '0',
})

async function fetchCategories() {
  loading.value = true
  try {
    const { data } = await api.get('/admin/categories')
    categories.value = data.data
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.name = ''
  form.description = ''
  form.image = ''
  form.is_active = true
  form.sort_order = '0'
  modalOpen.value = true
}

function openEdit(cat: Category) {
  editingId.value = cat.id
  form.name = cat.name
  form.description = cat.description || ''
  form.image = cat.image || ''
  form.is_active = cat.is_active
  form.sort_order = String(cat.sort_order)
  modalOpen.value = true
}

async function saveCategory() {
  saving.value = true
  try {
    const payload = {
      name: form.name,
      description: form.description || null,
      image: form.image || null,
      is_active: form.is_active,
      sort_order: Number(form.sort_order || 0),
    }
    if (editingId.value) {
      await api.put(`/admin/categories/${editingId.value}`, payload)
      toast.success('Category updated')
    } else {
      await api.post('/admin/categories', payload)
      toast.success('Category created')
    }
    modalOpen.value = false
    await fetchCategories()
  } catch (err: any) {
    toast.error('Failed', err.response?.data?.message || 'Check fields.')
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  try {
    await api.delete(`/admin/categories/${deleteTarget.value.id}`)
    toast.success('Category deleted')
    deleteTarget.value = null
    await fetchCategories()
  } catch (err: any) {
    toast.error('Cannot delete', err.response?.data?.message || 'Category has products.')
    deleteTarget.value = null
  }
}

onMounted(fetchCategories)
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-[#171717]">Categories</h1>
          <p class="text-sm text-[#737373]">Organize storefront product taxonomy</p>
        </div>
        <BaseButton variant="primary" @click="openCreate">
          <Plus class="h-4 w-4" />
          <span>Add Category</span>
        </BaseButton>
      </div>

      <div class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white">
        <div v-if="loading" class="p-8 text-center text-sm text-[#737373]">Loading categories...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-[#E5E5E5] bg-[#FAFAF9] text-xs uppercase text-[#737373]">
              <tr>
                <th class="px-5 py-3.5 font-medium">Name</th>
                <th class="px-5 py-3.5 font-medium">Slug</th>
                <th class="px-5 py-3.5 font-medium">Products</th>
                <th class="px-5 py-3.5 font-medium">Status</th>
                <th class="px-5 py-3.5 font-medium text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E5E5]">
              <tr v-for="cat in categories" :key="cat.id">
                <td class="px-5 py-3.5 font-medium text-[#171717]">{{ cat.name }}</td>
                <td class="px-5 py-3.5 font-mono text-xs text-[#737373]">{{ cat.slug }}</td>
                <td class="px-5 py-3.5">{{ cat.products_count ?? 0 }}</td>
                <td class="px-5 py-3.5">
                  <BaseBadge :variant="cat.is_active ? 'success' : 'default'">
                    {{ cat.is_active ? 'Active' : 'Inactive' }}
                  </BaseBadge>
                </td>
                <td class="px-5 py-3.5 text-right">
                  <button
                    type="button"
                    aria-label="Edit category"
                    class="rounded-lg p-2 text-[#525252] hover:bg-[#FAFAF9] hover:text-[#2563EB] cursor-pointer"
                    @click="openEdit(cat)"
                  >
                    <Pencil class="h-4 w-4" />
                  </button>
                  <button
                    type="button"
                    aria-label="Delete category"
                    class="rounded-lg p-2 text-[#525252] hover:bg-red-50 hover:text-red-600 cursor-pointer"
                    @click="deleteTarget = cat"
                  >
                    <Trash2 class="h-4 w-4" />
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <BaseModal :open="modalOpen" :title="editingId ? 'Edit Category' : 'Create Category'" @close="modalOpen = false">
      <form class="space-y-4" @submit.prevent="saveCategory">
        <BaseInput v-model="form.name" label="Category Name" required />
        <BaseInput v-model="form.image" label="Image URL (optional)" />
        <div>
          <label class="block text-sm font-medium text-[#171717]">Description</label>
          <textarea v-model="form.description" rows="2" class="mt-1.5 w-full rounded-xl border border-[#E5E5E5] p-3 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-4 items-center">
          <BaseInput v-model="form.sort_order" label="Sort Order" type="number" />
          <label class="flex items-center gap-2 text-sm pt-5">
            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded" />
            <span>Active</span>
          </label>
        </div>
        <div class="flex justify-end gap-3 pt-3 border-t border-[#E5E5E5]">
          <BaseButton variant="outline" @click="modalOpen = false">Cancel</BaseButton>
          <BaseButton type="submit" variant="primary" :loading="saving">Save Category</BaseButton>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="Boolean(deleteTarget)" title="Confirm Delete" @close="deleteTarget = null">
      <p class="text-sm text-[#525252]">Delete category <span class="font-semibold">{{ deleteTarget?.name }}</span>?</p>
      <div class="mt-6 flex justify-end gap-3">
        <BaseButton variant="outline" @click="deleteTarget = null">Cancel</BaseButton>
        <BaseButton variant="danger" @click="confirmDelete">Delete</BaseButton>
      </div>
    </BaseModal>
  </AdminLayout>
</template>
