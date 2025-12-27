<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'

const user = ref({ name: 'Guest', qr_id: 'USER-0000' })

onMounted(() => {
  const savedUser = JSON.parse(localStorage.getItem('user'))
  if (savedUser) {
    user.value = savedUser
  }
})
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white flex flex-col p-8">
    <div class="max-w-md mx-auto w-full flex-grow flex flex-col">
      <div class="flex justify-between items-center mb-12">
        <button @click="$router.back()" class="p-3 bg-white/5 rounded-2xl border border-white/10 hover:bg-rose-500/10 hover:text-rose-500 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
        <span class="text-[10px] font-black uppercase tracking-[0.3em] text-slate-500">Secure Payment Terminal</span>
        <div class="w-12"></div> 
      </div>

      <div class="bg-[#11141b] border border-white/10 rounded-[3.5rem] p-10 shadow-2xl text-center relative overflow-hidden">
        <div class="absolute -top-20 -left-20 w-40 h-40 bg-emerald-500/20 rounded-full blur-[80px]"></div>

        <h2 class="text-3xl font-black tracking-tighter mb-2 italic">QR-PAY CODE</h2>
        <p class="text-slate-500 text-[10px] mb-10 uppercase tracking-[0.2em] font-black">Authorized Personnel Scan Only</p>

        <div class="bg-white p-6 rounded-[3rem] aspect-square flex items-center justify-center mb-10 shadow-2xl relative">
          <div class="w-full h-full bg-slate-50 rounded-3xl border-4 border-slate-50 flex items-center justify-center relative overflow-hidden">
             <img :src="`https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${user.qr_id}`" alt="QR Code" class="w-full h-full grayscale" />
             
             <div class="absolute top-0 left-0 w-full h-1 bg-emerald-500 shadow-[0_0_20px_#10b981] animate-scan"></div>
          </div>
        </div>

        <div class="space-y-2">
          <p class="text-emerald-400 text-sm font-black uppercase tracking-widest leading-none">{{ user.name }}</p>
          <p class="text-[10px] text-slate-600 font-mono font-bold uppercase tracking-widest italic">{{ user.qr_id }}</p>
        </div>
      </div>

      <div class="mt-auto py-10 text-center">
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-widest px-10 leading-relaxed italic">
          Keep your QR ID private. Ensure screen brightness is high for faster verification.
        </p>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes scan {
  0% { transform: translateY(0); }
  100% { transform: translateY(220px); }
}
.animate-scan {
  animation: scan 2s linear infinite;
}
</style>