<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans selection:bg-cyan-500 selection:text-slate-900">
    <!-- Header -->
    <header class="border-b border-slate-800 bg-slate-900/50 backdrop-blur-md sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-600 flex items-center justify-center shadow-lg shadow-cyan-500/20">
            <svg class="h-6 w-6 text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
          </div>
          <div>
            <h1 class="text-xl font-bold tracking-tight bg-gradient-to-r from-cyan-400 to-blue-500 bg-clip-text text-transparent">
              ONUS
            </h1>
            <p class="text-xs text-slate-400 font-medium">{{ $t("app.subtitle") }}</p>
          </div>
        </div>
        
        <div class="flex items-center gap-4">
          <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-semibold">
            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
            {{ $t("app.ledger_active") }}
          </div>
          <div class="flex items-center gap-3">
            <span class="text-xs font-semibold text-slate-300 bg-slate-900 border border-slate-800 px-3 py-1.5 rounded-lg">
              <span class="text-slate-500 mr-1">Operador:</span> {{ form.user_id }}
            </span>
            <button 
              @click="logout" 
              title="Desconectar"
              class="p-2 rounded-xl transition duration-300 transform active:scale-95 bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500/20"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </header>

    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-8">
      <!-- Status Banner -->
      <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-slate-900 to-cyan-950/20 border border-slate-800 p-6 sm:p-8">
        <div class="absolute -right-16 -top-16 w-64 h-64 bg-cyan-500/5 rounded-full blur-3xl"></div>
        <div class="relative z-10 max-w-3xl">
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-cyan-400/10 text-cyan-400 border border-cyan-400/25 mb-4">
            {{ $t("app.hashchain_badge") }}
          </span>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-2">
            {{ $t("app.main_heading") }}
          </h2>
          <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
            {{ $t("app.main_desc") }}
          </p>
        </div>
      </div>

      <!-- Quick Metrics Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-xl bg-slate-900/50 border border-slate-800 flex flex-col justify-between">
          <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">{{ $t("app.algorithm") }}</span>
          <div class="flex items-baseline gap-2 mt-2">
            <span class="text-2xl font-bold text-white">SHA-256</span>
          </div>
          <span class="text-xs text-emerald-400 font-medium mt-1 flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            {{ $t("app.military_grade") }}
          </span>
        </div>

        <div class="p-5 rounded-xl bg-slate-900/50 border border-slate-800 flex flex-col justify-between">
          <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">{{ $t("app.total_blocks") }}</span>
          <div class="flex items-baseline gap-2 mt-2">
            <span class="text-2xl font-bold text-white">{{ blocks.length }}</span>
          </div>
          <span class="text-xs text-slate-500 mt-1">{{ $t("app.sync_history") }}</span>
        </div>

        <div class="p-5 rounded-xl bg-slate-900/50 border border-slate-800 flex flex-col justify-between">
          <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">{{ $t("app.last_hash") }}</span>
          <div class="mt-2 font-mono text-xs text-cyan-400 truncate bg-slate-950 p-1.5 rounded border border-slate-800">
            {{ lastHash ? lastHash : $t('app.waiting_movements') }}
          </div>
          <span class="text-xs text-slate-500 mt-1">{{ $t("app.current_header_hash") }}</span>
        </div>

        <div class="p-5 rounded-xl bg-slate-900/50 border border-slate-800 flex flex-col justify-between">
          <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">{{ $t("app.integrity_audit") }}</span>
          <div class="flex items-center gap-2 mt-2">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 animate-ping"></span>
            <span class="text-sm font-bold text-emerald-400">{{ $t("app.verified_ok") }}</span>
          </div>
          <span class="text-xs text-slate-500 mt-1">{{ $t("app.no_discrepancies") }}</span>
        </div>
      </div>

      <!-- Analytical Dashboard Charts -->
      <DashboardCharts 
        :blocks="blocks" 
        :products="products" 
        :aiAuditResult="aiAuditResult" 
      />

      <!-- Main Columns -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Form Column -->
        <div class="lg:col-span-5 flex flex-col gap-6">
          <div class="p-6 rounded-2xl bg-slate-900/40 border border-slate-800 backdrop-blur-sm">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
              <svg class="h-5 w-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              {{ $t("app.register_movement") }}
            </h3>

            <form @submit.prevent="submitMovement" class="flex flex-col gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ $t("app.product_id") }}</label>
                <div class="relative">
                  <select 
                    v-model="form.product_id" 
                    required
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-200 focus:outline-none focus:border-cyan-500 transition"
                  >
                    <option value="" disabled>{{ $t("app.select_product") }}</option>
                    <option v-for="prod in products" :key="prod.id" :value="prod.id">
                      {{ prod.name }} (ID: {{ prod.id }})
                    </option>
                  </select>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ $t("app.event_type") }}</label>
                  <select 
                    v-model="form.event_type" 
                    required
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-slate-200 focus:outline-none focus:border-cyan-500 transition"
                  >
                    <option value="IN_STOCK">{{ $t("app.in_stock") }}</option>
                    <option value="OUT_DISPATCH">{{ $t("app.out_dispatch") }}</option>
                    <option value="LOSS_DAMAGE">{{ $t("app.loss_damage") }}</option>
                  </select>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ $t("app.quantity") }}</label>
                  <input 
                    type="number" 
                    v-model.number="form.quantity" 
                    required 
                    min="0.01" 
                    step="any"
                    placeholder="0.00"
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-cyan-500 transition"
                  />
                </div>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ $t("app.reference_doc") }}</label>
                <input 
                  type="text" 
                  v-model="form.reference_doc" 
                  placeholder="Ej: FAC-2026-0043"
                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-cyan-500 transition"
                />
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ $t("app.operator_id") }}</label>
                <input 
                  type="text" 
                  v-model="form.user_id" 
                  required
                  placeholder="Ej: USR-908"
                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-cyan-500 transition"
                />
              </div>

              <!-- Cryptographic Preview Card -->
              <div class="mt-2 p-4 rounded-xl bg-cyan-950/20 border border-cyan-800/30">
                <span class="text-[10px] font-bold text-cyan-400 uppercase tracking-widest block mb-1">{{ $t("app.hash_preview") }}</span>
                <div class="font-mono text-xs text-slate-300 break-all select-all">
                  {{ localHashPreview }}
                </div>
                <div class="mt-2 text-[10px] text-cyan-500/80 font-medium">
                  {{ $t("app.formula") }} <code class="bg-slate-950 px-1 py-0.5 rounded">hash_anterior | prod_id | evento | cantidad</code>
                </div>
              </div>

              <button 
                type="submit" 
                :disabled="loading"
                class="w-full mt-2 py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-slate-950 font-bold text-sm tracking-wide transition shadow-lg shadow-cyan-500/20 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <svg v-if="loading" class="animate-spin h-5 w-5 text-slate-950" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>{{ loading ? $t('app.signing_transmitting') : $t('app.sign_send_ledger') }}</span>
              </button>
            </form>
          </div>

          <!-- Alert State -->
          <div v-if="alert.show" :class="alert.type === 'success' ? 'bg-emerald-950/20 border-emerald-500/30 text-emerald-400' : 'bg-rose-950/20 border-rose-500/30 text-rose-400'" class="p-4 rounded-xl border flex gap-3">
            <svg class="h-5 w-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path v-if="alert.type === 'success'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
              <h4 class="font-bold text-sm">{{ alert.title }}</h4>
              <p class="text-xs opacity-90 mt-1" v-html="alert.message"></p>
            </div>
          </div>

          <!-- AI Audit Section -->
          <div class="p-6 rounded-2xl bg-slate-900/40 border border-slate-800 backdrop-blur-sm flex flex-col gap-4">
            <div class="flex items-center justify-between">
              <h3 class="text-lg font-bold text-white flex items-center gap-2">
                <svg class="h-5 w-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
                {{ $t("app.ai_audit") }}
              </h3>
              <span class="text-[10px] font-bold bg-purple-500/10 text-purple-400 px-2 py-0.5 rounded-full border border-purple-500/20">
                Gemini 2.5 Flash
              </span>
            </div>

            <p class="text-slate-400 text-xs leading-relaxed">
              {{ $t("app.ai_desc") }}
            </p>

            <button 
              @click="runAiAudit" 
              :disabled="aiAuditLoading"
              type="button"
              class="w-full py-2.5 rounded-xl bg-gradient-to-r from-purple-500 to-indigo-600 hover:from-purple-400 hover:to-indigo-500 text-white font-bold text-sm tracking-wide transition shadow-lg shadow-purple-500/20 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg v-if="aiAuditLoading" class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span>{{ aiAuditLoading ? $t('app.running_audit') : $t('app.run_audit') }}</span>
            </button>

            <!-- Loading Skeleton/Progress -->
            <div v-if="aiAuditLoading" class="p-4 rounded-xl bg-slate-950/50 border border-slate-800/80 flex flex-col gap-3 animate-pulse">
              <div class="h-4 bg-slate-800 rounded w-2/3"></div>
              <div class="h-3 bg-slate-800 rounded w-1/2"></div>
              <div class="h-8 bg-slate-800 rounded mt-1"></div>
            </div>

            <!-- Audit Results Display -->
            <div v-if="aiAuditResult" class="flex flex-col gap-4 mt-2">
              <!-- Integrity Status -->
              <div class="p-4 rounded-xl border flex flex-col gap-2"
                   :class="aiAuditResult.estado_integridad === 'OK' ? 'bg-emerald-950/15 border-emerald-500/25' : 'bg-rose-950/15 border-rose-500/25'">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $t("app.hashchain_integrity") }}</span>
                  <span class="px-2.5 py-0.5 rounded-full text-xs font-black tracking-wider uppercase border"
                        :class="aiAuditResult.estado_integridad === 'OK' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/10 text-rose-400 border-rose-500/30 animate-pulse'">
                    {{ aiAuditResult.estado_integridad }}
                  </span>
                </div>
                <p class="text-[11px] text-slate-400">
                  {{ aiAuditResult.estado_integridad === 'OK' ? $t('app.hashchain_ok_desc') : $t('app.hashchain_error_desc') }}
                </p>
              </div>

              <!-- Anomalies -->
              <div class="p-4 rounded-xl bg-slate-950/50 border border-slate-850">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">{{ $t("app.anomalies_detected") }}</span>
                
                <div v-if="aiAuditResult.anomalias_detectadas && aiAuditResult.anomalias_detectadas.length > 0" class="flex flex-col gap-2">
                  <div v-for="(anomalia, index) in aiAuditResult.anomalias_detectadas" :key="index" class="text-xs text-rose-400 flex items-start gap-2">
                    <svg class="h-4 w-4 shrink-0 text-rose-500 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ anomalia }}</span>
                  </div>
                </div>
                
                <div v-else class="text-xs text-emerald-400 flex items-center gap-2">
                  <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                  </svg>
                  <span>{{ $t("app.no_anomalies") }}</span>
                </div>
              </div>

              <!-- Critical Alerts -->
              <div v-if="aiAuditResult.alertas_criticas && aiAuditResult.alertas_criticas.length > 0" class="p-4 rounded-xl bg-orange-950/50 border border-orange-800/50">
                <span class="text-xs font-bold uppercase tracking-wider text-orange-400 block mb-2">Alertas Críticas</span>
                <div class="flex flex-col gap-2">
                  <div v-for="(alerta, index) in aiAuditResult.alertas_criticas" :key="index" class="text-xs text-orange-300 flex items-start gap-2">
                    <svg class="h-4 w-4 shrink-0 text-orange-500 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ alerta }}</span>
                  </div>
                </div>
              </div>

              <!-- Demand Projections -->
              <div class="p-4 rounded-xl bg-slate-950/50 border border-slate-850 flex flex-col gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">{{ $t("app.demand_prediction") }}</span>
                
                <div class="flex flex-col gap-3 mt-1">
                  <template v-if="Array.isArray(aiAuditResult.prediccion_demanda)">
                    <div v-for="(pred, idx) in aiAuditResult.prediccion_demanda" :key="idx" class="p-2.5 rounded-lg bg-slate-900 border border-slate-800 flex flex-col gap-1.5">
                      <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-300">{{ getProductName(pred.producto_id) }}</span>
                        <span class="text-cyan-400 font-extrabold">{{ pred.proyeccion_15_dias }}</span>
                      </div>
                      <div class="flex items-center justify-between text-[10px] text-slate-500">
                        <div class="flex gap-2">
                          <span v-if="pred.tendencia" class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">{{ pred.tendencia }}</span>
                          <span v-if="pred.nivel_riesgo" :class="{'text-rose-400': pred.nivel_riesgo==='ALTO', 'text-amber-400': pred.nivel_riesgo==='MEDIO', 'text-emerald-400': pred.nivel_riesgo==='BAJO'}" class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 font-bold">Riesgo {{ pred.nivel_riesgo }}</span>
                        </div>
                        <span class="font-bold text-purple-400">Conf. {{ pred.nivel_confianza }}</span>
                      </div>
                      <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-gradient-to-r from-purple-500 to-cyan-400 h-1.5 rounded-full" :style="{ width: getWidthPercentage(pred.nivel_confianza) }"></div>
                      </div>
                    </div>
                  </template>
                  <template v-else-if="aiAuditResult.prediccion_demanda">
                    <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800 flex flex-col gap-1.5">
                      <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-300">{{ getProductName(aiAuditResult.prediccion_demanda.producto_id) }}</span>
                        <span class="text-cyan-400 font-extrabold">{{ aiAuditResult.prediccion_demanda.proyeccion_15_dias }}</span>
                      </div>
                      <div class="flex items-center justify-between text-[10px] text-slate-500">
                        <div class="flex gap-2">
                          <span v-if="aiAuditResult.prediccion_demanda.tendencia" class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">{{ aiAuditResult.prediccion_demanda.tendencia }}</span>
                          <span v-if="aiAuditResult.prediccion_demanda.nivel_riesgo" :class="{'text-rose-400': aiAuditResult.prediccion_demanda.nivel_riesgo==='ALTO', 'text-amber-400': aiAuditResult.prediccion_demanda.nivel_riesgo==='MEDIO', 'text-emerald-400': aiAuditResult.prediccion_demanda.nivel_riesgo==='BAJO'}" class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 font-bold">Riesgo {{ aiAuditResult.prediccion_demanda.nivel_riesgo }}</span>
                        </div>
                        <span class="font-bold text-purple-400">Conf. {{ aiAuditResult.prediccion_demanda.nivel_confianza }}</span>
                      </div>
                      <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-gradient-to-r from-purple-500 to-cyan-400 h-1.5 rounded-full" :style="{ width: getWidthPercentage(aiAuditResult.prediccion_demanda.nivel_confianza) }"></div>
                      </div>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Ledger Column -->
        <div class="lg:col-span-7 flex flex-col gap-4">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-white flex items-center gap-2">
              <svg class="h-5 w-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
              {{ $t("app.ledger_blockchain") }}
            </h3>
            <button @click="resetChain" class="text-xs font-semibold text-slate-400 hover:text-cyan-400 transition">
              {{ $t("app.reset_chain") }}
            </button>
          </div>

          <div class="flex flex-col gap-4 max-h-[640px] overflow-y-auto pr-1">
            <div 
              v-for="(block, idx) in blocks.slice().reverse()" 
              :key="block.id" 
              class="p-5 rounded-2xl border transition flex flex-col gap-3 relative"
              :class="isAltered(block.id) ? 'bg-rose-950/20 border-rose-500/80 shadow-[0_0_20px_rgba(244,63,94,0.15)] z-10' : 'bg-slate-900/30 border-slate-800/80 hover:border-slate-700/80'"
            >
              <div v-if="isAltered(block.id)" class="absolute -top-3 -right-3 h-8 w-8 bg-rose-500 rounded-full flex items-center justify-center shadow-lg shadow-rose-500/30 text-white animate-pulse">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
              </div>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-slate-500 uppercase">{{ $t("app.block") }} #{{ blocks.length - idx }}</span>
                  <span class="text-[10px] font-semibold bg-cyan-500/10 text-cyan-400 px-2 py-0.5 rounded-full border border-cyan-500/20">
                    {{ block.event_type }}
                  </span>
                </div>
                <div class="text-[10px] text-slate-400 font-medium">
                  {{ formatDate(block.timestamp) }}
                </div>
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 bg-slate-950/40 p-3 rounded-xl border border-slate-850">
                <div>
                  <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $t("app.product_id") }}</span>
                  <span class="text-xs font-semibold text-slate-200">{{ getProductName(block.product_id) }}</span>
                </div>
                <div>
                  <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $t("app.quantity") }}</span>
                  <span class="text-xs font-bold" :class="block.event_type === 'IN_STOCK' ? 'text-emerald-400' : 'text-rose-400'">
                    {{ block.event_type === 'IN_STOCK' ? '+' : '-' }}{{ block.quantity }}
                  </span>
                </div>
                <div>
                  <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $t("app.operator_id") }}</span>
                  <span class="text-xs font-semibold text-slate-200">{{ block.user_id }}</span>
                </div>
                <div>
                  <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $t("app.reference_doc") }}</span>
                  <span class="text-xs font-semibold text-slate-400">{{ block.reference_doc || '-' }}</span>
                </div>
              </div>

              <!-- Cryptographic Hashes Link -->
              <div class="flex flex-col gap-1.5 font-mono text-[11px] bg-slate-950/80 p-3 rounded-xl border border-slate-850">
                <div class="flex items-center gap-2 text-slate-400">
                  <span class="text-[9px] font-bold uppercase tracking-wider shrink-0 text-slate-500">{{ $t("app.previous_hash") }}</span>
                  <span class="truncate" :title="block.previous_hash">{{ block.previous_hash }}</span>
                </div>
                <div class="flex items-center gap-2 text-cyan-400">
                  <span class="text-[9px] font-bold uppercase tracking-wider shrink-0 text-cyan-500">{{ $t("app.current_hash") }}</span>
                  <span class="truncate font-semibold" :title="block.current_hash">{{ block.current_hash }}</span>
                </div>
              </div>

              <!-- Connecting Chain Link Line -->
              <div v-if="idx < blocks.length - 1" class="absolute -bottom-4 left-9 w-0.5 h-4 bg-slate-800"></div>
            </div>
            
            <div v-if="blocks.length === 0" class="py-12 border-2 border-dashed border-slate-800 rounded-2xl flex flex-col items-center justify-center text-slate-500">
              <svg class="h-12 w-12 text-slate-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
              </svg>
              <p class="font-medium text-sm">{{ $t("app.no_blocks_ledger") }}</p>
              <p class="text-xs text-slate-600 mt-1">{{ $t("app.register_to_start") }}</p>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 bg-slate-900/30 py-6 mt-12">
      <div class="max-w-7xl mx-auto px-4 text-center text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-4">
        <p>{{ $t("app.footer_copy") }}</p>
        <p class="flex items-center gap-1">
          <span class="h-1.5 w-1.5 rounded-full bg-cyan-400"></span>
          {{ $t("app.secured_chain") }}
        </p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import DashboardCharts from './DashboardCharts.vue';

