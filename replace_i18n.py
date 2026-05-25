import re

with open('assets/App.vue', 'r') as f:
    content = f.read()

replacements = {
    # Template texts
    '>ONUS<': '>{{ $t("app.title") }}<',
    'Sistema Logístico Ledger Web3': '{{ $t("app.subtitle") }}',
    'Ledger Activo & Verificado': '{{ $t("app.ledger_active") }}',
    "'Conectar Billetera'": "$t('app.connect_wallet')",
    'Web3 Hashchain': '{{ $t("app.hashchain_badge") }}',
    'Trazabilidad Criptográfica Inmutable de Inventario': '{{ $t("app.main_heading") }}',
    'Cada movimiento de stock genera un bloque eslabonado mediante algoritmos SHA-256. \n            Cualquier alteración en el historial invalida la cadena de bloques, garantizando auditorías infalibles y transparentes.': '{{ $t("app.main_desc") }}',
    '>Algoritmo<': '>{{ $t("app.algorithm") }}<',
    'Grado Militar / Seguro': '{{ $t("app.military_grade") }}',
    '>Total Bloques Ledger<': '>{{ $t("app.total_blocks") }}<',
    'Historial sincronizado': '{{ $t("app.sync_history") }}',
    '>Último Hash<': '>{{ $t("app.last_hash") }}<',
    "'Esperando movimientos...'": "$t('app.waiting_movements')",
    'Hash de cabecera actual': '{{ $t("app.current_header_hash") }}',
    '>Auditoría de Integridad<': '>{{ $t("app.integrity_audit") }}<',
    '>Verificada (100% OK)<': '>{{ $t("app.verified_ok") }}<',
    'Sin discrepancias detectadas': '{{ $t("app.no_discrepancies") }}',
    'Registrar Movimiento': '{{ $t("app.register_movement") }}',
    '>Producto (ID)<': '>{{ $t("app.product_id") }}<',
    '>Selecciona un producto<': '>{{ $t("app.select_product") }}<',
    '>Tipo de Evento<': '>{{ $t("app.event_type") }}<',
    '>Entrada (IN)<': '>{{ $t("app.in_stock") }}<',
    '>Despacho (OUT)<': '>{{ $t("app.out_dispatch") }}<',
    '>Pérdida/Daño<': '>{{ $t("app.loss_damage") }}<',
    '>Cantidad<': '>{{ $t("app.quantity") }}<',
    '>Documento de Referencia<': '>{{ $t("app.reference_doc") }}<',
    '>ID del Operador<': '>{{ $t("app.operator_id") }}<',
    'Previsualización del Hash actual': '{{ $t("app.hash_preview") }}',
    'Fórmula:': '{{ $t("app.formula") }}',
    "'Firmando y Transmitiendo...'": "$t('app.signing_transmitting')",
    "'Firmar y Enviar al Ledger'": "$t('app.sign_send_ledger')",
    'Auditoría Inteligente (IA)': '{{ $t("app.ai_audit") }}',
    'Analiza en tiempo real la integridad de la cadena de hashes, detecta anomalías de stock y proyecta la demanda usando Inteligencia Artificial.': '{{ $t("app.ai_desc") }}',
    "'Ejecutando Auditoría...'": "$t('app.running_audit')",
    "'Ejecutar Auditoría e IA'": "$t('app.run_audit')",
    'Integridad de Hashchain:': '{{ $t("app.hashchain_integrity") }}',
    "'La cadena criptográfica es consistente. Todos los hashes anteriores coinciden perfectamente con los bloques subsiguientes.'": "$t('app.hashchain_ok_desc')",
    "'Se han detectado posibles alteraciones en la secuencia criptográfica de bloques.'": "$t('app.hashchain_error_desc')",
    'Anomalías Detectadas:': '{{ $t("app.anomalies_detected") }}',
    'No se encontraron anomalías en los flujos de stock.': '{{ $t("app.no_anomalies") }}',
    'Predicción de Demanda (15 Días):': '{{ $t("app.demand_prediction") }}',
    '>Confianza:<': '>{{ $t("app.confidence") }}<',
    'Cadena de Bloques del Ledger': '{{ $t("app.ledger_blockchain") }}',
    'Reiniciar Cadena': '{{ $t("app.reset_chain") }}',
    '>BLOQUE #': '>{{ $t("app.block") }} #',
    '>Producto<': '>{{ $t("app.product_id") }}<',
    '>Operador<': '>{{ $t("app.operator_id") }}<',
    '>Referencia<': '>{{ $t("app.reference_doc") }}<',
    '>Hash Anterior:<': '>{{ $t("app.previous_hash") }}<',
    '>Hash Actual:<': '>{{ $t("app.current_hash") }}<',
    'No hay bloques registrados en el Ledger': '{{ $t("app.no_blocks_ledger") }}',
    'Registra un movimiento en la izquierda para comenzar la cadena.': '{{ $t("app.register_to_start") }}',
    '&copy; 2026 ONUS Logistics Inc. Validado mediante CryptoLedgerService.': '{{ $t("app.footer_copy") }}',
    'SHA-256 Chain Secured': '{{ $t("app.secured_chain") }}',
    
    # Script texts
    "'Error de Carga'": "t('app.error_loading')",
    "'No se pudieron sincronizar los datos del Ledger desde la base de datos.'": "t('app.error_sync_ledger')",
    "'Error de Validación'": "t('app.validation_error')",
    "'Por favor selecciona un producto.'": "t('app.select_product_err')",
    "'¡Bloque Confirmado!'": "t('app.block_confirmed')",
    "`Movimiento registrado en Ledger con éxito.<br><strong>ID Evento:</strong> ${data.event_id}<br><strong>Nuevo Stock:</strong> ${data.new_stock} unidades.`": "`\\${t('app.movement_registered')}<br><strong>\\${t('app.event_id')}</strong> ${data.event_id}<br><strong>\\${t('app.new_stock')}</strong> ${data.new_stock} \\${t('app.units')}`",
    "'Error de Ledger'": "t('app.ledger_error')",
    "'Billetera Conectada'": "t('app.wallet_connected')",
    "'Tu identidad ECDSA ha sido verificada y registrada en el sistema.'": "t('app.wallet_verified')",
    "'Error de Billetera'": "t('app.wallet_error')",
    "'Error al ejecutar la auditoría de IA.'": "t('app.ai_audit_error')",
}

for k, v in replacements.items():
    content = content.replace(k, v)

# Add useI18n import to script setup
if "import { useI18n } from 'vue-i18n';" not in content:
    content = content.replace("import { ref, computed, onMounted } from 'vue';", "import { ref, computed, onMounted } from 'vue';\nimport { useI18n } from 'vue-i18n';")
    content = content.replace("const walletConnected = ref(false);", "const { t } = useI18n();\n\nconst walletConnected = ref(false);")

with open('assets/App.vue', 'w') as f:
    f.write(content)

