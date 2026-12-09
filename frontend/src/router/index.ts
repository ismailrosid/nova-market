import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior() {
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'home', component: () => import('@/pages/customer/HomePage.vue') },
    { path: '/catalog', name: 'catalog', component: () => import('@/pages/customer/CatalogPage.vue') },
    { path: '/products/:slug', name: 'product-detail', component: () => import('@/pages/customer/ProductDetailPage.vue') },
    { path: '/cart', name: 'cart', component: () => import('@/pages/customer/CartPage.vue') },
    { path: '/checkout', name: 'checkout', component: () => import('@/pages/customer/CheckoutPage.vue') },
    { path: '/payment/:orderNumber', name: 'payment-simulation', component: () => import('@/pages/customer/PaymentSimulationPage.vue') },
    { path: '/orders/:orderNumber/confirmation', name: 'order-confirmation', component: () => import('@/pages/customer/OrderConfirmationPage.vue') },
    { path: '/login', name: 'login', component: () => import('@/pages/customer/LoginPage.vue'), meta: { guestOnly: true } },
    { path: '/register', name: 'register', component: () => import('@/pages/customer/RegisterPage.vue'), meta: { guestOnly: true } },
    { path: '/account', name: 'account', component: () => import('@/pages/customer/AccountPage.vue'), meta: { requiresAuth: true } },

    // Admin Routes
    { path: '/admin', name: 'admin-dashboard', component: () => import('@/pages/admin/AdminDashboardPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/products', name: 'admin-products', component: () => import('@/pages/admin/AdminProductsPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/categories', name: 'admin-categories', component: () => import('@/pages/admin/AdminCategoriesPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/inventory', name: 'admin-inventory', component: () => import('@/pages/admin/AdminInventoryPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/orders', name: 'admin-orders', component: () => import('@/pages/admin/AdminOrdersPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/customers', name: 'admin-customers', component: () => import('@/pages/admin/AdminCustomersPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
    { path: '/admin/storefront', name: 'admin-storefront', component: () => import('@/pages/admin/AdminStorefrontPage.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
  ],
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { path: '/' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { path: auth.isAdmin ? '/admin' : '/account' }
  }

  return true
})

export default router
