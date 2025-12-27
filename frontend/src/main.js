import { createApp } from 'vue'
import App from './App.vue'
import router from './router' // Siguraduhin na tama ang path papunta sa src/router/index.js
import './style.css' // Ang iyong aesthetic Tailwind CSS setup

const app = createApp(App)

// I-inject ang router sa Vue instance para makilala ang <router-view />
app.use(router)

// I-mount ang app pagkatapos ma-initialize ang lahat ng plugins
app.mount('#app')