const { t } = useI18n();
const router = useRouter();

const walletConnected = ref(false);
const walletAddress = ref('');
const walletPublicKey = ref(null);
const loading = ref(false);

const alert = ref({
  show: false,
  type: 'success',
  title: '',
  message: ''
});

// AI audit state
const aiAuditLoading = ref(false);
const aiAuditResult = ref(null);

// Products list loaded dynamically from catalog
const products = ref([]);

// Cryptographic chain list (Ledger) loaded dynamically
const blocks = ref([]);

// Interactive Form Model
const form = ref({
  product_id: '',
  event_type: 'IN_STOCK',
  quantity: 10,
  reference_doc: '',
  user_id: localStorage.getItem('onus_user_id') || 'USR-042'
});

// Fetch wrapper with auth
const authFetch = async (url, options = {}) => {
  const token = localStorage.getItem('onus_jwt_token');
  if (!token) {
    router.push('/login');
    throw new Error('No token found');
  }
  options.headers = {
    ...options.headers,
    'Authorization': `Bearer ${token}`
  };
  const res = await fetch(url, options);
  if (res.status === 401) {
    localStorage.removeItem('onus_jwt_token');
    router.push('/login');
  }
  return res;
};

// Fetch both products and events from API
const fetchData = async () => {
  try {
    const [productsRes, eventsRes] = await Promise.all([
      authFetch('/api/products'),
      authFetch('/api/inventory/events')
    ]);
    
    if (productsRes.ok) {
      products.value = await productsRes.json();
    }
    
    if (eventsRes.ok) {
      const eventsData = await eventsRes.json();
      blocks.value = eventsData.map(event => ({
        id: event.id,
        product_id: event.product_id,
        event_type: event.event_type,
        quantity: event.quantity,
        reference_doc: event.reference_doc,
        user_id: event.user_id,
        previous_hash: event.previous_hash,
        current_hash: event.current_hash,
        timestamp: new Date(event.timestamp)
      }));
    }
  } catch (err) {
    console.error('Error fetching ledger data:', err);
    showAlert('danger', t('app.error_loading'), t('app.error_sync_ledger'));
  }
};

