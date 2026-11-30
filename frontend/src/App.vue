
<script setup>
import { RouterView } from 'vue-router'
import AppHeader from './components/layout/AppHeader.vue'
import AppFooter from './components/layout/AppFooter.vue'
function skipToContent() {
  const main = document.getElementById('main-content')
  main?.focus()
  main?.scrollIntoView()
}
</script>

<template>
  <div class="app">
    <a class="skip-link"
      href="#main-content"
      @click.prevent="skipToContent">
      Przejdź do treści głównej
    </a>

    <AppHeader />

    <main id="main-content" class="app-content" tabindex="-1">
      <RouterView />
    </main>

    <AppFooter />
  </div>
</template>

<style scoped>
.app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.app-content {
  flex: 1;
}
</style>
