<script setup>
/* eslint-disable camelcase */
import { AreaChart, BarChart, DonutChart, DonutType } from 'vue-chrts'
import { useCurrency } from '../../composables/useCurrency'
import { downloadWithAuth } from '../../utils/download'

const { currency, fetchCurrency } = useCurrency()

const getTodayVe = () => new Intl.DateTimeFormat('es-VE', {
  timeZone: 'America/Caracas',
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
}).format(new Date())

const period = ref('daily')
const selectedDate = ref(getTodayVe())
const searchQuery = ref('')
const currentPage = ref(1)
const pageSize = 10

const isLoading = ref(false)
const showSettingsDialog = ref(false)
const isSavingSettings = ref(false)
const settingsSuccess = ref(null)
const accessDenied = ref(false)

const rangeLabel = ref('')

const summary = ref({
  bolivares: { label: 'Cliente Bolívares', gross: 0, profit: 0, count: 0 },
  divisas: { label: 'Cliente Divisas', gross: 0, profit: 0, count: 0 },
  cashea: { label: 'Cliente Cashea', gross: 0, profit: 0, count: 0 },
  total_gross: 0,
  total_profit: 0,
  total_count: 0,
})

const settings = ref({
  margin_bolivares: 30,
  margin_divisas: 30,
  iva_cashea: 16,
  margin_cashea: 30,
})

const salesRows = ref([])

const periodOptions = [
  { value: 'daily', label: 'Diario' },
  { value: 'weekly', label: 'Semanal' },
  { value: 'monthly', label: 'Mensual' },
  { value: 'yearly', label: 'Anual' },
]

const areaChartData = computed(() => {
  const byDate = {}

  salesRows.value.forEach(r => {
    const day = (r.date || '').split(' ')[0] || '—'
    if (!byDate[day])
      byDate[day] = { fecha: day, vendido: 0, ganancia: 0 }
    byDate[day].vendido += Number(r.gross || 0)
    byDate[day].ganancia += Number(r.profit || 0)
  })

  return Object.values(byDate).reverse()
})

const areaCategories = {
  vendido: { name: 'Total Vendido', color: '#3b82f6' },
  ganancia: { name: 'Ganancia Neta', color: '#65D01E' },
}

const areaXFormatter = i => areaChartData.value[i]?.fecha ?? ''

const barChartData = computed(() => [
  {
    tipo: 'Bolívares',
    vendido: Number(summary.value.bolivares.gross || 0),
    ganancia: Number(summary.value.bolivares.profit || 0),
  },
  {
    tipo: 'Divisas',
    vendido: Number(summary.value.divisas.gross || 0),
    ganancia: Number(summary.value.divisas.profit || 0),
  },
  {
    tipo: 'Cashea',
    vendido: Number(summary.value.cashea.gross || 0),
    ganancia: Number(summary.value.cashea.profit || 0),
  },
])

const barCategories = {
  vendido: { name: 'Total Vendido', color: '#3b82f6' },
  ganancia: { name: 'Ganancia Neta', color: '#65D01E' },
}

const xFormatter = i => barChartData.value[i]?.tipo ?? ''
const yFormatter = val => `$${Number(val).toFixed(0)}`

const donutData = computed(() => [
  Number(summary.value.bolivares.profit || 0),
  Number(summary.value.divisas.profit || 0),
  Number(summary.value.cashea.profit || 0),
])

const donutCategories = {
  bolivares: { name: 'Bolívares', color: '#7367F0' },
  divisas: { name: 'Divisas', color: '#28C76F' },
  cashea: { name: 'Cashea', color: '#FF9F43' },
}

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q)
    return salesRows.value

  return salesRows.value.filter(r =>
    String(r.id).includes(q)
    || (r.client_name || '').toLowerCase().includes(q)
    || (r.type_client_label || '').toLowerCase().includes(q),
  )
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredRows.value.length / pageSize)))

const paginatedRows = computed(() => {
  const start = (currentPage.value - 1) * pageSize

  return filteredRows.value.slice(start, start + pageSize)
})

watch(searchQuery, () => {
  currentPage.value = 1
})

