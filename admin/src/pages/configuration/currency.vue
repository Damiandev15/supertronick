<script setup>
import { useCurrency } from '@/composables/useCurrency'

definePage({
  meta: {
    permission: 'manage_currency',
  },
})

const { applyCurrencyData, formatUSD, formatVES } = useCurrency()

const loading = ref(false)
const saving = ref(false)
const syncing = ref(false)
const message = ref(null)
const errorMsg = ref(null)

const form = ref({
  base_currency: 'USD',
  auto_bcv: true,
  manual_rate: null,
  bcv_rate: 1,
  effective_rate: 1,
  last_synced_at: null,
  source: 'BCV (DolarApi)',
})

const testUsd = ref(100)

const convertedTestVes = computed(() => {
  const rate = !form.value.auto_bcv && form.value.manual_rate > 0
    ? Number(form.value.manual_rate)
    : Number(form.value.bcv_rate || 1)
  return Number((Number(testUsd.value || 0) * rate).toFixed(2))
})

const loadCurrency = async () => {
  loading.value = true
  try {
    const resp = await $api('currency', { method: 'GET' })
    Object.assign(form.value, resp)
    applyCurrencyData(resp)
  }
  catch (err) {
    console.error(err)
    errorMsg.value = 'No se pudo cargar la configuración de moneda.'
  }
  finally {
    loading.value = false
  }
}

const syncBcv = async () => {
  syncing.value = true
  message.value = null
  errorMsg.value = null
  try {
    const resp = await $api('currency/sync-bcv', { method: 'POST' })
    if (resp.currency) {
      Object.assign(form.value, resp.currency)
      applyCurrencyData(resp.currency)
    }
    if (resp.error)
      errorMsg.value = resp.message
    else
      message.value = resp.message || 'Tasa BCV sincronizada.'
  }
  catch (err) {
    console.error(err)
    errorMsg.value = 'Error al sincronizar la tasa BCV desde DolarApi.'
  }
  finally {
    syncing.value = false
  }
}

const saveCurrency = async () => {
  saving.value = true
  message.value = null
  errorMsg.value = null
  try {
    const resp = await $api('currency', {
      method: 'POST',
      body: {
        base_currency: form.value.base_currency,
        auto_bcv: form.value.auto_bcv,
        manual_rate: form.value.manual_rate ? Number(form.value.manual_rate) : null,
      },
    })
    if (resp.currency) {
      Object.assign(form.value, resp.currency)
      applyCurrencyData(resp.currency)
    }
    message.value = resp.message || 'Configuración de moneda guardada.'
  }
  catch (err) {
    console.error(err)
    errorMsg.value = err?.data?.message || 'Error al guardar la configuración.'
  }
  finally {
    saving.value = false
  }
}

const formattedSyncDate = computed(() => {
  if (!form.value.last_synced_at)
    return 'Nunca sincronizada'
  return new Date(form.value.last_synced_at).toLocaleString('es-VE')
})

onMounted(() => {
  loadCurrency()
})
</script>

