import { useAuthStore } from '@/stores/auth'
import { createRouter, createWebHistory } from 'vue-router'


const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('../views/HomeView.vue')
    },
    {
      path: '/projets/:projetId',
      name: 'projet',
      component: () => import('../views/ProjectView.vue'),
    },
    {
      path: '/projets',
      name: 'projets',
      component: () => import('../views/ProjectsView.vue')
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('../views/LoginView.vue')
    },
    // {
    //   path: '/contact',
    //   name: 'contact',
    //   component: () => import('../views/ContactView.vue')
    // },
    {
      path: '/admin',
      name: 'admin',
      component: () => import('../views/admin/AdminView.vue'),
      meta: {
        requiresAuth: true
      }
    },
    {
      path: '/admin/projets/:projetId',
      name: 'adminProjetsUpdate',
      component: () => import('../views/admin/projets/AdminProjetsUpdateView.vue'),
      meta: {
        requiresAuth: true
      }
    },
    {
      path: '/admin/projets/create',
      name: 'adminProjetsCreate',
      component: () => import('../views/admin/projets/AdminProjetsCreateView.vue'),
      meta: {
        requiresAuth: true
      }
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/'
    }
  ],


  scrollBehavior(to, from, savedPosition) {
    if (to.hash) {
      return {
        el: to.hash,
        behavior: 'smooth'
      }
    }
    if (savedPosition) {
      return savedPosition
    }
    // Nouvelle page : on repart du haut
    if (to.path !== from.path) {
      return { top: 0 }
    }
  },
})

// Pages d'admin : réservées à un utilisateur connecté avec le rôle ROLE_ADMIN
router.beforeEach(async (to) => {
  if (!to.meta.requiresAuth) return true

  const auth = useAuthStore()
  await auth.ready()
  if (auth.isAdmin) return true

  return { name: 'login', query: { redirect: to.fullPath } }
})

// La page projet met le nom du projet dans l'onglet : on remet le titre par défaut ailleurs
const DEFAULT_TITLE = 'Lucas Detling — Développeur Fullstack'
router.afterEach((to) => {
  if (to.name !== 'projet') {
    document.title = DEFAULT_TITLE
  }
})

export default router
