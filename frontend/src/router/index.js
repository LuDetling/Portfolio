import { useAuthStore } from '@/stores/auth'
import { createRouter, createWebHistory } from 'vue-router'
import { setSeo } from '@/utils/seo'


const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('../views/HomeView.vue'),
      meta: { seo: { path: '/' } }
    },
    {
      // slug du projet (les anciennes adresses par id restent valides et sont redirigées)
      path: '/projets/:slug',
      name: 'projet',
      component: () => import('../views/ProjectView.vue'),
    },
    {
      path: '/projets',
      name: 'projets',
      component: () => import('../views/ProjectsView.vue'),
      meta: {
        seo: {
          title: 'Projets',
          description: 'Projets de Lucas Detling, développeur fullstack Symfony, Drupal, WordPress et Vue.js : sites de collectivités, sites vitrines et applications web.',
          path: '/projets',
        }
      }
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('../views/LoginView.vue'),
      meta: { seo: { title: 'Connexion', noindex: true } }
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
        requiresAuth: true,
        seo: { title: 'Administration', noindex: true }
      }
    },
    {
      path: '/admin/projets/:projetId',
      name: 'adminProjetsUpdate',
      component: () => import('../views/admin/projets/AdminProjetsUpdateView.vue'),
      meta: {
        requiresAuth: true,
        seo: { title: 'Administration', noindex: true }
      }
    },
    {
      path: '/admin/projets/create',
      name: 'adminProjetsCreate',
      component: () => import('../views/admin/projets/AdminProjetsCreateView.vue'),
      meta: {
        requiresAuth: true,
        seo: { title: 'Administration', noindex: true }
      }
    },
    {
      // Page introuvable (Netlify renvoie aussi un vrai code 404 pour ces adresses)
      path: '/:pathMatch(.*)*',
      name: 'notFound',
      component: () => import('../views/NotFoundView.vue'),
      meta: { seo: { title: 'Page introuvable', noindex: true } }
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

// Balises SEO de la page (la page projet fixe les siennes une fois le projet chargé)
router.afterEach((to) => {
  if (to.name !== 'projet') setSeo(to.meta.seo)
})

export default router
