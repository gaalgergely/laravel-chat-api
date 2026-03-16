import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import ErrorFallback from './components/ErrorFallback.vue'
import router from './router'
import './assets/main.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.config.errorHandler = (err, _instance, info) => {
  console.error('Unhandled error:', err, info)

  // Replace the app with the error fallback
  const mountEl = document.getElementById('app')
  if (mountEl) {
    const fallback = createApp(ErrorFallback, {
      message: 'An unexpected error occurred. Please reload the page.',
    })
    mountEl.replaceChildren()
    fallback.mount(mountEl)
  }
}

app.mount('#app')
