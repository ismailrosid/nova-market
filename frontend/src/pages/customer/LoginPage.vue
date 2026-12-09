<script setup lang="ts">
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import CustomerLayout from '@/layouts/CustomerLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const toast = useToastStore()

const form = reactive({
  email: '',
  password: '',
})
const errorMsg = ref('')

function fillDemo(role: 'customer' | 'admin') {
  form.email = role === 'admin' ? 'admin@novamarket.test' : 'customer@novamarket.test'
  form.password = 'password'
}

async function handleSubmit() {
  errorMsg.value = ''
  try {
    const user = await auth.login(form.email, form.password)
    await cart.fetchCart()
    toast.success('Welcome back', `Signed in as ${user.name}`)

    const redirect = route.query.redirect as string
    if (redirect) {
      router.push(redirect)
    } else if (user.role === 'admin') {
      router.push('/admin')
    } else {
      router.push('/account')
    }
  } catch (err: any) {
    errorMsg.value = err.response?.data?.message || 'Invalid email or password.'
  }
}
</script>

<template>
  <CustomerLayout>
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-14 sm:px-6">
      <div class="rounded-2xl border border-[#E5E5E5] bg-white p-6 sm:p-8 shadow-xs">
        <div class="text-center">
          <h1 class="text-2xl font-semibold text-[#171717]">Sign In</h1>
          <p class="mt-1 text-sm text-[#737373]">Access your NOVA MARKET account</p>
        </div>

        <div
          v-if="errorMsg"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700"
        >
          {{ errorMsg }}
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
          <BaseInput
            v-model="form.email"
            label="Email"
            type="email"
            required
            placeholder="you@example.com"
          />
          <BaseInput
            v-model="form.password"
            label="Password"
            type="password"
            required
            placeholder="••••••••"
          />
          <BaseButton
            type="submit"
            variant="primary"
            size="lg"
            block
            :loading="auth.loading"
            data-testid="login-submit-btn"
          >
            Sign In
          </BaseButton>
        </form>

        <div class="mt-6 border-t border-[#E5E5E5] pt-5">
          <p class="text-center text-xs font-medium text-[#737373]">Quick Demo Credentials</p>
          <div class="mt-2.5 grid grid-cols-2 gap-2">
            <BaseButton variant="outline" size="sm" @click="fillDemo('customer')">
              Demo Customer
            </BaseButton>
            <BaseButton variant="outline" size="sm" @click="fillDemo('admin')">
              Demo Admin
            </BaseButton>
          </div>
        </div>

        <p class="mt-6 text-center text-sm text-[#737373]">
          New to NOVA MARKET?
          <RouterLink to="/register" class="font-medium text-[#2563EB] hover:underline">
            Create an account
          </RouterLink>
        </p>
      </div>
    </div>
  </CustomerLayout>
</template>