<template>
  <div>
    <VRow class="mb-4">
      <VCol cols="12">
        <div class="d-flex align-center justify-space-between flex-wrap gap-3">
          <div>
            <h4 class="text-h4 font-weight-bold mb-1">
              Moneda y Tasa BCV
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Configura la moneda base del sistema (Bolívares / Dólar) y la sincronización automática con DolarApi
            </p>
          </div>
          <VBtn
            color="primary"
            variant="tonal"
            prepend-icon="ri-refresh-line"
            :loading="syncing"
            @click="syncBcv"
          >
            Sincronizar BCV ahora
          </VBtn>
        </div>
      </VCol>
    </VRow>

    <VAlert
      v-if="message"
      type="success"
      variant="tonal"
      closable
      class="mb-4"
      @click:close="message = null"
    >
      {{ message }}
    </VAlert>

    <VAlert
      v-if="errorMsg"
      type="warning"
      variant="tonal"
      closable
      class="mb-4"
      @click:close="errorMsg = null"
    >
      {{ errorMsg }}
    </VAlert>

    <VRow>
      <VCol
        cols="12"
        md="7"
      >
        <VCard :loading="loading">
          <VCardTitle class="pa-5 pb-2">
            Configuración General
          </VCardTitle>
          <VCardText class="pa-5">
            <VForm @submit.prevent="saveCurrency">
              <VRow>
                <VCol cols="12">
                  <label class="text-body-2 font-weight-medium d-block mb-2">
                    Moneda Base del Sistema
                  </label>
                  <VRadioGroup
                    v-model="form.base_currency"
                    inline
                  >
                    <VRadio
                      label="Dólar (USD $)"
                      value="USD"
                      color="primary"
                    />
                    <VRadio
                      label="Bolívares (VES Bs.)"
                      value="VES"
                      color="primary"
                    />
                  </VRadioGroup>
                </VCol>

                <VCol cols="12">
                  <VSwitch
                    v-model="form.auto_bcv"
                    color="primary"
                    label="Usar tasa oficial BCV automática (DolarApi)"
                    hint="Cuando está activo, la tasa se obtiene automáticamente desde ve.dolarapi.com/v1/dolares/oficial"
                    persistent-hint
                  />
                </VCol>

                <VCol
                  v-if="!form.auto_bcv"
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model.number="form.manual_rate"
                    label="Tasa manual (Bs. por 1 USD)"
                    type="number"
                    step="0.01"
                    min="0.01"
                    prefix="Bs."
                  />
                </VCol>

                <VCol
                  cols="12"
                  class="d-flex justify-end mt-2"
                >
                  <VBtn
                    type="submit"
                    color="primary"
                    :loading="saving"
                    prepend-icon="ri-save-line"
                  >
                    Guardar configuración
                  </VBtn>
                </VCol>
              </VRow>
            </VForm>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        md="5"
      >
        <VCard class="mb-4">
          <VCardText class="pa-5">
            <div class="d-flex align-center justify-space-between mb-2">
              <span class="text-body-2 text-medium-emphasis">Tasa activa</span>
              <VChip
                size="small"
                color="primary"
                variant="tonal"
              >
                {{ form.auto_bcv ? 'BCV Automática' : 'Manual' }}
              </VChip>
            </div>
            <div class="text-h3 font-weight-bold text-primary mb-2">
              Bs. {{ Number(form.effective_rate || 0).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 4 }) }}
            </div>
            <div class="text-caption text-medium-emphasis">
              1 USD = {{ Number(form.effective_rate || 0).toFixed(4) }} Bs.
            </div>
            <VDivider class="my-4" />
            <div class="d-flex justify-space-between text-caption">
              <span class="text-medium-emphasis">Tasa BCV (DolarApi):</span>
              <strong>Bs. {{ Number(form.bcv_rate || 0).toFixed(4) }}</strong>
            </div>
            <div class="d-flex justify-space-between text-caption mt-1">
              <span class="text-medium-emphasis">Última actualización:</span>
              <span>{{ formattedSyncDate }}</span>
            </div>
          </VCardText>
        </VCard>

        <VCard>
          <VCardTitle class="pa-5 pb-2">
            Calculadora rápida USD ↔ Bs.
          </VCardTitle>
          <VCardText class="pa-5">
            <VTextField
              v-model.number="testUsd"
              label="Monto en Dólares (USD)"
              type="number"
              step="0.01"
              prefix="$"
              class="mb-4"
            />
            <div class="d-flex justify-space-between align-center pa-3 rounded bg-var-theme-background">
              <span class="text-body-2">{{ formatUSD(testUsd) }}</span>
              <VIcon icon="ri-arrow-right-line" />
              <strong class="text-h6 text-primary">{{ formatVES(convertedTestVes) }}</strong>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>
