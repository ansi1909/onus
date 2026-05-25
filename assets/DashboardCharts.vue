<template>
  <div class="flex flex-col gap-6 w-full">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Chart 1: Stock levels -->
      <div class="p-5 rounded-2xl bg-slate-900/40 border border-slate-800 backdrop-blur-sm">
        <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
          <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z" />
          </svg>
          {{ $t('app.current_stock_comparison') || 'Comparativa de Stock Actual' }}
        </h3>
        <div v-if="Object.keys(currentStock).length === 0" class="h-[280px] flex items-center justify-center text-slate-500 text-sm">
          Sin datos de stock
        </div>
        <VueApexCharts v-else type="bar" height="280" :options="stockChartOptions" :series="stockSeries" />
      </div>

      <!-- Chart 2: Ledger Activity -->
      <div class="p-5 rounded-2xl bg-slate-900/40 border border-slate-800 backdrop-blur-sm">
        <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
          <svg class="h-4 w-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
          </svg>
          {{ $t('app.ledger_activity') || 'Actividad del Ledger' }}
        </h3>
        <div v-if="blocks.length === 0" class="h-[280px] flex items-center justify-center text-slate-500 text-sm">
          Sin eventos en el Ledger
        </div>
        <VueApexCharts v-else type="area" height="280" :options="ledgerChartOptions" :series="ledgerSeries" />
      </div>
    </div>
    
    <!-- Chart 3: Demand Projection -->
    <div class="p-5 rounded-2xl bg-slate-900/40 border border-slate-800 backdrop-blur-sm" v-if="hasAiData">
        <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
          <svg class="h-4 w-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
          </svg>
          {{ $t('app.ai_demand_projection') || 'Proyecciones de Demanda IA (15 días)' }}
        </h3>
        <VueApexCharts type="line" height="280" :options="aiChartOptions" :series="aiSeries" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
  blocks: { type: Array, required: true },
  products: { type: Array, required: true },
  aiAuditResult: { type: Object, default: null }
});

const getProductName = (id) => {
  const prod = props.products.find(p => p.id === id);
  return prod ? prod.name : `Prod #${id.toString().substring(0,4)}`;
};

// --- STOCK COMPUTATION ---
const currentStock = computed(() => {
  const stockMap = {};
  props.blocks.forEach(b => {
    if (!stockMap[b.product_id]) stockMap[b.product_id] = 0;
    const qty = parseFloat(b.quantity);
    if (b.event_type === 'IN_STOCK') {
      stockMap[b.product_id] += qty;
    } else {
      stockMap[b.product_id] -= qty;
    }
  });
  return stockMap;
});

const stockSeries = computed(() => [{
  name: 'Stock Actual',
  data: Object.values(currentStock.value).map(v => Math.max(0, v))
}]);

const stockChartOptions = computed(() => ({
  chart: {
    type: 'bar',
    foreColor: '#94a3b8',
    toolbar: { show: false },
    background: 'transparent',
    animations: { enabled: true, easing: 'easeinout', speed: 800 }
  },
  theme: { mode: 'dark' },
  plotOptions: {
    bar: { borderRadius: 4, horizontal: false, columnWidth: '50%' }
  },
  colors: ['#10b981'],
  xaxis: {
    categories: Object.keys(currentStock.value).map(id => getProductName(id)),
    axisBorder: { show: false },
    axisTicks: { show: false }
  },
  grid: { borderColor: '#1e293b', strokeDashArray: 4 },
  tooltip: { theme: 'dark' },
  dataLabels: { enabled: false }
}));

// --- LEDGER ACTIVITY COMPUTATION ---
const ledgerActivity = computed(() => {
  const inData = [];
  const outData = [];
  const categories = [];

  const sortedBlocks = [...props.blocks].sort((a,b) => new Date(a.timestamp) - new Date(b.timestamp));
  const recentBlocks = sortedBlocks.slice(-20); // Last 20 events
  
  recentBlocks.forEach((b, idx) => {
     categories.push(`#${idx+1}`);
     if (b.event_type === 'IN_STOCK') {
       inData.push(b.quantity);
       outData.push(0);
     } else {
       inData.push(0);
       outData.push(b.quantity);
     }
  });

  return { inData, outData, categories };
});

const ledgerSeries = computed(() => [
  { name: 'Entradas', data: ledgerActivity.value.inData },
  { name: 'Salidas/Mermas', data: ledgerActivity.value.outData }
]);

const ledgerChartOptions = computed(() => ({
  chart: {
    type: 'area',
    foreColor: '#94a3b8',
    toolbar: { show: false },
    background: 'transparent',
    stacked: false
  },
  theme: { mode: 'dark' },
  colors: ['#06b6d4', '#f43f5e'],
  stroke: { curve: 'smooth', width: 2 },
  fill: {
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 100] }
  },
  xaxis: {
    categories: ledgerActivity.value.categories,
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: { show: false } // Hide x-axis labels to avoid clutter
  },
  grid: { borderColor: '#1e293b', strokeDashArray: 4 },
  tooltip: { theme: 'dark' },
  dataLabels: { enabled: false }
}));

// --- AI DEMAND PROJECTION ---
const hasAiData = computed(() => {
  return props.aiAuditResult && props.aiAuditResult.prediccion_demanda;
});

const aiSeries = computed(() => {
  if (!hasAiData.value) return [];
  const preds = Array.isArray(props.aiAuditResult.prediccion_demanda) 
    ? props.aiAuditResult.prediccion_demanda 
    : [props.aiAuditResult.prediccion_demanda];
    
  return [{
    name: 'Proyección 15 Días',
    data: preds.map(p => parseFloat(p.proyeccion_15_dias) || 0)
  }];
});

const aiChartOptions = computed(() => {
  if (!hasAiData.value) return {};
  const preds = Array.isArray(props.aiAuditResult.prediccion_demanda) 
    ? props.aiAuditResult.prediccion_demanda 
    : [props.aiAuditResult.prediccion_demanda];

  return {
    chart: {
      type: 'line',
      foreColor: '#94a3b8',
      toolbar: { show: false },
      background: 'transparent',
      dropShadow: { enabled: true, color: '#a855f7', top: 3, left: 2, blur: 4, opacity: 0.2 }
    },
    theme: { mode: 'dark' },
    colors: ['#a855f7'],
    stroke: { curve: 'smooth', width: 3 },
    markers: { size: 5, colors: ['#a855f7'], strokeColors: '#fff', strokeWidth: 2, hover: { size: 7 } },
    xaxis: {
      categories: preds.map(p => getProductName(p.producto_id)),
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    grid: { borderColor: '#1e293b', strokeDashArray: 4 },
    tooltip: { theme: 'dark' },
  };
});
</script>