const formatUsd = amount => {
  return `$ ${Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

const formatBs = amount => {
  const rate = Number(currency.effective_rate || currency.bcv_rate || 0)
  const val = Number(amount || 0) * rate

  return `Bs. ${val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

const loadSummary = async () => {
  isLoading.value = true
  accessDenied.value = false
  try {
    const resp = await $api('accounting/summary', {
      method: 'POST',
      body: {
        period: period.value,
        date: selectedDate.value,
      },
      onResponseError({ response }) {
        if (response?.status === 403)
          accessDenied.value = true
      },
    })

    summary.value = resp.summary || summary.value
    settings.value = resp.settings || settings.value
    salesRows.value = resp.sales || []
    currentPage.value = 1
    rangeLabel.value = resp.start_date === resp.end_date
      ? resp.start_date
      : `${resp.start_date} — ${resp.end_date}`
  }
  catch (error) {
    console.log(error)
  }
  finally {
    isLoading.value = false
  }
}

const saveSettings = async () => {
  isSavingSettings.value = true
  settingsSuccess.value = null
  try {
    await $api('accounting/settings', {
      method: 'POST',
      body: { ...settings.value },
    })
    settingsSuccess.value = 'Porcentajes actualizados correctamente.'
    showSettingsDialog.value = false
    await loadSummary()
  }
  catch (error) {
    console.log(error)
  }
  finally {
    isSavingSettings.value = false
  }
}

const exportPdf = () => {
  const query = `period=${encodeURIComponent(period.value)}&date=${encodeURIComponent(selectedDate.value || '')}`

  downloadWithAuth(`accounting/pdf?${query}`, `contabilidad_${period.value}.pdf`, true)
}

const exportCsv = () => {
  const query = `period=${encodeURIComponent(period.value)}&date=${encodeURIComponent(selectedDate.value || '')}`

  downloadWithAuth(`accounting/excel?${query}`, `supertronick_contabilidad_${period.value}.xlsx`, false)
}

watch([period, selectedDate], () => {
  loadSummary()
})

onMounted(async () => {
  await fetchCurrency()
  await loadSummary()
})

definePage({ meta: { permission: 'super_admin_only' } })
</script>

<template>
  <div>
    <VAlert
      v-if="accessDenied"
      color="error"
      variant="tonal"
      class="mb-4"
    >
      Solo el Super-Admin tiene acceso al módulo de Contabilidad.
    </VAlert>

    <template v-else>
      <div class="d-flex flex-wrap justify-space-between align-center gap-4 mb-6">
        <div>
          <h4 class="text-h4 mb-1">
            💰 Contabilidad y Ganancias
          </h4>
          <p class="text-body-2 text-medium-emphasis mb-0">
            Período: <strong>{{ rangeLabel || '—' }}</strong> • Tasa BCV: Bs. {{ Number(currency.effective_rate || currency.bcv_rate || 0).toFixed(2) }}
          </p>
        </div>

        <div class="d-flex flex-wrap align-center gap-3">
          <div class="d-flex flex-wrap gap-2">
            <VBtn
              v-for="opt in periodOptions"
              :key="opt.value"
              size="small"
              :color="period === opt.value ? 'primary' : 'secondary'"
              :variant="period === opt.value ? 'flat' : 'tonal'"
              @click="period = opt.value"
            >
              {{ opt.label }}
            </VBtn>
          </div>

          <AppDateTimePicker
            v-model="selectedDate"
            placeholder="Seleccionar fecha"
            density="compact"
            hide-details
            style="min-width: 150px; max-width: 170px;"
            :config="{ dateFormat: 'd/m/Y' }"
          />

          <VBtn
            color="error"
            variant="tonal"
            size="small"
            prepend-icon="ri-file-pdf-2-line"
            @click="exportPdf"
          >
            PDF
          </VBtn>

          <VBtn
            color="success"
            variant="tonal"
            size="small"
            prepend-icon="ri-file-excel-2-line"
            @click="exportCsv"
          >
            Excel
          </VBtn>

          <VBtn
            color="secondary"
            variant="tonal"
            size="small"
            prepend-icon="ri-settings-3-line"
            @click="showSettingsDialog = true"
          >
            Ajustar %
          </VBtn>
        </div>
      </div>

      <VAlert
        v-if="settingsSuccess"
        color="success"
        closable
        class="mb-4"
        @click:close="settingsSuccess = null"
      >
        {{ settingsSuccess }}
      </VAlert>

      <!-- Cards de Ganancias por Tipo de Cliente -->
      <VRow class="mb-6">
        <VCol
          cols="12"
          sm="6"
          lg="3"
        >
          <VCard class="h-100">
            <VCardText>
              <div class="d-flex justify-space-between align-center mb-2">
                <span class="text-body-2 text-medium-emphasis">Cliente Bolívares</span>
                <VAvatar
                  size="36"
                  color="primary"
                  variant="tonal"
                >
                  <VIcon icon="ri-money-dollar-box-line" />
                </VAvatar>
              </div>
              <div class="text-h5 font-weight-bold">
                {{ formatUsd(summary.bolivares.profit) }}
              </div>
              <div class="text-caption text-success font-weight-medium">
                {{ formatBs(summary.bolivares.profit) }}
              </div>
              <VDivider class="my-3" />
              <div class="d-flex justify-space-between text-caption text-medium-emphasis">
                <span>Vendido: {{ formatUsd(summary.bolivares.gross) }}</span>
                <span>{{ summary.bolivares.count }} ventas</span>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol
          cols="12"
          sm="6"
          lg="3"
        >
          <VCard class="h-100">
            <VCardText>
              <div class="d-flex justify-space-between align-center mb-2">
                <span class="text-body-2 text-medium-emphasis">Cliente Divisas</span>
                <VAvatar
                  size="36"
                  color="success"
                  variant="tonal"
                >
                  <VIcon icon="ri-currency-line" />
                </VAvatar>
              </div>
              <div class="text-h5 font-weight-bold">
                {{ formatUsd(summary.divisas.profit) }}
              </div>
              <div class="text-caption text-medium-emphasis">
                Solo USD (sin conversión Bs.)
              </div>
              <VDivider class="my-3" />
              <div class="d-flex justify-space-between text-caption text-medium-emphasis">
                <span>Vendido: {{ formatUsd(summary.divisas.gross) }}</span>
                <span>{{ summary.divisas.count }} ventas</span>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol
          cols="12"
          sm="6"
          lg="3"
        >
          <VCard class="h-100">
            <VCardText>
              <div class="d-flex justify-space-between align-center mb-2">
                <span class="text-body-2 text-medium-emphasis">Cliente Cashea</span>
                <VAvatar
                  size="36"
                  color="warning"
                  variant="tonal"
                >
                  <VIcon icon="ri-bank-card-line" />
                </VAvatar>
              </div>
              <div class="text-h5 font-weight-bold">
                {{ formatUsd(summary.cashea.profit) }}
              </div>
              <div class="text-caption text-success font-weight-medium">
                {{ formatBs(summary.cashea.profit) }}
              </div>
              <VDivider class="my-3" />
              <div class="d-flex justify-space-between text-caption text-medium-emphasis">
                <span>Vendido: {{ formatUsd(summary.cashea.gross) }}</span>
                <span>{{ summary.cashea.count }} ventas</span>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol
          cols="12"
          sm="6"
          lg="3"
        >
          <VCard
            color="primary"
            variant="tonal"
            class="h-100"
          >
            <VCardText>
              <div class="d-flex justify-space-between align-center mb-2">
                <span class="text-body-2 font-weight-semibold">Ganancia Total</span>
                <VAvatar
                  size="36"
                  color="primary"
                >
                  <VIcon icon="ri-line-chart-line" />
                </VAvatar>
              </div>
              <div class="text-h5 font-weight-bold">
                {{ formatUsd(summary.total_profit) }}
              </div>
              <div class="text-caption font-weight-medium">
                {{ formatBs(summary.total_profit) }}
              </div>
              <VDivider class="my-3" />
              <div class="d-flex justify-space-between text-caption">
                <span>Vendido: {{ formatUsd(summary.total_gross) }}</span>
                <span>{{ summary.total_count }} ventas</span>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- Gráficas comparativas -->
      <VRow class="mb-6">
        <VCol
          cols="12"
          md="7"
        >
          <VCard
            title="Vendido vs Ganancia Neta"
            subtitle="Comparativa en USD por tipo de cliente"
            class="h-100"
          >
            <VCardText>
              <BarChart
                :data="barChartData"
                :height="280"
                :categories="barCategories"
                :y-axis="['vendido', 'ganancia']"
                :group-padding="0.15"
                :bar-padding="0.2"
                :radius="6"
                :x-formatter="xFormatter"
                :y-formatter="yFormatter"
                x-label="Tipo de Cliente"
                y-label="USD"
              />
            </VCardText>
          </VCard>
        </VCol>

        <VCol
          cols="12"
          md="5"
        >
          <VCard
            title="Distribución de Ganancias"
            subtitle="Participación sobre la ganancia total"
            class="h-100"
          >
            <VCardText class="d-flex flex-column align-center justify-center">
              <DonutChart
                :data="donutData"
                :height="260"
                :categories="donutCategories"
                :type="DonutType.Half"
                :radius="85"
                :pad-angle="0.06"
              >
                <div class="text-center">
                  <div class="text-caption text-medium-emphasis">
                    Ganancia Total
                  </div>
                  <div class="text-h6 font-weight-bold">
                    {{ formatUsd(summary.total_profit) }}
                  </div>
                </div>
              </DonutChart>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- Evolución en el tiempo (AreaChart) -->
      <VCard
        title="Evolución de Ganancias"
        subtitle="Comportamiento de ventas y ganancia neta en el período"
        class="mb-6"
      >
        <VCardText>
          <AreaChart
            :data="areaChartData"
            :height="260"
            :categories="areaCategories"
            :y-axis="['vendido', 'ganancia']"
            :x-formatter="areaXFormatter"
            :y-formatter="yFormatter"
            y-label="USD"
          />
        </VCardText>
      </VCard>

      <!-- Tabla de desglose de ventas -->
      <VCard>
        <VCardItem>
          <VCardTitle>Desglose de Ventas del Período</VCardTitle>
          <template #append>
            <VTextField
              v-model="searchQuery"
              placeholder="Buscar por #, cliente o tipo..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              hide-details
              clearable
              style="min-width: 240px;"
            />
          </template>
        </VCardItem>

        <VTable
          hover
          class="text-no-wrap"
        >
          <thead>
            <tr>
              <th>#</th>
              <th>Fecha</th>
              <th>Cliente</th>
              <th>Tipo de Cliente</th>
              <th class="text-end">
                Total Vendido
              </th>
              <th class="text-end">
                Ganancia Neta
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="isLoading">
              <td
                colspan="6"
                class="text-center py-6"
              >
                <VProgressCircular
                  indeterminate
                  color="primary"
                />
              </td>
            </tr>
            <tr v-else-if="paginatedRows.length === 0">
              <td
                colspan="6"
                class="text-center py-6 text-medium-emphasis"
              >
                No hay ventas registradas en este período.
              </td>
            </tr>
            <tr
              v-for="row in paginatedRows"
              v-else
              :key="row.id"
            >
              <td>{{ row.id }}</td>
              <td>{{ row.date }}</td>
              <td>{{ row.client_name }}</td>
              <td>
                <VChip
                  size="small"
                  variant="tonal"
                  :color="row.type_client === 2 ? 'success' : row.type_client === 3 ? 'warning' : 'primary'"
                >
                  {{ row.type_client_label }}
                </VChip>
              </td>
              <td class="text-end">
                {{ formatUsd(row.gross) }}
              </td>
              <td class="text-end font-weight-bold text-success">
                <div>{{ formatUsd(row.profit) }}</div>
                <div
                  v-if="row.type_client !== 2"
                  class="text-caption"
                >
                  {{ formatBs(row.profit) }}
                </div>
              </td>
            </tr>
          </tbody>
        </VTable>

        <div
          v-if="totalPages > 1"
          class="d-flex justify-center py-4"
        >
          <VPagination
            v-model="currentPage"
            :length="totalPages"
            :total-visible="7"
            rounded="circle"
          />
        </div>
      </VCard>

      <!-- Modal: Ajustar Porcentajes -->
      <VDialog
        v-model="showSettingsDialog"
        max-width="460"
      >
        <VCard class="pa-4">
          <VCardTitle class="text-h6">
            Ajustar porcentajes de ganancia
          </VCardTitle>
          <VCardText>
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model.number="settings.margin_bolivares"
                  label="Margen Cliente Bolívares (%)"
                  type="number"
                  min="0"
                  max="100"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model.number="settings.margin_divisas"
                  label="Margen Cliente Divisas (%)"
                  type="number"
                  min="0"
                  max="100"
                />
              </VCol>
              <VCol cols="6">
                <VTextField
                  v-model.number="settings.iva_cashea"
                  label="IVA Cliente Cashea (%)"
                  type="number"
                  min="0"
                  max="100"
                />
              </VCol>
              <VCol cols="6">
                <VTextField
                  v-model.number="settings.margin_cashea"
                  label="Margen Cliente Cashea (%)"
                  type="number"
                  min="0"
                  max="100"
                />
              </VCol>
            </VRow>
          </VCardText>
          <VCardActions class="justify-end gap-2">
            <VBtn
              variant="tonal"
              color="secondary"
              @click="showSettingsDialog = false"
            >
              Cancelar
            </VBtn>
            <VBtn
              color="primary"
              :loading="isSavingSettings"
              @click="saveSettings"
            >
              Guardar
            </VBtn>
          </VCardActions>
        </VCard>
      </VDialog>
    </template>
  </div>
</template>

<style scoped>
:deep(.unovis-xy-container),
:deep(.unovis-single-container) {
  --vis-axis-grid-color: rgba(148, 163, 184, 0.12);
  --vis-axis-tick-color: rgba(148, 163, 184, 0.15);
  --vis-axis-tick-label-color: #94a3b8;
  --vis-axis-label-color: #cbd5e1;
  --vis-legend-label-color: #cbd5e1;
  --vis-tooltip-background-color: #1e293b;
  --vis-tooltip-border-color: rgba(148, 163, 184, 0.2);
  --vis-tooltip-text-color: #f8fafc;
  --vis-donut-background-color: rgba(148, 163, 184, 0.14);
}
</style>