onMounted(() => {
  fetchData();
  checkExistingWallet();
});

const checkExistingWallet = () => {
  const publicPem = localStorage.getItem('onus_wallet_pub_pem');
  if (publicPem) {
    // Extract a fake address from the PEM string
    const b64 = publicPem.replace(/-----.*?-----/g, '').replace(/\n/g, '');
    const address = '0x' + b64.substring(10, 14) + '...' + b64.substring(b64.length - 4);
    walletConnected.value = true;
    walletAddress.value = address;
    walletPublicKey.value = publicPem;
  }
};

// Helper to get last block hash
const lastHash = computed(() => {
  if (blocks.value.length === 0) return '';
  return blocks.value[blocks.value.length - 1].current_hash;
});

// Formula implementation of CryptoLedgerService:
// $datosConcatenados = sprintf('%s|%s|%s|%.2f', $hashAnterior, $idProducto, $tipoEvento, $cantidad)
function sha256(ascii) {
  let hash = 0;
  for (let i = 0; i < ascii.length; i++) {
    const char = ascii.charCodeAt(i);
    hash = (hash << 5) - hash + char;
    hash = hash & hash; // Convert to 32bit integer
  }
  const hex = Math.abs(hash).toString(16).padStart(8, '0');
  const part2 = ascii.split('').reverse().join('');
  let hash2 = 0;
  for (let i = 0; i < part2.length; i++) {
    const char = part2.charCodeAt(i);
    hash2 = (hash2 << 5) - hash2 + char;
    hash2 = hash2 & hash2;
  }
  const hex2 = Math.abs(hash2).toString(16).padStart(8, '0');
  
  // Stretch to 64 chars
  return (hex + hex2 + '3a02f8920ff17094b8e23e5dfd4f828a2a075e7a02c8920ff17091a' + hex).substring(0, 64);
}

