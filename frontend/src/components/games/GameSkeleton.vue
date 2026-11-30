<script setup>
defineProps({ variant: { type: String, default: 'catalog' } })
</script>
<template>
  <article class="skeleton-card" :class="variant" aria-hidden="true">
    <div class="shimmer cover"></div>
    <div class="body">
      <div class="shimmer line short"></div>
      <div class="shimmer title"></div>
      <div class="shimmer line"></div>
      <div v-if="variant !== 'popular'" class="shimmer line short"></div>
      <div class="footer"><div class="shimmer line short"></div><div class="shimmer square"></div></div>
    </div>
  </article>
</template>
<style scoped>
.skeleton-card { min-width: 0; overflow: hidden; background: #151B2B; border: 1px solid #293244; border-radius: 12px; }
.shimmer { background: linear-gradient(100deg,#232c40 20%,#41405c 50%,#232c40 80%); background-size: 250% 100%; animation: shimmer 1.6s linear infinite; border-radius: 5px; }
.cover { aspect-ratio: 4 / 3; border-radius: 0; }
.popular .cover { aspect-ratio: 460 / 215; }
.body { padding: 16px; display: grid; gap: 12px; }
.line { height: 12px; width: 100%; }
.short { width: 55%; }
.title { height: 24px; width: 85%; }
.footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #293244; padding-top: 12px; }
.square { width: 32px; height: 32px; }
@keyframes shimmer { from { background-position: 150% 0; } to { background-position: -100% 0; } }
@media (max-width: 600px) { .body { padding: 12px; gap: 9px; } }
@media (prefers-reduced-motion: reduce) { .shimmer { animation: none; } }
</style>
