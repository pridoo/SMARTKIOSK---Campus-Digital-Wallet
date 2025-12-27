<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'

const router = useRouter()
const transactions = ref([])
const activeTab = ref('all')
const isLoading = ref(true)

const fetchHistory = async () => {
  try {
    const savedUser = JSON.parse(localStorage.getItem('user'))
    if (!savedUser) {
      router.push('/')
      return
    }
    const response = await api.get('/logs')
    const myLogs = response.data.filter(t => t.user_id === savedUser.id)
    
    transactions.value = myLogs.map(t => ({
      id: t.id,
      type: t.type,
      // Updated Title Logic
      title: t.type === 'purchase' ? (t.terminal || 'Canteen Purchase') : (t.type === 'cash-in' ? 'Wallet Cash In' : 'Wallet Cash Out'),
      amount: Number(t.amount),
      date: new Date(t.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
      time: new Date(t.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      location: t.terminal || 'Campus Hub',
      icon: t.type === 'purchase' ? '🍔' : (t.type === 'cash-out' ? '💸' : '🏦'),
      // Color Logic: Red for purchase and cash-out, Emerald for cash-in
      color: (t.type === 'purchase' || t.type === 'cash-out') ? 'text-rose-500' : 'text-emerald-500'
    }))
  } catch (error) {
    console.error("Error loading history:", error)
  } finally {
    isLoading.value = false
  }
}

const filteredTransactions = computed(() => {
  if (activeTab.value === 'all') return transactions.value
  return transactions.value.filter(t => t.type === activeTab.value)
})

onMounted(() => {
  fetchHistory()
})
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white p-4 md:p-8 font-sans overflow-x-hidden relative">
    <div class="absolute -top-24 -left-24 w-80 h-80 bg-emerald-500/5 rounded-full blur-[100px]"></div>
    <div class="absolute bottom-0 -right-24 w-80 h-80 bg-blue-500/5 rounded-full blur-[100px]"></div>

    <div class="max-w-md mx-auto mb-8 flex items-center gap-4 relative z-10">
      <button @click="router.back()" class="p-3 bg-white/5 border border-white/10 rounded-2xl hover:bg-white/10 transition-all active:scale-90">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7" /></svg>
      </button>
      <div>
        <h1 class="text-2xl font-black tracking-tighter uppercase italic leading-none">Transactions</h1>
        <p class="text-[10px] text-slate-500 font-black uppercase tracking-[0.3em] mt-1">Full History Logs</p>
      </div>
    </div>

    <div class="max-w-md mx-auto flex gap-2 mb-8 overflow-x-auto pb-2 no-scrollbar relative z-10">
      <button v-for="tab in ['all', 'cash-in', 'cash-out', 'purchase']" :key="tab"
        @click="activeTab = tab"
        :class="activeTab === tab ? 'bg-emerald-500 text-slate-900 shadow-lg shadow-emerald-500/20 border-emerald-500' : 'bg-white/5 text-slate-500 border-white/5 hover:border-white/10'"
        class="px-6 py-3 rounded-2xl font-black text-[10px] whitespace-nowrap uppercase tracking-[0.2em] border transition-all active:scale-95"
      >
        {{ tab.replace('-', ' ') }}
      </button>
    </div>

    <div class="max-w-md mx-auto space-y-4 relative z-10">
      <div v-if="isLoading" class="text-center py-20 animate-pulse">
        <div class="w-12 h-12 border-4 border-emerald-500/20 border-t-emerald-500 rounded-full animate-spin mx-auto mb-4"></div>
        <p class="font-black uppercase text-[10px] tracking-[0.4em] text-slate-600">Synchronizing Data...</p>
      </div>

      <div v-else-if="filteredTransactions.length === 0" class="text-center py-20 bg-white/[0.02] border border-white/5 rounded-[3rem]">
        <div class="text-4xl mb-4 opacity-20">📂</div>
        <p class="text-xs italic font-bold text-slate-500 uppercase tracking-widest">No records found in this category</p>
      </div>

      <div v-else
        v-for="item in filteredTransactions" 
        :key="item.id"
        class="bg-white/[0.02] border border-white/5 p-5 rounded-[2.5rem] flex items-center justify-between group hover:bg-white/[0.05] hover:border-white/10 transition-all animate-in fade-in slide-in-from-bottom-4 duration-500"
      >
        <div class="flex items-center gap-4">
          <div :class="(item.type === 'purchase' || item.type === 'cash-out') ? 'bg-rose-500/10' : 'bg-emerald-500/10'" 
               class="w-14 h-14 rounded-[1.5rem] flex items-center justify-center text-2xl shadow-inner group-hover:scale-110 transition-transform">
            {{ item.icon }}
          </div>
          <div>
            <p class="font-black text-sm tracking-tight text-white uppercase">{{ item.title }}</p>
            <p class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">{{ item.date }} • {{ item.time }}</p>
            <p class="text-[9px] text-emerald-500/50 font-black uppercase tracking-widest mt-0.5">{{ item.location }}</p>
          </div>
        </div>
        <div class="text-right">
          <span :class="item.color" class="font-black text-lg tracking-tighter italic block">
            {{ (item.type === 'purchase' || item.type === 'cash-out') ? '-' : '+' }}₱{{ item.amount.toFixed(2) }}
          </span>
          <span class="text-[8px] text-slate-700 font-black uppercase tracking-widest">Confirmed</span>
        </div>
      </div>
    </div>
    <div class="h-20"></div>
  </div>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
.animate-in { animation-fill-mode: both; }
@keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
@keyframes slide-in-from-bottom-4 { from { transform: translateY(1rem); } to { transform: translateY(0); } }
.fade-in { animation: fade-in 0.5s ease-out; }
.slide-in-from-bottom-4 { animation: slide-in-from-bottom-4 0.5s ease-out; }
</style>