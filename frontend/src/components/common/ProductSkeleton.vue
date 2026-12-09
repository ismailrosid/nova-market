<script setup lang="ts">
interface Props {
  count?: number
}

withDefaults(defineProps<Props>(), {
  count: 4,
})
</script>

<template>
  <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
    <div
      v-for="n in count"
      :key="n"
      class="overflow-hidden rounded-2xl border border-[#E5E5E5] bg-white p-3 animate-pulse"
    >
      <div class="aspect-square w-full rounded-xl bg-[#F5F5F4]" />
      <div class="mt-3 space-y-2">
        <div class="h-3 w-1/3 rounded bg-[#F5F5F4]" />
        <div class="h-4 w-4/5 rounded bg-[#F5F5F4]" />
        <div class="h-4 w-1/2 rounded bg-[#F5F5F4]" />
      </div>
    </div>
  </div>
</template>
