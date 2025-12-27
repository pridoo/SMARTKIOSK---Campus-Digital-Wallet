<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { jsPDF } from "jspdf"
import api from '../../services/api'

const router = useRouter()
const activeView = ref('users') 

// Data States
const users = ref([])
const logs = ref([])

// Form States para sa Modals
const newUser = ref({ name: '', role: 'Student', balance: 0, username: '', qr_id: '' })
const editUserData = ref({ id: null, name: '', role: '' })

// Modals Visibility
const isAddModalOpen = ref(false)
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)
const isQRModalOpen = ref(false)
const selectedUser = ref(null)

const roles = ['Student', 'Canteen', 'Counter']

// --- FUNCTIONS ---

// 1. Kunin ang lahat ng Users mula sa Database
const fetchUsers = async () => {
  try {
    const response = await api.get('/users')
    users.value = response.data.map(user => ({
      ...user,
      initials: user.name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2)
    }))
  } catch (error) {
    console.error("Error fetching users:", error)
  }
}

// 2. Kunin ang lahat ng Transaction Logs
const fetchLogs = async () => {
  try {
    const response = await api.get('/logs')
    logs.value = response.data
  } catch (error) {
    console.error("Error fetching logs:", error)
  }
}

// 3. Create New Account
const handleAddUser = async () => {
  try {
    // Automatic generate ng username at QR ID kung empty (for testing)
    if(!newUser.value.username) newUser.value.username = newUser.value.name.toLowerCase().replace(/\s/g, '')
    if(!newUser.value.qr_id) newUser.value.qr_id = 'QR-' + Math.floor(1000 + Math.random() * 9000)

    await api.post('/users', newUser.value)
    isAddModalOpen.value = false
    newUser.value = { name: '', role: 'Student', balance: 0, username: '', qr_id: '' }
    fetchUsers()
  } catch (error) {
    alert(error.response?.data?.message || "Failed to create account")
  }
}

// 4. Update Account
const handleUpdateUser = async () => {
  try {
    await api.put(`/users/${editUserData.value.id}`, editUserData.value)
    isEditModalOpen.value = false
    fetchUsers()
  } catch (error) {
    alert("Update failed")
  }
}

// 5. Delete Account
const confirmDelete = async () => {
  try {
    await api.delete(`/users/${selectedUser.value.id}`)
    isDeleteModalOpen.value = false
    fetchUsers()
  } catch (error) {
    alert("Delete failed")
  }
}

