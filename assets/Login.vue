<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans selection:bg-cyan-500 selection:text-slate-900 justify-center items-center p-4">
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="absolute -top-1/2 -left-1/2 w-full h-full bg-cyan-500/5 rounded-full blur-[120px]"></div>
      <div class="absolute -bottom-1/2 -right-1/2 w-full h-full bg-emerald-500/5 rounded-full blur-[120px]"></div>
    </div>

    <div class="w-full max-w-md relative z-10">
      <!-- Logo -->
      <div class="flex flex-col items-center gap-4 mb-8">
        <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-600 flex items-center justify-center shadow-lg shadow-cyan-500/20">
          <svg class="h-8 w-8 text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
        </div>
        <div class="text-center">
          <h1 class="text-3xl font-bold tracking-tight bg-gradient-to-r from-cyan-400 to-blue-500 bg-clip-text text-transparent">ONUS</h1>
          <p class="text-sm text-slate-400 font-medium">Sistema Logístico Ledger Web3</p>
        </div>
      </div>

      <!-- Login Card -->
      <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800 backdrop-blur-md shadow-2xl flex flex-col gap-6">
        <div>
          <h2 class="text-xl font-bold text-white mb-1">Acceso Seguro</h2>
          <p class="text-xs text-slate-400">Verifica tu identidad criptográfica (ECDSA).</p>
        </div>

        <form @submit.prevent="handleAuth" class="flex flex-col gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">ID de Operador</label>
            <input 
              type="text" 
              v-model="userId" 
              required
              placeholder="Ej: USR-042"
              class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 transition"
            />
          </div>

          <div v-if="alert.show" :class="alert.type === 'success' ? 'bg-emerald-950/20 border-emerald-500/30 text-emerald-400' : 'bg-rose-950/20 border-rose-500/30 text-rose-400'" class="p-3 rounded-lg border flex gap-3 text-xs">
            {{ alert.message }}
          </div>

          <button 
            type="submit" 
            :disabled="loading"
            class="w-full mt-2 py-3.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-slate-950 font-bold text-sm tracking-wide transition shadow-lg shadow-cyan-500/20 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <svg v-if="loading" class="animate-spin h-5 w-5 text-slate-950" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <svg v-else class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <span>{{ loading ? 'Verificando firma...' : 'Conectar y Autenticar' }}</span>
          </button>
        </form>
      </div>
      
      <div class="mt-8 text-center text-xs text-slate-500 flex items-center justify-center gap-2">
        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
        Conexión cifrada de extremo a extremo
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
const userId = ref('');
const loading = ref(false);
const alert = ref({ show: false, type: '', message: '' });

const showAlert = (type, message) => {
  alert.value = { show: true, type, message };
};

const handleAuth = async () => {
  if (!userId.value) return;
  
  loading.value = true;
  alert.value.show = false;
  
  try {
    let privateJwkStr = localStorage.getItem('onus_wallet_priv_v2');
    let publicPem = localStorage.getItem('onus_wallet_pub_pem');
    
    // REGISTRATION FLOW
    if (!privateJwkStr || !publicPem) {
      const keyPair = await window.crypto.subtle.generateKey(
        { name: "ECDSA", namedCurve: "P-256" },
        true,
        ["sign", "verify"]
      );
      
      const exportedPriv = await window.crypto.subtle.exportKey("jwk", keyPair.privateKey);
      privateJwkStr = JSON.stringify(exportedPriv);
      
      const exportedPubSpki = await window.crypto.subtle.exportKey("spki", keyPair.publicKey);
      const spkiArray = Array.from(new Uint8Array(exportedPubSpki));
      const spkiB64 = btoa(String.fromCharCode.apply(null, spkiArray));
      publicPem = `-----BEGIN PUBLIC KEY-----\n${spkiB64.match(/.{1,64}/g).join('\n')}\n-----END PUBLIC KEY-----`;
      
      localStorage.setItem('onus_wallet_priv_v2', privateJwkStr);
      localStorage.setItem('onus_wallet_pub_pem', publicPem);
      
      // Send connect request
      const connectRes = await fetch('/api/wallet/connect', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId.value, public_key: publicPem })
      });
      
      const connectData = await connectRes.json();
      if (!connectRes.ok) throw new Error(connectData.error || 'Error al registrar billetera');
      
      localStorage.setItem('onus_jwt_token', connectData.token);
      localStorage.setItem('onus_user_id', userId.value);
      router.push('/');
      return;
    }

    // LOGIN FLOW
    const importedPrivKey = await window.crypto.subtle.importKey(
        "jwk",
        JSON.parse(privateJwkStr),
        { name: "ECDSA", namedCurve: "P-256" },
        true,
        ["sign"]
    );

    const challenge = 'ONUS_LOGIN_' + userId.value;
    const encoder = new TextEncoder();
    const signatureBuffer = await window.crypto.subtle.sign(
        { name: "ECDSA", hash: { name: "SHA-256" } },
        importedPrivKey,
        encoder.encode(challenge)
    );

    const signatureBase64 = btoa(String.fromCharCode.apply(null, Array.from(new Uint8Array(signatureBuffer))));

    const loginRes = await fetch('/api/wallet/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: userId.value, signature: signatureBase64 })
    });

    const loginData = await loginRes.json();
    
    // Si el usuario no existe pero tenemos llaves, lo registramos con estas llaves
    if (loginRes.status === 404) {
      const connectRes = await fetch('/api/wallet/connect', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId.value, public_key: publicPem })
      });
      
      const connectData = await connectRes.json();
      if (!connectRes.ok) throw new Error(connectData.error || 'Error al registrar billetera');
      
      localStorage.setItem('onus_jwt_token', connectData.token);
      router.push('/');
      return;
    }

    if (!loginRes.ok) throw new Error(loginData.error || 'Autenticación fallida');

    localStorage.setItem('onus_jwt_token', loginData.token);
    localStorage.setItem('onus_user_id', userId.value);
    router.push('/');
    
  } catch (error) {
    console.error(error);
    showAlert('danger', error.message);
  } finally {
    loading.value = false;
  }
};
</script>
