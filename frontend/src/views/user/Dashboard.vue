<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'

const router = useRouter()
const user = ref({ name: 'Guest', balance: 0, initials: '??', qr_id: '' })
const recentActivity = ref([])
const isLoading = ref(true)
const isQRModalOpen = ref(false)

// 1. Load User Data mula sa LocalStorage at Refresh mula sa DB
const loadUserData = async () => {
  try {
    const savedUser = JSON.parse(localStorage.getItem('user'))
    if (!savedUser) return router.push('/')

    const response = await api.get('/users')
    const updatedUser = response.data.find(u => u.id === savedUser.id)
    
    if (updatedUser) {
      user.value = {
        ...updatedUser,
        initials: updatedUser.name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2)
      }
    }
  } catch (error) {
    console.error("Failed to load user:", error)
  }
}

// 2. Load History Logs para sa Student (Top 5 lang para sa Dashboard)
const fetchStudentLogs = async () => {
  try {
    const savedUser = JSON.parse(localStorage.getItem('user'))
    const response = await api.get('/logs')
    const filteredLogs = response.data.filter(log => log.user_id === savedUser.id)
    // Kunin ang huling 5 transactions
    recentActivity.value = filteredLogs.slice(0, 5)
  } catch (error) {
    console.error("Failed to load logs:", error)
  } finally {
    isLoading.value = false
  }
}

const goToHistory = () => {
  router.push('/history')
}

const handleLogout = () => {
  localStorage.removeItem('user')
  localStorage.removeItem('token')
  router.push('/')
}

onMounted(() => {
  loadUserData()
  fetchStudentLogs()
})
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white font-sans p-4 md:p-8 overflow-x-hidden relative">
    
    <div class="absolute -top-24 -left-24 w-80 h-80 bg-emerald-500/10 rounded-full blur-[100px]"></div>
    <div class="absolute top-1/2 -right-24 w-80 h-80 bg-blue-500/10 rounded-full blur-[100px]"></div>

    <div class="max-w-md mx-auto relative z-10">
      <div class="flex justify-between items-center mb-8">
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 p-[1px] shadow-lg shadow-emerald-500/20">
            <div class="w-full h-full rounded-[15px] bg-[#080a0f] flex items-center justify-center font-black text-sm text-emerald-400">
              {{ user.initials }}
            </div>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-black uppercase tracking-widest leading-none mb-1">Welcome back,</p>
            <h2 class="font-black tracking-tighter text-xl">{{ user.name }}</h2>
          </div>
        </div>
        <button @click="handleLogout" class="text-slate-500 hover:text-rose-400 p-2 rounded-xl bg-white/5 border border-white/5 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
        </button>
      </div>

      <div class="relative group mb-10">
        <div class="absolute -inset-1 bg-gradient-to-r from-emerald-500 to-cyan-500 rounded-[2.5rem] blur opacity-20 group-hover:opacity-40 transition duration-1000"></div>
        <div class="relative bg-[#11141b] border border-white/10 rounded-[2.5rem] p-8 shadow-2xl overflow-hidden">
          <div class="absolute top-0 right-0 p-4 opacity-10">
            <svg width="100" height="100" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
              <circle cx="50" cy="50" r="40" stroke="white" stroke-width="2" stroke-dasharray="10 10"/>
            </svg>
          </div>

          <div class="flex justify-between items-start mb-10">
            <div>
              <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.2em] mb-2">Available Balance</p>
              <div class="flex items-baseline gap-1">
                <span class="text-emerald-500 text-2xl font-light">₱</span>
                <span class="text-6xl font-black tracking-tighter">{{ Number(user.balance).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
              </div>
            </div>
          </div>
          
          <div class="grid grid-cols-2 gap-4">
            <button @click="fetchStudentLogs" class="bg-white/5 hover:bg-white/10 py-4 rounded-2xl border border-white/5 text-[10px] font-black uppercase tracking-[0.2em] transition-all">Refresh</button>
            <button @click="isQRModalOpen = true" class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 py-4 rounded-2xl font-black text-[10px] uppercase tracking-[0.2em] transition-all shadow-xl shadow-emerald-500/20">Show QR ID</button>
          </div>
        </div>
      </div>

      <div class="mt-10 px-2">
        <div class="flex justify-between items-center mb-6">
          <div>
            <h3 class="text-sm font-black uppercase tracking-widest text-white">Recent Activity</h3>
            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-1">Transaction History</p>
          </div>
          <button @click="goToHistory" class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-500 hover:text-emerald-400 transition-colors flex items-center gap-2">
            See All 
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>

        <div class="space-y-3 pb-10">
          <div v-if="isLoading" class="text-center py-10 opacity-20 italic font-black text-xs uppercase animate-pulse">Loading Logs...</div>
          <div v-if="!isLoading && recentActivity.length === 0" class="text-center py-10 opacity-20 italic font-black text-xs uppercase">No transactions yet</div>

          <div v-for="log in recentActivity" :key="log.id" class="bg-white/[0.02] border border-white/5 p-4 rounded-[2rem] flex items-center justify-between hover:bg-white/[0.05] transition-all group">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 bg-slate-800 rounded-2xl flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                {{ log.type === 'purchase' ? '🍔' : (log.type === 'cash-out' ? '💸' : '🏦') }}
              </div>
              <div>
                <p class="font-black text-sm tracking-tight leading-tight uppercase">
                  {{ log.type === 'purchase' ? (log.terminal || 'Canteen Purchase') : (log.type === 'cash-in' ? 'Wallet Cash In' : 'Wallet Cash Out') }}
                </p>
                <p class="text-[10px] text-slate-600 font-bold uppercase tracking-widest">
                  {{ new Date(log.created_at).toLocaleDateString() }}
                </p>
              </div>
            </div>
            <span :class="(log.type === 'purchase' || log.type === 'cash-out') ? 'text-rose-500' : 'text-emerald-500'" class="font-black text-sm italic">
              {{ (log.type === 'purchase' || log.type === 'cash-out') ? '-' : '+' }}₱{{ Number(log.amount).toFixed(2) }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <Transition name="fade">
      <div v-if="isQRModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-xl" @click="isQRModalOpen = false"></div>
        <div class="relative bg-[#11141b] border border-white/10 w-full max-w-xs rounded-[3rem] p-10 text-center shadow-2xl animate-in zoom-in duration-300">
          <h3 class="text-xl font-black uppercase italic mb-6 leading-none text-emerald-500">Student Identity</h3>
          <div class="bg-white p-4 rounded-3xl mb-6 mx-auto w-48 h-48 flex items-center justify-center border-8 border-emerald-500/10">
            <img :src="`https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${user.qr_id}`" class="w-full h-full" :alt="user.qr_id" />
          </div>
          <p class="font-black text-white text-lg mb-1 tracking-tighter italic leading-none">{{ user.qr_id }}</p>
          <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-1">{{ user.name }}</p>
          <button @click="isQRModalOpen = false" class="mt-10 w-full py-4 bg-white/5 rounded-2xl text-slate-500 font-black text-[10px] uppercase tracking-widest hover:text-white transition-colors">Close Panel</button>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>