// PDF Download Function
const downloadQR = (user) => {
  const doc = new jsPDF({ orientation: "p", unit: "mm", format: [54, 86] });
  const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${user.qr_id}`;
  
  doc.setFillColor(8, 10, 15); doc.rect(0, 0, 54, 86, 'F');
  doc.setTextColor(16, 185, 129); doc.setFontSize(10); doc.text("SMART KIOSK ID", 27, 15, { align: "center" });
  doc.addImage(qrUrl, 'PNG', 12, 22, 30, 30);
  doc.setTextColor(255, 255, 255); doc.setFontSize(8); doc.text(user.name.toUpperCase(), 27, 62, { align: "center" });
  doc.setFontSize(7); doc.text(`${user.role} | ${user.qr_id}`, 27, 68, { align: "center" });
  doc.save(`${user.name}-ID.pdf`);
}

// Modal Helpers
const openQR = (user) => { selectedUser.value = user; isQRModalOpen.value = true; }
const openEdit = (user) => { 
  editUserData.value = { id: user.id, name: user.name, role: user.role }; 
  isEditModalOpen.value = true; 
}
const openDelete = (user) => { selectedUser.value = user; isDeleteModalOpen.value = true; }
const handleLogout = () => router.push('/')

// Lifecycle Hook
onMounted(() => {
  fetchUsers()
  fetchLogs()
})
</script>

<template>
  <div class="min-h-screen bg-[#080a0f] text-white font-sans flex overflow-hidden">
    
    <aside class="hidden lg:flex w-72 border-r border-white/5 flex-col p-8 bg-[#0b0e14]">
      <div class="mb-12 px-2">
        <h1 class="text-3xl font-black italic tracking-tighter"><span class="text-emerald-500">ADMIN</span>.HQ</h1>
        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-[0.3em] mt-1">Command Center</p>
      </div>
      <nav class="space-y-2 flex-grow">
        <button @click="activeView = 'users'" :class="activeView === 'users' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'text-slate-500 hover:text-white border-transparent'" class="w-full text-left p-4 rounded-2xl font-black text-xs uppercase tracking-widest border transition-all">User Management</button>
        <button @click="activeView = 'logs'" :class="activeView === 'logs' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'text-slate-500 hover:text-white border-transparent'" class="w-full text-left p-4 rounded-2xl font-black text-xs uppercase tracking-widest border transition-all">System Logs</button>
      </nav>
      <button @click="handleLogout" class="p-4 text-rose-500 hover:bg-rose-500/10 rounded-2xl font-black text-xs uppercase tracking-widest flex items-center gap-3 transition-all">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
        Sign Out
      </button>
    </aside>

    <main class="flex-grow p-4 md:p-12 overflow-y-auto relative">
      <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-emerald-500/5 rounded-full blur-[120px] -z-10"></div>

      <section v-if="activeView === 'users'">
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-12 gap-6 text-center md:text-left">
          <div><h2 class="text-4xl font-black tracking-tighter uppercase italic text-white">User Accounts</h2><p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-1 italic">Live Database</p></div>
          <button @click="isAddModalOpen = true" class="w-full md:w-auto bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-8 py-4 rounded-2xl font-black text-xs uppercase tracking-[0.2em] shadow-xl shadow-emerald-500/20 transition-all active:scale-95">+ New Account</button>
        </header>

        <div class="bg-white/[0.02] border border-white/5 rounded-[3rem] overflow-hidden backdrop-blur-xl">
          <div class="overflow-x-auto">
            <table class="w-full text-left">
              <thead><tr class="bg-white/5 text-[10px] text-slate-500 uppercase tracking-[0.3em]"><th class="p-8">User Info</th><th class="p-8">QR Identity</th><th class="p-8">Balance</th><th class="p-8 text-right">Actions</th></tr></thead>
              <tbody class="divide-y divide-white/5">
                <tr v-if="users.length === 0"><td colspan="4" class="p-20 text-center text-slate-500 italic uppercase font-black text-xs tracking-widest opacity-20">No users found in database</td></tr>
                <tr v-for="user in users" :key="user.id" class="hover:bg-white/[0.03] transition-all group">
                  <td class="p-8">
                    <div class="flex items-center gap-4">
                      <div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center font-black group-hover:text-emerald-500 transition-colors">{{ user.initials }}</div>
                      <div><p class="font-black text-sm text-white">{{ user.name }}</p><p class="text-[10px] text-slate-500 font-bold">{{ user.role }}</p></div>
                    </div>
                  </td>
                  <td class="p-8"><span @click="openQR(user)" class="cursor-pointer font-mono text-xs bg-emerald-500/10 text-emerald-500 px-3 py-1.5 rounded-lg border border-emerald-500/20 hover:bg-emerald-500 hover:text-slate-900 transition-all">{{ user.qr_id }}</span></td>
                  <td class="p-8 font-black text-emerald-400 italic">₱ {{ Number(user.balance).toLocaleString() }}</td>
                  <td class="p-8 text-right flex justify-end gap-2">
                    <button @click="downloadQR(user)" class="p-3 bg-white/5 rounded-xl border border-white/10 hover:border-emerald-500 transition-all text-slate-500 hover:text-emerald-500"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></button>
                    <button @click="openEdit(user)" class="p-3 bg-white/5 rounded-xl border border-white/10 hover:border-emerald-500 transition-all text-emerald-500"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg></button>
                    <button @click="openDelete(user)" class="p-3 bg-white/5 rounded-xl border border-white/10 hover:border-rose-500 transition-all text-rose-500"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section v-else>
        <header class="flex justify-between items-center mb-12">
          <div><h2 class="text-4xl font-black tracking-tighter uppercase italic">System Logs</h2><p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-1 italic">Cross-Terminal Activity</p></div>
          <button @click="fetchLogs" class="bg-white/5 border border-white/10 px-6 py-3 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-500 hover:text-slate-900 transition-all italic">Refresh Logs</button>
        </header>
        <div class="bg-white/[0.02] border border-white/5 rounded-[3rem] overflow-hidden backdrop-blur-xl">
          <table class="w-full text-left">
            <thead><tr class="bg-white/5 text-[10px] text-slate-500 uppercase tracking-[0.3em]"><th class="p-8">Account / Terminal</th><th class="p-8">Activity</th><th class="p-8 text-right">Amount</th></tr></thead>
            <tbody class="divide-y divide-white/5">
              <tr v-if="logs.length === 0"><td colspan="3" class="p-20 text-center text-slate-500 italic opacity-20 uppercase font-black">No transactions found</td></tr>
              <tr v-for="log in logs" :key="log.id" class="hover:bg-white/[0.02] transition-colors">
                <td class="p-8"><div><p class="font-bold text-sm">{{ log.user?.name }}</p><p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">{{ new Date(log.created_at).toLocaleString() }} • {{ log.terminal }}</p></div></td>
                <td class="p-8"><span :class="log.type === 'purchase' ? 'text-rose-500' : 'text-emerald-500'" class="text-[10px] font-black uppercase tracking-widest border-b border-white/10 pb-1">{{ log.type }}</span></td>
                <td class="p-8 text-right font-black" :class="log.type === 'purchase' ? 'text-white' : 'text-emerald-400'">{{ log.type === 'purchase' ? '-' : '+' }} ₱ {{ Number(log.amount).toFixed(2) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>

    <div v-if="isAddModalOpen" class="fixed inset-0 z-[120] flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-xl" @click="isAddModalOpen = false"></div>
      <div class="relative bg-[#11141b] border border-white/10 w-full max-w-lg rounded-[3rem] p-10 shadow-2xl animate-in zoom-in duration-300">
        <h3 class="text-3xl font-black italic uppercase mb-2 tracking-tighter text-emerald-500">New Account</h3>
        <form @submit.prevent="handleAddUser" class="space-y-6 text-left">
          <div class="space-y-2"><label class="text-[10px] font-black text-slate-500 uppercase ml-1">Full Name</label><input v-model="newUser.name" type="text" required class="w-full bg-white/5 border border-white/10 h-16 px-6 rounded-2xl outline-none focus:border-emerald-500 transition-all font-bold"></div>
          <div class="grid grid-cols-2 gap-4">
             <div class="space-y-2"><label class="text-[10px] font-black text-slate-500 uppercase ml-1">Role</label><select v-model="newUser.role" class="w-full bg-white/5 border border-white/10 h-16 px-6 rounded-2xl outline-none focus:border-emerald-500 appearance-none font-black text-xs uppercase"><option v-for="role in roles" :key="role">{{ role }}</option></select></div>
             <div class="space-y-2"><label class="text-[10px] font-black text-slate-500 uppercase ml-1">Initial Balance</label><input v-model="newUser.balance" type="number" class="w-full bg-white/5 border border-white/10 h-16 px-6 rounded-2xl outline-none focus:border-emerald-500 font-bold"></div>
          </div>
          <div class="pt-6 flex gap-4"><button type="button" @click="isAddModalOpen = false" class="flex-grow h-14 bg-white/5 border border-white/10 rounded-2xl font-black text-xs uppercase tracking-widest transition-all">Cancel</button><button type="submit" class="flex-grow h-14 bg-emerald-500 text-slate-900 rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg active:scale-95 transition-all">Create Account</button></div>
        </form>
      </div>
    </div>

    <div v-if="isEditModalOpen" class="fixed inset-0 z-[120] flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-xl" @click="isEditModalOpen = false"></div>
      <div class="relative bg-[#11141b] border border-white/10 w-full max-w-lg rounded-[3rem] p-10 shadow-2xl animate-in zoom-in duration-300">
        <h3 class="text-3xl font-black italic uppercase mb-10 tracking-tighter text-white">Edit Account</h3>
        <div class="space-y-6 text-left">
          <div class="space-y-2"><label class="text-[10px] font-black text-slate-500 uppercase ml-1 tracking-widest">Full Name</label><input v-model="editUserData.name" type="text" class="w-full bg-white/5 border border-white/10 h-16 px-6 rounded-2xl outline-none focus:border-emerald-500 font-bold"></div>
          <div class="space-y-2"><label class="text-[10px] font-black text-slate-500 uppercase ml-1 tracking-widest">Role Type</label><select v-model="editUserData.role" class="w-full bg-white/5 border border-white/10 h-16 px-6 rounded-2xl outline-none focus:border-emerald-500 appearance-none font-black text-xs uppercase"><option v-for="role in roles" :key="role">{{ role }}</option></select></div>
          <div class="flex gap-4 pt-6"><button @click="isEditModalOpen = false" class="flex-grow h-14 bg-white/5 border border-white/10 rounded-2xl font-black text-xs uppercase tracking-widest transition-all">Discard</button><button @click="handleUpdateUser" class="flex-grow h-14 bg-emerald-500 text-slate-900 rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg active:scale-95 transition-all">Update Identity</button></div>
        </div>
      </div>
    </div>

    <div v-if="isDeleteModalOpen" class="fixed inset-0 z-[150] flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-rose-950/20 backdrop-blur-xl" @click="isDeleteModalOpen = false"></div>
      <div class="relative bg-[#11141b] border border-rose-500/20 w-full max-w-sm rounded-[3rem] p-10 text-center shadow-2xl animate-in fade-in slide-in-from-bottom-5 duration-300">
        <div class="w-20 h-20 bg-rose-500/10 rounded-full flex items-center justify-center mx-auto mb-6 border border-rose-500/20"><svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg></div>
        <h3 class="text-2xl font-black uppercase italic mb-2 tracking-tighter text-rose-500">Critical Warning</h3>
        <p class="text-sm text-slate-400 mb-8 px-4 leading-relaxed tracking-tight">Are you sure you want to delete <span class="text-white font-bold">{{ selectedUser?.name }}</span>? All financial history will be lost.</p>
        <div class="flex flex-col gap-3">
          <button @click="confirmDelete" class="w-full h-14 bg-rose-600 hover:bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg active:scale-95 transition-all">Permanently Delete</button>
          <button @click="isDeleteModalOpen = false" class="w-full h-14 bg-white/5 text-slate-400 rounded-2xl font-black text-xs uppercase tracking-widest transition-all">Keep Account</button>
        </div>
      </div>
    </div>

    <div v-if="isQRModalOpen" class="fixed inset-0 z-[120] flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-[#080a0f]/95 backdrop-blur-xl" @click="isQRModalOpen = false"></div>
      <div class="relative bg-[#11141b] border border-white/10 w-full max-w-xs rounded-[3rem] p-10 text-center shadow-2xl animate-in zoom-in duration-300">
        <h3 class="text-xl font-black uppercase italic mb-6 leading-none text-white">System Identity</h3>
        <div class="bg-white p-4 rounded-3xl mb-6 mx-auto w-48 h-48 flex items-center justify-center border-8 border-emerald-500/10">
          <img :src="`https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${selectedUser?.qr_id}`" class="w-full h-full" />
        </div>
        <p class="font-black text-emerald-500 text-lg mb-1 tracking-tighter italic leading-none">{{ selectedUser?.qr_id }}</p>
        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">{{ selectedUser?.name }}</p>
      </div>
    </div>

  </div>
</template>


<style scoped>
@media (max-width: 768px) { .lg\:flex { display: none !important; } }
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>