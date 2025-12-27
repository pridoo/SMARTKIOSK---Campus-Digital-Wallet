import { createRouter, createWebHistory } from 'vue-router'

/** * Ginamit natin ang direct import para iwas "Black Screen" 
 * Siguraduhin na ang LoginView.vue ay nasa src/views/user/
 */
import LoginView from '../views/LoginView.vue'
import AdminDashboard from '../views/admin/Dashboard.vue'
import UserDashboard from '../views/user/Dashboard.vue'
import CounterDashboard from '../views/counter/Dashboard.vue'
import CanteenDashboard from '../views/canteen/Dashboard.vue'
import HistoryView from '../views/user/History.vue'
import PayQRView from '../views/user/PayQR.vue'

const routes = [
  { 
    path: '/', 
    name: 'login', 
    component: LoginView 
  },
  { 
    path: '/admin', 
    name: 'admin', 
    component: AdminDashboard 
  },
  { 
    path: '/user', 
    name: 'user', 
    component: UserDashboard 
  },
  { 
    path: '/counter', 
    name: 'counter', 
    component: CounterDashboard 
  },
  { 
    path: '/canteen', 
    name: 'canteen', 
    component: CanteenDashboard 
  },
  { 
    path: '/history', 
    name: 'history', 
    component: HistoryView 
  },
  { 
    path: '/pay', 
    name: 'pay', 
    component: PayQRView 
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

export default router