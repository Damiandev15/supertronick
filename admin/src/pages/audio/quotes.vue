<script setup>
import { useCurrency } from '@/composables/useCurrency'
import SupertronickLogo from '@/components/SupertronickLogo.vue'

definePage({
  meta: {
    permission: 'manage_quotes',
  },
})

const { currency, fetchCurrency, usdToVes, formatUSD, formatVES } = useCurrency()

const catalogProducts = ref([])
const clientName = ref('')
const clientPhone = ref('')
const validDays = ref(5)
const notes = ref('Precios sujetos a disponibilidad y tasa oficial BCV vigente al momento del pago.')
const items = ref([{ name: '', qty: 1, price_usd: 0 }])

const addItem = () => {
  items.value.push({ name: '', qty: 1, price_usd: 0 })
}

const removeItem = idx => {
  items.value.splice(idx, 1)
}

const addFromCatalog = product => {
  if (!product)
    return

  let priceUsd = Number(product.price || 0)
  if (product.currency === 'VES')
    priceUsd = Number(currency.effective_rate) > 0 ? priceUsd / Number(currency.effective_rate) : priceUsd

  items.value.push({
    name: product.name,
    qty: 1,
    price_usd: Number(priceUsd.toFixed(2)),
  })
}

const subtotalUsd = computed(() => items.value.reduce((acc, it) => acc + (Number(it.qty || 0) * Number(it.price_usd || 0)), 0))
const subtotalVes = computed(() => usdToVes(subtotalUsd.value))

const printQuote = () => {
  window.print()
}

const sendWhatsapp = () => {
  const lines = items.value
    .filter(i => i.name)
    .map(i => `• ${i.qty}x ${i.name}: ${formatUSD(Number(i.qty) * Number(i.price_usd))}`)
    .join('\n')

  const text = `*COTIZACIÓN SUPERTRONICK — ELITE SOUND*\n`
    + (clientName.value ? `Cliente: ${clientName.value}\n` : '')
    + `Válida por: ${validDays.value} días\n`
    + `Tasa BCV: Bs. ${Number(currency.effective_rate || 0).toFixed(2)}\n\n`
    + `${lines}\n\n`
    + `*Total USD:* ${formatUSD(subtotalUsd.value)}\n`
    + `*Total Bs. (BCV):* ${formatVES(subtotalVes.value)}\n\n`
    + `${notes.value}`

  const phone = String(clientPhone.value || '').replace(/\D/g, '')
  const url = phone ? `https://wa.me/${phone}?text=${encodeURIComponent(text)}` : `https://wa.me/?text=${encodeURIComponent(text)}`

  window.open(url, '_blank', 'noopener,noreferrer')
}

onMounted(async () => {
  await fetchCurrency()
  try {
    const resp = await $api('catalog-products', { method: 'GET' })

    catalogProducts.value = resp.products || []
  }
  catch (err) {
    console.error(err)
  }
})
</script>

