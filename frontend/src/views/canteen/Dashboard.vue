<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { Html5QrcodeScanner } from 'html5-qrcode'
import api from '../../services/api'

const router = useRouter()

// Modal States
const isScanning = ref(false)
const showPriceModal = ref(false) 
const showSuccessModal = ref(false)
const showErrorModal = ref(false)

const selectedDate = ref(new Date().toISOString().substr(0, 10))
const activeFilter = ref('all')
const scannerInstance = ref(null)

// Transaction Data
const transactionAmount = ref(0)
const transactionCategory = ref('meal')
const salesHistory = ref([])
const lastTransaction = ref(null)
const errorMessage = ref('')

// --- FUNCTIONS ---

const fetchSales = async () => {
  try {
    const response = await api.get('/logs', {
      params: { 
        date: selectedDate.value, 
        type: 'purchase' 
      }
    })
    
    // I-filter para siguradong food categories lang ang lilitaw sa canteen dashboard
    salesHistory.value = response.data.filter(log => 
        ['meal', 'drink', 'snack'].includes(log.category)
    )
  } catch (error) {
    console.error("Error fetching sales:", error)
  }
}

const prepareTransaction = () => {
  transactionAmount.value = ''
  showPriceModal.value = true
}

const triggerError = (msg) => {
  errorMessage.value = msg
  showErrorModal.value = true
}

const startScanner = () => {
  if (!transactionAmount.value || transactionAmount.value <= 0) {
    triggerError("Please enter a valid amount before scanning.")
    return
  }
  showPriceModal.value = false
  isScanning.value = true
  
  setTimeout(() => {
    scannerInstance.value = new Html5QrcodeScanner("reader", { 
      fps: 15, 
      qrbox: { width: 250, height: 250 },
      aspectRatio: 1.0,
      disableFlip: false // Mirroring is handled via CSS below
    })
    scannerInstance.value.render(onScanSuccess)
  }, 100)
}

const onScanSuccess = async (decodedText) => {
  try {
    stopScanner()
    const userCheck = await api.get('/users')
    const student = userCheck.data.find(u => u.qr_id === decodedText)

    if (!student || student.role.toLowerCase() !== 'student') {
      triggerError("INVALID QR: This terminal only accepts Student QR codes.")
      return
    }

    const payload = {
      qr_id: decodedText,
      amount: parseFloat(transactionAmount.value),
      type: 'purchase',
      terminal: 'Canteen POS #01',
      category: transactionCategory.value
    }

    const response = await api.post('/process-scan', payload)
    
    lastTransaction.value = {
      studentName: student.name,
      amount: transactionAmount.value,
      category: transactionCategory.value,
      reference: response.data.txn.reference_no
    }
    
    showSuccessModal.value = true
    fetchSales() 
  } catch (error) {
    triggerError(error.response?.data?.message || "Insufficient balance or connection error.")
  }
}

const stopScanner = () => {
  if (scannerInstance.value) scannerInstance.value.clear()
  isScanning.value = false
}

const handleLogout = () => router.push('/')

// --- COMPUTED ---
const filteredSales = computed(() => {
  if (activeFilter.value === 'all') return salesHistory.value
  return salesHistory.value.filter(sale => sale.category === activeFilter.value)
})

const dailyTotal = computed(() => {
  return filteredSales.value.reduce((sum, sale) => sum + Number(sale.amount), 0)
})

