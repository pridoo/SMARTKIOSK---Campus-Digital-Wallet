<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { Html5QrcodeScanner } from 'html5-qrcode'
import api from '../../services/api'

const router = useRouter()

// Modal States
const isScanning = ref(false)
const showAllHistory = ref(false)
const showSuccessModal = ref(false)
const showErrorModal = ref(false)
const scannerInstance = ref(null)

// Transaction State
const activeTab = ref('cash-in') // 'cash-in' or 'cash-out'
const selectedDate = ref(new Date().toISOString().substr(0, 10))
const amount = ref('')
const scannedUser = ref(null)
const lastTransaction = ref(null)
const errorMessage = ref('')
const transactions = ref([])

// --- FUNCTIONS ---

const fetchLogs = async () => {
  try {
    const response = await api.get('/logs', { params: { date: selectedDate.value } })
    transactions.value = response.data.filter(t => t.type === 'cash-in' || t.type === 'cash-out')
  } catch (error) {
    console.error("Error fetching logs:", error)
  }
}

const triggerError = (msg) => {
  errorMessage.value = msg
  showErrorModal.value = true
}

// Scanner Logic
const startScanner = () => {
  if (!amount.value || amount.value <= 0) {
    triggerError("Please enter a valid amount before scanning.")
    return
  }
  isScanning.value = true
  setTimeout(() => {
    scannerInstance.value = new Html5QrcodeScanner("counter-reader", { 
      fps: 15, 
      qrbox: { width: 250, height: 250 },
      aspectRatio: 1.0,
      disableFlip: false // Mirroring is handled via CSS
    })
    scannerInstance.value.render(onScanSuccess)
  }, 100)
}

const onScanSuccess = async (decodedText) => {
  try {
    stopScanner()
    // 1. Verify if the QR belongs to a Student
    const response = await api.get(`/users`)
    const user = response.data.find(u => u.qr_id === decodedText)
    
    if (!user || user.role.toLowerCase() !== 'student') {
      triggerError("INVALID QR: This terminal only accepts Student IDs for Cash-In/Out.")
      return
    }
    
    scannedUser.value = user
    processTransaction()
  } catch (err) {
    triggerError("System error during verification.")
  }
}

const processTransaction = async () => {
  try {
    const payload = {
      qr_id: scannedUser.value.qr_id,
      amount: parseFloat(amount.value),
      type: activeTab.value,
      terminal: 'Counter Hub Terminal #01'
    }

    const response = await api.post('/process-scan', payload)
    
    lastTransaction.value = {
      studentName: scannedUser.value.name,
      amount: amount.value,
      type: activeTab.value,
      reference: response.data.txn.reference_no
    }

    showSuccessModal.value = true
    
    // Reset inputs
    amount.value = ''
    scannedUser.value = null
    fetchLogs()
  } catch (error) {
    triggerError(error.response?.data?.message || "Transaction failed. Please check student balance.")
  }
}

const stopScanner = () => {
  if (scannerInstance.value) scannerInstance.value.clear()
  isScanning.value = false
}

const handleLogout = () => router.push('/')

// Computed
const recentActivity = computed(() => [...transactions.value].slice(0, 5))
const filteredFullHistory = computed(() => transactions.value)

