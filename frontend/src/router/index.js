import {
  createRouter,
  createWebHistory
} from 'vue-router'

import { useAuthStore } from '../stores/authStore'

const HomeView = () => import('../views/HomeView.vue')
const GamesView = () => import('../views/GamesView.vue')
const GameDetailsView = () => import('../views/GameDetailsView.vue')
const LibraryView = () => import('../views/LibraryView.vue')
const LoginView = () => import('../views/LoginView.vue')
const RegisterView = () => import('../views/RegisterView.vue')
const ProfileView = () => import('../views/ProfileView.vue')
const AdminCommentsView = () => import('../views/admin/AdminCommentsView.vue')
const AdminDashboardView = () => import('../views/admin/AdminDashboardView.vue')
const AdminGamesView = () => import('../views/admin/AdminGamesView.vue')
const AdminReviewsView = () => import('../views/admin/AdminReviewsView.vue')
const AdminCategoriesView = () => import('../views/admin/AdminCategoriesView.vue')
const AdminUsersView = () => import('../views/admin/AdminUsersView.vue')
const AdminAnalyticsView = () => import('../views/admin/AdminAnalyticsView.vue')
const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView,
    meta: {
      title: 'Strona główna'
    }
  },
  {
    path: '/games',
    name: 'games',
    component: GamesView,
    meta: {
      title: 'Katalog gier'
    }
  },
  {
    path: '/games/:slug',
    name: 'game-details',
    component: GameDetailsView,
    props: true,
    meta: {
      title: 'Szczegóły gry'
    }
  },
  {
    path: '/library',
    name: 'library',
    component: LibraryView,
    meta: {
      title: 'Moja biblioteka',
      requiresAuth: true
    }
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: {
      title: 'Logowanie',
      guestOnly: true
    }
  },
  {
    path: '/register',
    name: 'register',
    component: RegisterView,
    meta: {
      title: 'Rejestracja',
      guestOnly: true
    }
  },
  {
    path: '/profile',
    name: 'profile',
    component: ProfileView,
    meta: {
      title: 'Mój profil',
      requiresAuth: true
    }
  },
  {
    path: '/admin',
    name: 'admin-dashboard',
    component: AdminDashboardView,
    meta: {
      title: 'Panel administratora',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/admin/games',
    name: 'admin-games',
    component: AdminGamesView,
    meta: {
      title: 'Zarządzanie grami',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/admin/comments',
    name: 'admin-comments',
    component: AdminCommentsView,
    meta: { title: 'Moderacja komentarzy', requiresAuth: true, requiresAdmin: true }
  },
  {
    path: '/admin/reviews',
    name: 'admin-reviews',
    component: AdminReviewsView,
    meta: {
      title: 'Moderowanie recenzji',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/admin/categories',
    name: 'admin-categories',
    component: AdminCategoriesView,
    meta: {
      title: 'Zarządzanie kategoriami',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/admin/users',
    name: 'admin-users',
    component: AdminUsersView,
    meta: {
      title: 'Zarządzanie użytkownikami',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/admin/analytics',
    name: 'admin-analytics',
    component: AdminAnalyticsView,
    meta: {
      title: 'Statystyki portalu',
      requiresAuth: true,
      requiresAdmin: true
    }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]

const router = createRouter({
  history: createWebHistory(
    import.meta.env.BASE_URL
  ),

  routes,

  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    }

    if (to.path === from.path) {
      return false
    }

    return {
      top: 0,
      left: 0,
      behavior: 'auto'
    }
  }
})

// ZABEZPIECZENIE TRAS

router.beforeEach((to) => {
  const authStore = useAuthStore()

  if (
    to.meta.requiresAuth &&
    !authStore.isAuthenticated
  ) {
    return {
      name: 'login',
      query: {
        redirect: to.fullPath
      }
    }
  }

  if (
    to.meta.requiresAdmin &&
    !authStore.isAdmin
  ) {
    return {
      name: 'home'
    }
  }

  if (
    to.meta.guestOnly &&
    authStore.isAuthenticated
  ) {
    return {
      name: 'profile'
    }
  }

  return true
})

// TYTUL STRONY


router.afterEach((to) => {
  const descriptions = {
    home: 'Gamevers – odkrywaj gry, recenzje i twórz własną bibliotekę.',
    games: 'Przeglądaj katalog gier według gatunku, popularności i ocen.',
    login: 'Zaloguj się do swojego konta Gamevers.',
    register: 'Utwórz konto w portalu gamingowym Gamevers.'
  }

  let title = to.meta.title || 'Portal gamingowy'
  let description = descriptions[to.name] ||
    'Gamevers – katalog gier i społeczność graczy.'

  if (to.name === 'game-details') {
    const gameTitle = String(to.params.slug)
      .split('-')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ')

    title = gameTitle + ' – informacje i recenzje'
    description = `Poznaj ${gameTitle}, sprawdź informacje, oceny i recenzje graczy.`
  }

  document.title = `${title} | Gamevers`

  function setMeta(attribute, name, content) {
    let element = document.head.querySelector(
      `meta[${attribute}="${name}"]`
    )

    if (!element) {
      element = document.createElement('meta')
      element.setAttribute(attribute, name)
      document.head.appendChild(element)
    }

    element.setAttribute('content', content)
  }

  const privatePage = to.meta.requiresAuth || to.meta.guestOnly

  setMeta('name', 'description', description)
  setMeta('name', 'robots', privatePage ? 'noindex, nofollow' : 'index, follow')
  setMeta('property', 'og:title', document.title)
  setMeta('property', 'og:description', description)
})

export default router
