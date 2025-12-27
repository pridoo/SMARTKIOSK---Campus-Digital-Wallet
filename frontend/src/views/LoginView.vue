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

// 1. ADMIN LOGIN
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
    // Kinonfigure natin ang scanner pero ang mirror ay nasa CSS sa baba
    scannerInstance.value = new Html5QrcodeScanner("login-scanner", { 
      fps: 15, 
      qrbox: { width: 250, height: 250 },
      // Sinisigurado natin na hindi ito mag-f-flip pabalik sa code level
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
  { name: 'Canteen', slug: 'canteen', icon: '🍱' },
  { name: 'Counter', slug: 'counter', icon: '🏦' }
]
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] flex items-center justify-center p-6 text-white relative font-sans overflow-hidden">
    
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-emerald-500/10 rounded-full blur-[120px]"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-blue-500/10 rounded-full blur-[120px]"></div>

    <div class="glass-card w-full max-w-md rounded-[3rem] p-10 shadow-2xl relative z-10 border border-white/5 bg-white/[0.02] backdrop-blur-xl text-center">
      <div class="mb-12">
        <h1 class="text-5xl font-black tracking-tighter mb-3 italic uppercase">SMART<span class="text-emerald-500">KIOSK</span></h1>
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.4em]">Campus Digital Wallet</p>
      </div>

      <div class="space-y-4">
        <button @click="startScanner('student')" class="w-full h-20 bg-emerald-500 text-slate-900 font-black rounded-3xl shadow-xl uppercase tracking-widest active:scale-95 transition-all">
          STUDENT LOGIN (SCAN)
        </button>
        
        <div class="grid grid-cols-2 gap-3">
          <button @click="showTerminalSelector = true" class="h-16 bg-white/5 text-white font-black rounded-3xl border border-white/10 uppercase text-[10px] tracking-widest hover:bg-white/10 transition-all">
            Terminals
          </button>
          <button @click="showAdminLogin = true" class="h-16 bg-white/5 text-white font-black rounded-3xl border border-white/10 uppercase text-[10px] tracking-widest hover:bg-white/10 transition-all">
            Admin HQ
          </button>
        </div>
      </div>
    </div>

    <Transition name="fade">
      <div v-if="showTerminalSelector" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showTerminalSelector = false"></div>
        <div class="relative w-full max-w-md animate-in zoom-in duration-300">
          <div class="grid grid-cols-2 gap-4 mb-6">
            <button v-for="role in roles" :key="role.slug" @click="startScanner(role.slug)" class="bg-white/5 border border-white/10 p-8 rounded-[2.5rem] hover:border-emerald-500 transition-all text-left group">
              <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">{{ role.icon }}</div>
              <h3 class="font-black uppercase text-sm italic">{{ role.name }}</h3>
              <p class="text-[9px] text-slate-500 uppercase font-black mt-1">Tap to Scan QR</p>
            </button>
          </div>
          <button @click="showTerminalSelector = false" class="w-full py-4 text-slate-500 font-black text-[10px] uppercase tracking-[0.3em] hover:text-white transition-colors flex items-center justify-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            Go Back
          </button>
        </div>
      </div>
    </Transition>

    <div v-if="isScanning" class="fixed inset-0 z-[150] bg-[#080a0f]/98 backdrop-blur-xl flex flex-col items-center justify-center p-6 text-center">
        <h2 class="text-3xl font-black italic mb-2 uppercase">{{ targetRole }} <span class="text-emerald-500">Login</span></h2>
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.3em] mb-12">Verify identity via QR</p>
        
        <div id="login-scanner" class="scanner-mirror w-full max-w-sm aspect-square rounded-[4rem] overflow-hidden border-4 border-emerald-500 shadow-2xl shadow-emerald-500/20"></div>
        
        <button @click="stopScanner" class="mt-12 text-rose-500 font-black text-xs uppercase tracking-widest hover:underline flex items-center gap-2">
          Cancel Verification
        </button>
    </div>

    <Transition name="fade">
      <div v-if="showAdminLogin" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showAdminLogin = false"></div>
        <div class="relative w-full max-w-sm bg-[#11141b] border border-white/10 p-10 rounded-[3rem] shadow-2xl animate-in zoom-in duration-300">
          <h2 class="text-2xl font-black italic uppercase mb-8 text-center">Admin <span class="text-emerald-500">Access</span></h2>
          <form @submit.prevent="handleAdminLogin" class="space-y-4">
            <input v-model="email" type="text" placeholder="Username" class="w-full h-14 bg-white/5 border border-white/10 rounded-2xl px-6 outline-none focus:border-emerald-500 transition-all font-bold">
            <input v-model="password" type="password" placeholder="Password" class="w-full h-14 bg-white/5 border border-white/10 rounded-2xl px-6 outline-none focus:border-emerald-500 transition-all font-bold">
            <button type="submit" class="w-full h-14 bg-emerald-500 text-slate-900 font-black rounded-2xl uppercase tracking-widest shadow-lg shadow-emerald-500/20 active:scale-95 transition-all">Authorize</button>
          </form>
          <button @click="showAdminLogin = false" class="w-full mt-6 py-2 text-slate-500 font-black text-[10px] uppercase tracking-[0.2em] hover:text-white transition-colors">
            Cancel & Go Back
          </button>
        </div>
      </div>
    </Transition>

    <Transition name="fade">
      <div v-if="showInvalidModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="showInvalidModal = false"></div>
        <div class="relative w-full max-w-xs bg-[#1a0b0b] border border-rose-500/30 p-8 rounded-[2.5rem] shadow-2xl text-center animate-in fade-in zoom-in duration-200">
          <div class="w-16 h-16 bg-rose-500/20 rounded-full flex items-center justify-center mx-auto mb-4 border border-rose-500/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
          </div>
          <h3 class="text-xl font-black uppercase italic text-rose-500 mb-2">Login Failed</h3>
          <p class="text-slate-400 text-xs font-medium mb-6 leading-relaxed">{{ errorMessage }}</p>
          <button @click="showInvalidModal = false" class="w-full py-4 bg-rose-500 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest active:scale-95 transition-all">Try Again</button>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.no-scrollbar::-webkit-scrollbar { display: none; }

/* ITO ANG MAGIC FIX PARA SA MIRROR CAMERA */
:deep(#login-scanner video) {
    transform: scaleX(-1);
    -webkit-transform: scaleX(-1);
    object-fit: cover !important;
}

/* Para maayos ang pagkaka-center ng video */
:deep(#login-scanner) {
    border: none !important;
}
:deep(img[alt="Camera based scan"]) {
    display: none !important;
}
</style>