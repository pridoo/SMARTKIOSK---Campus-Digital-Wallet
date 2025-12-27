<script setup>
import { ref, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { Html5QrcodeScanner } from 'html5-qrcode'
import api from '../services/api'

const router = useRouter()

// Modal States
const showAdminLogin = ref(false)
const showTerminalSelector = ref(false)
const isScanning = ref(false)
const showInvalidModal = ref(false)

const targetRole = ref('')
const errorMessage = ref('') 
const email = ref('')
const password = ref('')
const scannerInstance = ref(null)

// 1. ADMIN LOGIN (Functional)
const handleAdminLogin = async () => {
  try {
    const response = await api.post('/login', {
      username: email.value,
      password: password.value
    })
    
    if (response.data.user.role === 'admin') {
      localStorage.setItem('token', response.data.access_token)
      localStorage.setItem('user', JSON.stringify(response.data.user))
      router.push('/admin')
    } else {
      triggerError("Access Denied: Not an Admin Account")
    }
  } catch (error) {
    triggerError("Invalid username or password. Please try again.")
  }
}

// Helper para sa Error Modal
const triggerError = (msg) => {
  errorMessage.value = msg
  showInvalidModal.value = true
}

// 2. SCANNER LOGIC
const startScanner = (role) => {
  targetRole.value = role
  showTerminalSelector.value = false
  isScanning.value = true
  
  setTimeout(() => {
    scannerInstance.value = new Html5QrcodeScanner("login-scanner", { 
      fps: 15, 
      qrbox: { width: 250, height: 250 },
      disableFlip: false 
    })
    scannerInstance.value.render(onScanSuccess)
  }, 100)
}

const onScanSuccess = async (decodedText) => {
  try {
    stopScanner()
    const response = await api.get('/users')
    const user = response.data.find(u => u.qr_id === decodedText)

    if (user && user.role.toLowerCase() === targetRole.value.toLowerCase()) {
      localStorage.setItem('user', JSON.stringify(user))
      if (targetRole.value === 'student') router.push('/user/')
      else if (targetRole.value === 'canteen') router.push('/canteen')
      else if (targetRole.value === 'counter') router.push('/counter')
    } else {
      triggerError(`Verification Failed: Account is not authorized as ${targetRole.value}`)
    }
  } catch (error) {
    triggerError("Login Error: User record not found in system.")
  }
}

const stopScanner = () => {
  if (scannerInstance.value) scannerInstance.value.clear()
  isScanning.value = false
}

onUnmounted(() => stopScanner())

const roles = [
  { name: 'Canteen', slug: 'canteen', icon: '🍱', desc: 'POS Terminal' },
  { name: 'Counter', slug: 'counter', icon: '🏦', desc: 'Cashier Hub' }
]
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] flex items-center justify-center p-6 text-white relative font-sans overflow-hidden">
    
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-emerald-500/10 rounded-full blur-[120px]"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-blue-500/10 rounded-full blur-[120px]"></div>

    <div class="glass-card w-full max-w-md rounded-[3.5rem] p-10 shadow-2xl relative z-10 border border-white/5 bg-white/[0.02] backdrop-blur-xl text-center">
      
      <div class="mb-12">
        <div class="w-24 h-24 bg-gradient-to-tr from-emerald-500/20 to-teal-500/10 rounded-[2.5rem] mx-auto mb-8 flex items-center justify-center border border-emerald-500/30 shadow-2xl shadow-emerald-500/10">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01" />
          </svg>
        </div>
        
        <h1 class="text-5xl font-black tracking-tighter mb-3 italic uppercase">
          SMART<span class="text-emerald-500">KIOSK</span>
        </h1>
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.4em] leading-none">The Future of Campus Payments</p>
      </div>

      <div class="space-y-4">
        <button @click="startScanner('student')" 
                class="group w-full h-20 bg-emerald-500 hover:bg-emerald-400 text-slate-900 font-black rounded-3xl shadow-[0_20px_40px_rgba(16,185,129,0.2)] uppercase tracking-widest transition-all active:scale-95 flex items-center justify-center gap-3">
          <span class="text-xl">SCAN QR CODE</span>
        </button>
        
        <div class="relative py-6 flex items-center">
            <div class="flex-grow border-t border-white/5"></div>
            <span class="flex-shrink mx-4 text-slate-700 text-[10px] font-black uppercase tracking-widest italic">Authorized Access Only</span>
            <div class="flex-grow border-t border-white/5"></div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <button @click="showTerminalSelector = true" 
                  class="h-16 bg-white/5 hover:bg-white/10 text-white font-black rounded-3xl border border-white/10 uppercase text-[10px] tracking-widest transition-all shadow-xl">
            Terminals
          </button>
          <button @click="showAdminLogin = true" 
                  class="h-16 bg-white/5 hover:bg-white/10 text-white font-black rounded-3xl border border-white/10 uppercase text-[10px] tracking-widest transition-all shadow-xl">
            Admin HQ
          </button>
        </div>
      </div>

      <p class="mt-12 text-[9px] text-slate-600 font-bold uppercase tracking-widest leading-none">© 2025 Next-Gen Kiosk Systems</p>
    </div>

    <Transition name="fade">
      <div v-if="showTerminalSelector" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showTerminalSelector = false"></div>
        
        <div class="relative w-full max-w-lg animate-in zoom-in duration-300">
          <div class="text-center mb-10">
            <h2 class="text-3xl font-black italic tracking-tight uppercase">Select Terminal Role</h2>
            <p class="text-emerald-500 text-[10px] font-black uppercase tracking-[0.3em] mt-2">Choose your access point</p>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <button 
              v-for="role in roles" 
              :key="role.name"
              @click="startScanner(role.slug)"
              class="group bg-white/[0.03] border border-white/10 p-8 rounded-[2.5rem] hover:border-emerald-500/50 hover:bg-emerald-500/5 transition-all text-left relative overflow-hidden active:scale-95"
            >
              <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">{{ role.icon }}</div>
              <h3 class="font-black uppercase tracking-widest text-sm mb-1">{{ role.name }}</h3>
              <p class="text-[9px] text-slate-500 font-bold uppercase tracking-widest group-hover:text-emerald-500/70">{{ role.desc }}</p>
              <div class="absolute -right-4 -bottom-4 w-16 h-16 bg-white/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-colors"></div>
            </button>
          </div>

          <button @click="showTerminalSelector = false" class="mt-10 w-full py-4 text-slate-500 font-black text-[10px] uppercase tracking-[0.3em] hover:text-white transition-colors">
            Go Back
          </button>
        </div>
      </div>
    </Transition>

    <div v-if="isScanning" class="fixed inset-0 z-[150] bg-[#080a0f]/98 backdrop-blur-xl flex flex-col items-center justify-center p-6 text-center">
        <div class="mb-10">
          <h2 class="text-3xl font-black italic mb-2 uppercase tracking-tighter">
            Authenticating <span class="text-emerald-500">{{ targetRole }}</span>
          </h2>
          <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.4em]">Face your QR ID to the camera</p>
        </div>
        <div id="login-scanner" class="w-full max-w-sm aspect-square rounded-[3.5rem] overflow-hidden border-4 border-emerald-500 shadow-[0_0_50px_rgba(16,185,129,0.2)]"></div>
        <button @click="stopScanner" class="mt-12 text-rose-500 font-black text-[10px] uppercase tracking-widest hover:bg-rose-500/10 px-8 py-4 rounded-full border border-rose-500/20 transition-all">
          Cancel Operation
        </button>
    </div>

    <Transition name="fade">
      <div v-if="showAdminLogin" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showAdminLogin = false"></div>
        <div class="relative w-full max-w-sm bg-[#11141b] border border-white/10 p-10 rounded-[3rem] shadow-2xl animate-in zoom-in duration-300">
          <h2 class="text-2xl font-black italic uppercase mb-8 text-center leading-none">Admin <span class="text-emerald-500">Gateway</span></h2>
          <form @submit.prevent="handleAdminLogin" class="space-y-4">
            <input v-model="email" type="text" placeholder="Access Username" class="w-full h-16 bg-white/5 border border-white/10 rounded-2xl px-6 outline-none focus:border-emerald-500 transition-all font-bold text-sm">
            <input v-model="password" type="password" placeholder="Key Password" class="w-full h-16 bg-white/5 border border-white/10 rounded-2xl px-6 outline-none focus:border-emerald-500 transition-all font-bold text-sm">
            <button type="submit" class="w-full h-16 bg-emerald-500 text-slate-950 font-black rounded-2xl uppercase tracking-widest active:scale-95 shadow-lg shadow-emerald-500/20 transition-all">Authorize Access</button>
          </form>
          <button @click="showAdminLogin = false" class="w-full mt-6 py-2 text-slate-600 font-black text-[10px] uppercase tracking-widest hover:text-white transition-colors">
            Exit Admin Hub
          </button>
        </div>
      </div>
    </Transition>

    <Transition name="fade">
      <div v-if="showInvalidModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-black/90 backdrop-blur-sm" @click="showInvalidModal = false"></div>
        <div class="relative w-full max-w-xs bg-[#1a0b0b] border border-rose-500/30 p-10 rounded-[2.5rem] shadow-2xl text-center animate-in zoom-in duration-200">
          <div class="w-20 h-20 bg-rose-500/20 rounded-full flex items-center justify-center mx-auto mb-6 border border-rose-500/30 text-rose-500 font-bold">!</div>
          <h3 class="text-xl font-black uppercase italic text-rose-500 mb-2 leading-none">Access Denied</h3>
          <p class="text-slate-400 text-[11px] font-bold mb-8 leading-relaxed">{{ errorMessage }}</p>
          <button @click="showInvalidModal = false" class="w-full py-4 bg-rose-500 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest active:scale-95 transition-all">Retry Authentication</button>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

:deep(#login-scanner video) {
    transform: scaleX(-1);
    -webkit-transform: scaleX(-1);
    object-fit: cover !important;
}

:deep(#login-scanner) {
    border: none !important;
    background: #000;
}

:deep(img[alt="Camera based scan"]) {
    display: none !important;
}

.no-scrollbar::-webkit-scrollbar { display: none; }
</style>