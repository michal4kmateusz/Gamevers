import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { useAuthStore } from './stores/authStore'

import './assets/styles/main.css'
import './assets/styles/accessibility.css'

async function initializeApp() {
  const app = createApp(App)
  const pinia = createPinia()

  // Uruchomienie Pinia
  app.use(pinia)

  // Pobranie magazynu uwierzytelniania
  const authStore = useAuthStore(pinia)

  // Przywrócenie sesji użytkownika
  try {
    await authStore.fetchUser()
  } catch (error) {
    console.warn(
      'Nie udało się sprawdzić sesji użytkownika.',
      error
    )
  }

  // Uruchomienie routera po sprawdzeniu sesji
  app.use(router)

  // Oczekiwanie na gotowość routera
  await router.isReady()

  // Wyświetlenie aplikacji
  app.mount('#app')
}

initializeApp()

import './assets/accessibility.css'

import './assets/wcag22.css'

import './assets/performance.css'

import './assets/final-quality.css'

import './assets/final-performance.css'
