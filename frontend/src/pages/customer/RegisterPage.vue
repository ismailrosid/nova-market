<script setup lang="ts">
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const toast = useToastStore()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
})
const errors = ref<Record<string, string[]>>({})

async function handleSubmit() {
  errors.value = {}
  try {
    await auth.register(form)
    await cart.fetchCart()
    toast.success('Welcome to NOVA MARKET', 'Your account has been created.')
    router.push('/account')
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      errors.value = err.response.data.errors
    } else {
      toast.error('Registration failed', err.response?.data?.message || 'Please try again.')
    }
  }
}
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
      <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 sm:p-8 shadow-xs">
        <div class="text-center">
          <h1 class="text-2xl font-semibold text-[#171717]">Create Account</h1>
          <p class="mt-1 text-sm text-[#737373]">Join NOVA MARKET for faster checkout &amp; order tracking</p>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
          <BaseInput
            v-model="form.name"
            label="Full Name"
            required
            placeholder="Bima Pratama"
            :error="errors.name?.[0]"
          />
          <BaseInput
            v-model="form.email"
            label="Email"
            type="email"
            required
            placeholder="you@example.com"
            :error="errors.email?.[0]"
          />
          <BaseInput
            v-model="form.phone"
            label="Phone (optional)"
            placeholder="+62 812-3456-7890"
            :error="errors.phone?.[0]"
          />
          <BaseInput
            v-model="form.password"
            label="Password"
            type="password"
            required
            placeholder="At least 8 characters"
            :error="errors.password?.[0]"
          />
          <BaseInput
            v-model="form.password_confirmation"
            label="Confirm Password"
            type="password"
            required
            placeholder="Repeat password"
          />
          <BaseButton type="submit" variant="primary" size="lg" block :loading="auth.loading">
            Create Account
          </BaseButton>
        </form>

        <p class="mt-6 text-center text-sm text-[#737373]">
          Already have an account?
          <RouterLink to="/login" class="font-medium text-[#2563EB] hover:underline">Sign In</RouterLink>
        </p>
      </div>
    </div>
  </CustomerLayout>
</template>