<template>
  <div>
    <div class="d-flex justify-space-between align-center flex-wrap gap-3 mb-4 d-print-none">
      <div>
        <h4 class="text-h4 font-weight-bold mb-1">
          Cotizaciones y Presupuestos
        </h4>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Arma presupuestos de sonido en USD y Bs. (tasa BCV), imprímelos en PDF o envíalos por WhatsApp
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          variant="outlined"
          prepend-icon="ri-printer-line"
          @click="printQuote"
        >
          Imprimir / PDF
        </VBtn>
        <VBtn
          color="#25D366"
          class="text-white"
          prepend-icon="ri-whatsapp-line"
          @click="sendWhatsapp"
        >
          Enviar por WhatsApp
        </VBtn>
      </div>
    </div>

    <VCard class="pa-6 quote-sheet">
      <div class="d-flex justify-space-between align-center flex-wrap gap-4 mb-6">
        <SupertronickLogo
          :height="36"
          force-dark
        />
        <div class="text-right">
          <div class="text-h6 font-weight-bold">
            PRESUPUESTO / COTIZACIÓN
          </div>
          <div class="text-caption text-medium-emphasis">
            Fecha: {{ new Date().toLocaleDateString('es-VE') }} • Válido por {{ validDays }} días
          </div>
          <div class="text-caption text-primary font-weight-semibold">
            Tasa BCV: Bs. {{ Number(currency.effective_rate || 0).toFixed(2) }} / USD
          </div>
        </div>
      </div>

      <VRow class="mb-4">
        <VCol
          cols="12"
          md="5"
        >
          <VTextField
            v-model="clientName"
            label="Cliente"
            density="compact"
          />
        </VCol>
        <VCol
          cols="12"
          md="4"
        >
          <VTextField
            v-model="clientPhone"
            label="WhatsApp del cliente (ej: 584121234567)"
            density="compact"
          />
        </VCol>
        <VCol
          cols="12"
          md="3"
        >
          <VTextField
            v-model.number="validDays"
            label="Validez (días)"
            type="number"
            min="1"
            density="compact"
          />
        </VCol>
      </VRow>

      <div
        v-if="catalogProducts.length > 0"
        class="mb-4 d-print-none"
      >
        <VAutocomplete
          label="Agregar rápido desde catálogo Landing"
          :items="catalogProducts"
          item-title="name"
          return-object
          density="compact"
          clearable
          prepend-inner-icon="ri-add-circle-line"
          @update:model-value="addFromCatalog"
        />
      </div>

      <VTable class="mb-4">
        <thead>
          <tr>
            <th>Producto / Servicio</th>
            <th style="width: 110px;">
              Cantidad
            </th>
            <th style="width: 160px;">
              Precio Unit. (USD)
            </th>
            <th
              class="text-right"
              style="width: 160px;"
            >
              Subtotal USD
            </th>
            <th
              class="d-print-none"
              style="width: 60px;"
            />
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(item, idx) in items"
            :key="idx"
          >
            <td>
              <VTextField
                v-model="item.name"
                placeholder="Ej: Planta 4 canales + instalación"
                density="compact"
                hide-details
              />
            </td>
            <td>
              <VTextField
                v-model.number="item.qty"
                type="number"
                min="1"
                density="compact"
                hide-details
              />
            </td>
            <td>
              <VTextField
                v-model.number="item.price_usd"
                type="number"
                step="0.01"
                min="0"
                prefix="$"
                density="compact"
                hide-details
              />
            </td>
            <td class="text-right font-weight-semibold">
              {{ formatUSD(Number(item.qty || 0) * Number(item.price_usd || 0)) }}
            </td>
            <td class="d-print-none text-right">
              <VBtn
                icon="ri-delete-bin-line"
                variant="text"
                color="error"
                size="small"
                @click="removeItem(idx)"
              />
            </td>
          </tr>
        </tbody>
      </VTable>

      <VBtn
        size="small"
        variant="tonal"
        color="primary"
        prepend-icon="ri-add-line"
        class="mb-4 d-print-none"
        @click="addItem"
      >
        Agregar línea
      </VBtn>

      <VRow class="justify-end mt-2">
        <VCol
          cols="12"
          md="6"
        >
          <VTextarea
            v-model="notes"
            label="Condiciones / Notas"
            rows="3"
            density="compact"
          />
        </VCol>
        <VCol
          cols="12"
          md="4"
        >
          <VCard
            variant="tonal"
            color="primary"
            class="pa-4"
          >
            <div class="d-flex justify-space-between mb-2">
              <span>Total USD:</span>
              <strong class="text-h5">{{ formatUSD(subtotalUsd) }}</strong>
            </div>
            <div class="d-flex justify-space-between">
              <span>Total Bs. (BCV):</span>
              <strong class="text-h6">{{ formatVES(subtotalVes) }}</strong>
            </div>
          </VCard>
        </VCol>
      </VRow>
    </VCard>
  </div>
</template>