onMounted(() => fetchLogs())
onUnmounted(() => stopScanner())
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white p-4 md:p-10 font-sans relative overflow-hidden">
    
    <div class="max-w-xl mx-auto">
      <div class="flex justify-between items-center mb-10">
        <div>
          <h1 class="text-3xl sm:text-4xl font-black italic text-white leading-none uppercase tracking-tighter">
            <span class="text-emerald-500">COUNTER</span> HUB
          </h1>
          <p class="text-[10px] text-slate-500 font-black uppercase tracking-[0.3em] mt-1 italic">Authorized Cashier Terminal</p>
        </div>
        <button @click="handleLogout" class="p-4 bg-white/5 border border-white/10 rounded-2xl hover:text-rose-500 transition-all active:scale-90">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
        </button>
      </div>

      <div class="bg-white/[0.02] border border-white/10 rounded-[3rem] p-8 md:p-10 backdrop-blur-3xl mb-10 shadow-2xl relative overflow-hidden">
        <div class="flex bg-black/40 p-1.5 rounded-2xl gap-1 mb-8 border border-white/5">
          <button v-for="tab in ['cash-in', 'cash-out']" :key="tab" 
            @click="activeTab = tab"
            :class="activeTab === tab ? 'bg-emerald-500 text-slate-900 shadow-lg shadow-emerald-500/20' : 'text-slate-500'"
            class="flex-grow py-4 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all italic">
            {{ tab.replace('-', ' ') }}
          </button>
        </div>

        <div class="space-y-6">
          <div class="space-y-2 text-center">
            <label class="text-[10px] font-black text-slate-600 uppercase tracking-widest block italic">Input Transaction Amount</label>
            <input type="number" v-model="amount" placeholder="0.00" class="w-full bg-white/5 border border-white/10 h-24 px-8 rounded-3xl text-4xl font-black outline-none focus:border-emerald-500 transition-all text-center tracking-tighter">
          </div>

          <button @click="startScanner" class="w-full h-20 bg-emerald-500 text-slate-900 font-black rounded-3xl shadow-xl shadow-emerald-500/20 uppercase tracking-[0.2em] active:scale-95 transition-all italic">
            Initialize Scanning
          </button>
        </div>
      </div>

      <div class="bg-white/[0.02] border border-white/5 rounded-[2.5rem] p-6 md:p-8 shadow-xl">
        <div class="flex justify-between items-center mb-6 px-2">
          <h3 class="text-sm font-black uppercase tracking-widest italic">Terminal Audit</h3>
          <button @click="showAllHistory = true; fetchLogs()" class="text-[10px] font-black text-emerald-500 uppercase tracking-widest hover:underline italic">See All Logs</button>
        </div>

        <div class="space-y-3 pb-2">
          <div v-if="recentActivity.length === 0" class="text-center py-10 opacity-20 italic font-black uppercase text-[10px] tracking-widest">No activity found</div>
          <div v-for="log in recentActivity" :key="log.id" class="flex items-center justify-between p-5 bg-white/[0.03] border border-white/5 rounded-3xl transition-all">
            <div class="flex items-center gap-4">
              <div :class="log.type === 'cash-in' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500'" class="w-10 h-10 rounded-xl flex items-center justify-center text-[10px] font-black uppercase italic shadow-inner">
                {{ log.type === 'cash-in' ? 'IN' : 'OUT' }}
              </div>
              <div>
                <p class="font-black text-sm tracking-tight leading-none uppercase">{{ log.user?.name || 'Student' }}</p>
                <p class="text-[9px] text-slate-600 font-bold uppercase mt-1 italic">{{ new Date(log.created_at).toLocaleTimeString() }}</p>
              </div>
            </div>
            <p class="font-black text-base italic tracking-tighter" :class="log.type === 'cash-in' ? 'text-emerald-400' : 'text-rose-400'">
              {{ log.type === 'cash-in' ? '+' : '-' }}₱{{ Number(log.amount).toFixed(2) }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <div v-if="isScanning" class="fixed inset-0 z-[150] bg-[#080a0f]/98 backdrop-blur-xl flex flex-col items-center justify-center p-6 text-center">
      <h2 class="text-2xl font-black italic mb-2 uppercase text-emerald-500 leading-none">Awaiting Student QR</h2>
      <p class="text-[10px] text-slate-500 font-black uppercase tracking-[0.3em] mb-12">Processing: ₱{{ amount }} {{ activeTab }}</p>
      
      <div id="counter-reader" class="scanner-mirror w-full max-w-sm aspect-square rounded-[4rem] overflow-hidden border-4 border-emerald-500/20 shadow-2xl"></div>
      
      <button @click="stopScanner" class="mt-12 text-rose-500 font-black text-xs uppercase tracking-widest hover:underline transition-all">Abort Transaction</button>
    </div>

    <Transition name="fade">
      <div v-if="showSuccessModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showSuccessModal = false"></div>
        <div class="relative w-full max-w-sm bg-[#11141b] border border-emerald-500/30 p-10 rounded-[3rem] text-center shadow-2xl animate-in zoom-in duration-300">
          <div class="w-20 h-20 bg-emerald-500/20 rounded-full flex items-center justify-center mx-auto mb-6 border border-emerald-500/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
          </div>
          <h2 class="text-2xl font-black italic uppercase text-white mb-8 leading-none italic">Transaction <span class="text-emerald-500">Confirmed</span></h2>
          <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 mb-8 text-left space-y-4">
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Student</span><span class="font-black text-xs uppercase tracking-tight italic">{{ lastTransaction?.studentName }}</span></div>
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Amount</span><span class="font-black text-xl text-emerald-400 italic leading-none">₱{{ Number(lastTransaction?.amount).toFixed(2) }}</span></div>
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Type</span><span class="font-black text-[10px] uppercase text-slate-300 italic">{{ lastTransaction?.type }}</span></div>
          </div>
          <button @click="showSuccessModal = false" class="w-full py-5 bg-emerald-500 text-slate-900 font-black rounded-2xl uppercase tracking-widest text-xs active:scale-95 shadow-lg shadow-emerald-500/10">Confirm & Close</button>
        </div>
      </div>
    </Transition>

    <Transition name="fade">
      <div v-if="showErrorModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="showErrorModal = false"></div>
        <div class="relative w-full max-w-xs bg-[#1a0b0b] border border-rose-500/30 p-10 rounded-[3rem] text-center shadow-2xl animate-in zoom-in duration-300">
          <div class="w-16 h-16 bg-rose-500/20 rounded-full flex items-center justify-center mx-auto mb-6 border border-rose-500/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </div>
          <h2 class="text-xl font-black italic uppercase text-rose-500 mb-2 leading-none">Process Failed</h2>
          <p class="text-slate-400 text-[11px] font-bold leading-relaxed mb-8 italic">{{ errorMessage }}</p>
          <button @click="showErrorModal = false" class="w-full py-4 bg-rose-500 text-white font-black rounded-2xl uppercase tracking-widest text-[10px] active:scale-95">Dismiss</button>
        </div>
      </div>
    </Transition>

    <div v-if="showAllHistory" class="fixed inset-0 z-[250] bg-[#080a0f] p-4 sm:p-8 flex flex-col animate-in slide-in-from-bottom duration-500">
      <div class="max-w-2xl mx-auto w-full flex flex-col h-full bg-[#11141b] rounded-[3.5rem] border border-white/5 p-6 sm:p-10 shadow-2xl">
        <div class="flex justify-between items-center mb-10">
          <div class="flex items-center gap-4">
            <button @click="showAllHistory = false" class="p-3 bg-white/5 rounded-2xl border border-white/10 hover:text-emerald-500 transition-all">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            </button>
            <div>
              <h2 class="text-2xl font-black tracking-tighter uppercase italic leading-none">Audit Logs</h2>
              <p class="text-[9px] text-slate-600 font-black uppercase tracking-widest mt-1">Full Terminal History</p>
            </div>
          </div>
          <input type="date" v-model="selectedDate" @change="fetchLogs" class="bg-white/5 border border-white/10 rounded-xl px-4 py-2 text-xs font-black text-emerald-400 outline-none focus:border-emerald-500">
        </div>
        <div class="flex-grow overflow-y-auto space-y-4 no-scrollbar pb-6">
          <div v-for="log in filteredFullHistory" :key="log.id" class="flex items-center justify-between p-6 bg-white/[0.02] border border-white/5 rounded-[2.5rem] hover:bg-white/[0.04] transition-all">
            <div class="flex items-center gap-5">
              <div :class="log.type === 'cash-in' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500'" class="w-14 h-14 rounded-2xl flex items-center justify-center text-xs font-black italic uppercase shadow-lg">
                {{ log.type === 'cash-in' ? 'IN' : 'OUT' }}
              </div>
              <div>
                <p class="font-black text-lg leading-tight uppercase tracking-tight">{{ log.user?.name || 'Student' }}</p>
                <p class="text-[10px] text-slate-500 font-bold uppercase mt-1 italic tracking-widest">{{ new Date(log.created_at).toLocaleString() }}</p>
              </div>
            </div>
            <p class="font-black text-xl italic tracking-tighter" :class="log.type === 'cash-in' ? 'text-emerald-400' : 'text-rose-400'">
              {{ log.type === 'cash-in' ? '+' : '-' }}₱{{ Number(log.amount).toFixed(2) }}
            </p>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<style scoped>
/* MIRROR FIX FOR COUNTER SCANNER */
:deep(#counter-reader video) {
    transform: scaleX(-1);
    -webkit-transform: scaleX(-1);
    object-fit: cover !important;
}

/* Hide library camera icon */
:deep(img[alt="Camera based scan"]) {
    display: none !important;
}

.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>