<script setup lang="ts">
import StoreHeader from '@/components/layout/StoreHeader.vue'
import StoreFooter from '@/components/layout/StoreFooter.vue'
import MobileBottomNav from '@/components/layout/MobileBottomNav.vue'
import ToastContainer from '@/components/common/ToastContainer.vue'
</script>

<template>
  <div class="flex min-h-screen flex-col bg-[#FAFAF9]">
    <StoreHeader />
    <main class="flex-1">
      <slot />
    </main>
    <StoreFooter />
    <MobileBottomNav />
    <ToastContainer />
  </div>
</template>
