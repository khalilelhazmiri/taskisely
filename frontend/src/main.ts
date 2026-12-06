import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { configureClient } from './api/client'
import { useAuthStore } from './stores/auth'
import { useProjectsStore } from './stores/projects'
import { useToastStore } from './stores/toast'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)

const auth = useAuthStore()
configureClient({
  getToken: () => auth.token,
  onUnauthorized: () => {
    // token expired or revoked: drop the session and send the user back to the login page
    auth.logout()
    useProjectsStore().reset()
    useToastStore().info('Your session has expired, please log in again.')
    const current = router.currentRoute.value
    if (!current.meta.guest) {
      router.push({ name: 'login', query: { redirect: current.fullPath } })
    }
  },
})

app.use(router)

app.mount('#app')