onMounted(() => fetchSales())
onUnmounted(() => stopScanner())
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white p-4 md:p-10 font-sans relative overflow-hidden">
    
    <div class="max-w-5xl mx-auto">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
          <h1 class="text-3xl sm:text-4xl font-black italic text-white leading-none uppercase tracking-tighter">
            <span class="text-emerald-500">CANTEEN</span> POS
          </h1>
          <p class="text-[10px] text-slate-500 font-black uppercase tracking-[0.3em] mt-1 italic">Operations Terminal #01</p>
        </div>

        <div class="flex items-center gap-3 w-full sm:w-auto">
          <div class="flex-grow flex items-center bg-white/5 p-2 rounded-2xl border border-white/10">
            <span class="text-[10px] font-black uppercase px-3 text-slate-500 italic">Filter Date</span>
            <input type="date" v-model="selectedDate" @change="fetchSales" class="bg-transparent text-emerald-400 font-bold text-xs outline-none w-full cursor-pointer" />
          </div>
          <button @click="handleLogout" class="px-6 py-4 bg-white/5 border border-white/10 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:text-rose-500 transition-all">Logout</button>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        <div class="bg-white/5 border border-white/10 p-6 rounded-[2rem]">
          <p class="text-[10px] font-black text-slate-600 uppercase tracking-widest mb-1">Canteen Revenue</p>
          <h2 class="text-3xl font-black text-emerald-400 leading-none tracking-tighter italic">₱ {{ dailyTotal.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</h2>
        </div>
        <div class="bg-white/5 border border-white/10 p-6 rounded-[2rem]">
          <p class="text-[10px] font-black text-slate-600 uppercase tracking-widest mb-1">Total Orders</p>
          <h2 class="text-3xl font-black text-white leading-none tracking-tighter">{{ filteredSales.length }}</h2>
        </div>
        <button @click="prepareTransaction" class="sm:col-span-2 lg:col-span-1 bg-emerald-500 hover:bg-emerald-400 text-slate-900 rounded-[2rem] p-6 flex flex-col items-center justify-center transition-all shadow-2xl shadow-emerald-500/20 font-black uppercase active:scale-95">
          New Sale Transaction
        </button>
      </div>

      <div class="bg-white/5 border border-white/10 rounded-[2.5rem] p-6 sm:p-8 shadow-2xl">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 gap-4">
          <h3 class="text-sm font-black uppercase tracking-widest italic">Canteen Sales Log</h3>
          <div class="flex bg-black/20 p-1.5 rounded-xl w-full lg:w-auto overflow-x-auto no-scrollbar border border-white/5">
            <button v-for="tab in ['all', 'meal', 'drink', 'snack']" :key="tab" @click="activeFilter = tab" :class="activeFilter === tab ? 'bg-emerald-500 text-slate-900 shadow-lg shadow-emerald-500/20' : 'text-slate-500'" class="px-5 py-2.5 rounded-lg text-[10px] font-black uppercase flex-grow transition-all duration-300 italic">{{ tab }}</button>
          </div>
        </div>

        <div class="space-y-3 pb-4">
          <div v-if="filteredSales.length === 0" class="text-center py-20 text-slate-600 uppercase font-black text-xs italic tracking-widest">
            No canteen sales found
          </div>
          <div v-for="sale in filteredSales" :key="sale.id" class="flex items-center justify-between p-5 bg-white/[0.03] border border-white/5 rounded-3xl transition-all">
            <div class="flex items-center gap-4">
              <div class="w-10 h-10 bg-slate-900 rounded-xl flex items-center justify-center text-xl shadow-inner">
                {{ sale.category === 'meal' ? '🍱' : sale.category === 'drink' ? '🧃' : '🍪' }}
              </div>
              <div>
                <p class="font-black text-sm tracking-tight leading-tight uppercase">{{ sale.user?.name || 'Student' }}</p>
                <p class="text-[10px] text-slate-600 font-bold uppercase tracking-widest italic">
                  {{ new Date(sale.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }} • {{ sale.category }}
                </p>
              </div>
            </div>
            <p class="font-black text-emerald-400 italic text-lg tracking-tighter">₱{{ Number(sale.amount).toFixed(2) }}</p>
          </div>
        </div>
      </div>
    </div>

    <Transition name="fade">
      <div v-if="showPriceModal" class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/90 backdrop-blur-md" @click="showPriceModal = false"></div>
        <div class="relative w-full max-w-sm bg-[#11141b] border border-white/10 p-10 rounded-[3rem] shadow-2xl text-center">
          <h2 class="text-2xl font-black italic uppercase mb-2 text-emerald-500 leading-none">Order Entry</h2>
          <p class="text-[9px] text-slate-600 font-black uppercase tracking-widest mb-10 text-center">Specify Transaction Details</p>
          <div class="space-y-6">
            <div class="text-left">
              <label class="text-[10px] font-black uppercase text-slate-600 tracking-widest ml-4 mb-2 block italic leading-none">Price Tag</label>
              <input v-model="transactionAmount" type="number" placeholder="0.00" class="w-full h-16 bg-white/5 border border-white/10 rounded-2xl px-6 text-2xl font-black outline-none focus:border-emerald-500 text-center transition-all" />
            </div>
            <div class="text-left">
              <label class="text-[10px] font-black uppercase text-slate-600 tracking-widest ml-4 mb-2 block italic leading-none">Item Category</label>
              <select v-model="transactionCategory" class="w-full h-14 bg-white/5 border border-white/10 rounded-2xl px-6 font-black uppercase text-xs outline-none focus:border-emerald-500 appearance-none transition-all">
                <option value="meal">Meal 🍱</option>
                <option value="drink">Drinks 🧃</option>
                <option value="snack">Snacks 🍪</option>
              </select>
            </div>
            <button @click="startScanner" class="w-full h-16 bg-emerald-500 text-slate-900 font-black rounded-2xl uppercase tracking-[0.2em] active:scale-95 transition-all text-xs">Initialize Scanner</button>
          </div>
        </div>
      </div>
    </Transition>

    <div v-if="isScanning" class="fixed inset-0 z-[150] bg-[#080a0f]/98 backdrop-blur-xl flex flex-col items-center justify-center p-6">
      <div class="w-full max-w-sm text-center">
        <h2 class="text-2xl font-black italic text-emerald-500 mb-8 uppercase tracking-tighter leading-none">Awaiting Student QR</h2>
        
        <div id="reader" class="scanner-mirror rounded-[3rem] overflow-hidden border-4 border-emerald-500/20 shadow-2xl bg-black"></div>
        
        <button @click="stopScanner" class="mt-10 text-rose-500 font-black text-xs uppercase tracking-widest hover:underline transition-colors">Abort Transaction</button>
      </div>
    </div>

    <Transition name="fade">
      <div v-if="showSuccessModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-md" @click="showSuccessModal = false"></div>
        <div class="relative w-full max-w-sm bg-[#11141b] border border-emerald-500/30 p-10 rounded-[3rem] text-center animate-in zoom-in duration-300 shadow-2xl">
          <div class="w-20 h-20 bg-emerald-500/20 rounded-full flex items-center justify-center mx-auto mb-6 border border-emerald-500/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h2 class="text-2xl font-black italic uppercase text-white mb-8 leading-none italic">Payment <span class="text-emerald-500">Confirmed</span></h2>
          <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 mb-8 text-left space-y-4">
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Student</span><span class="font-black text-xs uppercase tracking-tight italic">{{ lastTransaction?.studentName }}</span></div>
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Paid Amount</span><span class="font-black text-xl text-emerald-400 italic">₱{{ Number(lastTransaction?.amount).toFixed(2) }}</span></div>
            <div class="flex justify-between items-center"><span class="text-[9px] font-black text-slate-500 uppercase tracking-widest">Category</span><span class="font-black text-[10px] uppercase tracking-widest text-slate-300 italic">{{ lastTransaction?.category }}</span></div>
          </div>
          <button @click="showSuccessModal = false" class="w-full py-5 bg-emerald-500 text-slate-900 font-black rounded-2xl uppercase tracking-widest text-xs active:scale-95 shadow-lg shadow-emerald-500/10 transition-all">Confirm & Close</button>
        </div>
      </div>
    </Transition>

    <Transition name="fade">
      <div v-if="showErrorModal" class="fixed inset-0 z-[200] flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="showErrorModal = false"></div>
        <div class="relative w-full max-w-xs bg-[#1a0b0b] border border-rose-500/30 p-10 rounded-[3rem] text-center animate-in zoom-in duration-300 shadow-2xl">
          <div class="w-16 h-16 bg-rose-500/20 rounded-full flex items-center justify-center mx-auto mb-6 border border-rose-500/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </div>
          <h2 class="text-xl font-black italic uppercase text-rose-500 mb-2">Process Error</h2>
          <p class="text-slate-400 text-[11px] font-bold leading-relaxed mb-8">{{ errorMessage }}</p>
          <button @click="showErrorModal = false" class="w-full py-4 bg-rose-500 text-white font-black rounded-2xl uppercase tracking-widest text-[10px] active:scale-95 shadow-xl shadow-rose-500/10">Dismiss</button>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
/* MAGIC MIRROR FIX FOR CANTEEN SCANNER */
:deep(#reader video) {
    transform: scaleX(-1);
    -webkit-transform: scaleX(-1);
    object-fit: cover !important;
}

/* Hide library icons */
:deep(img[alt="Camera based scan"]) {
    display: none !important;
}

#reader__dashboard_section_csr button {
  background: #10b981 !important; color: #080a0f !important;
  border-radius: 12px !important; padding: 8px 16px !important;
  font-weight: 900 !important; text-transform: uppercase !important;
  font-size: 10px !important; border: none !important;
}

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>