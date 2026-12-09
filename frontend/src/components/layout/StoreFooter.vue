<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <footer class="border-t border-[#E5E5E5] bg-white pb-20 md:pb-0">
    <div class="mx-auto max-w-[1280px] px-4 py-12 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
        <div class="space-y-3">
          <div class="flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#171717] text-sm font-bold text-white">
              N
            </span>
            <span class="text-base font-bold tracking-tight text-[#171717]">NOVA MARKET</span>
          </div>
          <p class="text-sm leading-relaxed text-[#737373]">
            Curated contemporary objects for workspace, sound, travel, and home living.
          </p>
        </div>

        <div>
          <h4 class="text-xs font-semibold uppercase tracking-wider text-[#171717]">Shop</h4>
          <ul class="mt-3 space-y-2 text-sm text-[#737373]">
            <li><RouterLink to="/catalog" class="hover:text-[#171717]">All Products</RouterLink></li>
            <li><RouterLink to="/catalog?featured=1" class="hover:text-[#171717]">Featured</RouterLink></li>
            <li><RouterLink to="/catalog?trending=1" class="hover:text-[#171717]">Trending</RouterLink></li>
            <li><RouterLink to="/catalog?sort=newest" class="hover:text-[#171717]">New Arrivals</RouterLink></li>
          </ul>
        </div>

        <div>
          <h4 class="text-xs font-semibold uppercase tracking-wider text-[#171717]">Customer</h4>
          <ul class="mt-3 space-y-2 text-sm text-[#737373]">
            <li><RouterLink to="/account" class="hover:text-[#171717]">My Account</RouterLink></li>
            <li><RouterLink to="/account" class="hover:text-[#171717]">Order History</RouterLink></li>
            <li><RouterLink to="/cart" class="hover:text-[#171717]">Shopping Cart</RouterLink></li>
          </ul>
        </div>

        <div>
          <h4 class="text-xs font-semibold uppercase tracking-wider text-[#171717]">Portfolio Demo</h4>
          <p class="mt-3 text-sm leading-relaxed text-[#737373]">
            Demo storefront &amp; simulated IDR payment gateway. Built with Vue 3, TypeScript, Tailwind CSS, and Laravel 12.
          </p>
        </div>
      </div>

      <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-[#E5E5E5] pt-6 text-xs text-[#737373] sm:flex-row">
        <p>&copy; {{ new Date().getFullYear() }} NOVA MARKET. All rights reserved.</p>
        <p>Crafted for modern commerce.</p>
      </div>
    </div>
  </footer>
</template>