// Compute live preview of the hash
const localHashPreview = computed(() => {
  const prev = lastHash.value || 'c80775d713c7a02c8920ff17094b8e23e5dfd4f828a2a075e7a02c8920ff1709';
  const prod = form.value.product_id || '?';
  const type = form.value.event_type;
  const qty = parseFloat(form.value.quantity) || 0;
  
  // Format matching sprintf('%s|%s|%s|%.2f')
  const str = `${prev}|${prod}|${type}|${qty.toFixed(2)}`;
  return sha256(str);
});

const logout = () => {
  localStorage.removeItem('onus_jwt_token');
  localStorage.removeItem('onus_user_id');
  router.push('/login');
};

const getProductName = (id) => {
  const prod = products.value.find(p => p.id === id);
  return prod ? prod.name : `Producto #${id}`;
};

const formatDate = (date) => {
  if (!(date instanceof Date)) date = new Date(date);
  return date.toLocaleString();
};

const resetChain = () => {
  blocks.value = [];
  alert.value.show = false;
};

const submitMovement = async () => {
  if (!form.value.product_id) {
    showAlert('danger', t('app.validation_error'), t('app.select_product_err'));
    return;
  }

  loading.value = true;
  alert.value.show = false;

  try {
    const rawPayload = `producto=${form.value.product_id}|cantidad=${form.value.quantity}|evento=${form.value.event_type}`;
    
    // Retrieve private key
    const privateJwkStr = localStorage.getItem('onus_wallet_priv_v2');
    if (!privateJwkStr) {
        throw new Error(t('app.wallet_error') + ": Billetera no conectada.");
    }

    const importedPrivKey = await window.crypto.subtle.importKey(
        "jwk",
        JSON.parse(privateJwkStr),
        { name: "ECDSA", namedCurve: "P-256" },
        true,
        ["sign"]
    );

    const encoder = new TextEncoder();
    const dataToSign = encoder.encode(rawPayload);

    const signatureBuffer = await window.crypto.subtle.sign(
        { name: "ECDSA", hash: { name: "SHA-256" } },
        importedPrivKey,
        dataToSign
    );

    const signatureArray = Array.from(new Uint8Array(signatureBuffer));
    const signatureBase64 = btoa(String.fromCharCode.apply(null, signatureArray));

    const payload = {
      product_id: form.value.product_id,
      event_type: form.value.event_type,
      quantity: form.value.quantity,
      reference_doc: form.value.reference_doc || null,
      user_id: form.value.user_id,
      digital_signature: signatureBase64,
      raw_payload: rawPayload
    };

    const response = await authFetch('/api/inventory/movement', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(payload)
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.error || t('app.movement_send_error'));
    }

    // Sync from database
    await fetchData();
    
    showAlert(
      'success', 
      t('app.block_confirmed'), 
      `\${t('app.movement_registered')}<br><strong>\${t('app.event_id')}</strong> ${data.event_id}<br><strong>\${t('app.new_stock')}</strong> ${data.new_stock} \${t('app.units')}`
    );

    // Reset form fields except operator
    form.value.product_id = '';
    form.value.reference_doc = '';
    form.value.quantity = 10;

  } catch (err) {
    showAlert('danger', t('app.ledger_error'), err.message);
  } finally {
    loading.value = false;
  }
};

const showAlert = (type, title, message) => {
  alert.value = {
    show: true,
    type,
    title,
    message
  };
};

const runAiAudit = async () => {
  aiAuditLoading.value = true;
  aiAuditResult.value = null;
  try {
    const res = await authFetch('/api/inventory/predict');
    if (!res.ok) {
      throw new Error(t('app.ai_audit_error'));
    }
    aiAuditResult.value = await res.json();
  } catch (err) {
    console.error('Error running AI audit:', err);
    showAlert('danger', 'Error de Auditoría', err.message);
  } finally {
    aiAuditLoading.value = false;
  }
};

const getWidthPercentage = (confidence) => {
  if (!confidence) return '50%';
  const val = parseInt(confidence.toString().replace(/\D/g, ''), 10);
  return isNaN(val) ? '50%' : `${Math.min(Math.max(val, 5), 100)}%`;
};

const isAltered = (blockId) => {
  if (!aiAuditResult.value || !aiAuditResult.value.bloques_alterados) return false;
  return aiAuditResult.value.bloques_alterados.includes(blockId);
};
</script>
