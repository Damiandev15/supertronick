<script setup>
import { useCurrency } from '@/composables/useCurrency'

definePage({
  meta: {
    permission: 'manage_service_orders',
  },
})

const { fetchCurrency, formatPriceWithConversion } = useCurrency()

const loading = ref(false)
const saving = ref(false)
const search = ref('')
const statusFilter = ref('')
const orders = ref([])
const dialog = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const snackbar = ref({ show: false, text: '', color: 'success' })

const notify = (text, color = 'success') => {
  snackbar.value = { show: true, text, color }
}

const form = ref({
  client_name: '',
  client_phone: '',
  equipment: '',
  issue_or_work: '',
  technician: '',
  status: 'recibido',
  labor_cost: 0,
  parts_cost: 0,
  currency: 'USD',
  notes: '',
})

const statusLabels = {
  recibido: { title: 'Recibido', color: 'info' },
  en_proceso: { title: 'En instalación / revisión', color: 'warning' },
  listo: { title: 'Listo para entregar', color: 'primary' },
  entregado: { title: 'Entregado', color: 'success' },
}

const totalOrder = item => Number(item.labor_cost || 0) + Number(item.parts_cost || 0)

const loadOrders = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (search.value)
      params.append('search', search.value)
    if (statusFilter.value)
      params.append('status', statusFilter.value)
    const qs = params.toString() ? `?${params.toString()}` : ''
    const resp = await $api(`service-orders${qs}`, { method: 'GET' })

    orders.value = resp.orders || []
  }
  catch (err) {
    console.error(err)
    notify('No se pudieron cargar las órdenes.', 'error')
  }
  finally {
    loading.value = false
  }
}

const openCreate = () => {
  isEditing.value = false
  editingId.value = null
  form.value = {
    client_name: '',
    client_phone: '',
    equipment: '',
    issue_or_work: '',
    technician: '',
    status: 'recibido',
    labor_cost: 0,
    parts_cost: 0,
    currency: 'USD',
    notes: '',
  }
  dialog.value = true
}

const openEdit = item => {
  isEditing.value = true
  editingId.value = item.id
  form.value = {
    client_name: item.client_name,
    client_phone: item.client_phone || '',
    equipment: item.equipment,
    issue_or_work: item.issue_or_work,
    technician: item.technician || '',
    status: item.status,
    labor_cost: item.labor_cost,
    parts_cost: item.parts_cost,
    currency: item.currency || 'USD',
    notes: item.notes || '',
  }
  dialog.value = true
}

const saveOrder = async () => {
  saving.value = true
  try {
    const endpoint = isEditing.value ? `service-orders/${editingId.value}` : 'service-orders'
    const resp = await $api(endpoint, { method: 'POST', body: form.value })

    notify(resp.message || 'Orden guardada.')
    dialog.value = false
    await loadOrders()
  }
  catch (err) {
    console.error(err)
    notify(err?.data?.message || 'Error al guardar la orden.', 'error')
  }
  finally {
    saving.value = false
  }
}

const removeOrder = async item => {
  if (!confirm(`¿Eliminar la orden #${item.id} de ${item.client_name}?`))
    return
  try {
    await $api(`service-orders/${item.id}`, { method: 'DELETE' })
    notify('Orden eliminada.')
    await loadOrders()
  }
  catch (err) {
    console.error(err)
    notify('Error al eliminar la orden.', 'error')
  }
}

onMounted(async () => {
  await fetchCurrency()
  await loadOrders()
})
</script>

<template>
  <div>
    <VRow class="mb-4">
      <VCol cols="12">
        <div class="d-flex justify-space-between align-center flex-wrap gap-3">
          <div>
            <h4 class="text-h4 font-weight-bold mb-1">
              Órdenes de Instalación y Servicio Técnico
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Seguimiento de instalaciones de audio, reparaciones, técnico asignado y costos
            </p>
          </div>
          <VBtn
            color="primary"
            prepend-icon="ri-add-line"
            @click="openCreate"
          >
            Nueva orden
          </VBtn>
        </div>
      </VCol>
    </VRow>

    <VCard>
      <VCardText class="pa-5">
        <VRow class="mb-4 align-center">
          <VCol
            cols="12"
            md="5"
          >
            <VTextField
              v-model="search"
              placeholder="Buscar por cliente, equipo o técnico..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
              @keyup.enter="loadOrders"
              @click:clear="loadOrders"
            />
          </VCol>
          <VCol
            cols="12"
            md="4"
          >
            <VSelect
              v-model="statusFilter"
              label="Estado"
              density="compact"
              clearable
              hide-details
              :items="[
                { title: 'Recibido', value: 'recibido' },
                { title: 'En instalación / revisión', value: 'en_proceso' },
                { title: 'Listo para entregar', value: 'listo' },
                { title: 'Entregado', value: 'entregado' },
              ]"
              @update:model-value="loadOrders"
            />
          </VCol>
          <VCol
            cols="12"
            md="3"
            class="d-flex justify-end"
          >
            <VBtn
              variant="tonal"
              size="small"
              prepend-icon="ri-search-line"
              @click="loadOrders"
            >
              Filtrar
            </VBtn>
          </VCol>
        </VRow>

        <VProgressLinear
          v-if="loading"
          indeterminate
          color="primary"
          class="mb-3"
        />

        <VTable>
          <thead>
            <tr>
              <th>#</th>
              <th>Cliente</th>
              <th>Equipo / Trabajo</th>
              <th>Técnico</th>
              <th>Total</th>
              <th>Estado</th>
              <th class="text-right">
                Acciones
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && orders.length === 0">
              <td
                colspan="7"
                class="text-center py-8 text-medium-emphasis"
              >
                No hay órdenes registradas todavía.
              </td>
            </tr>
            <tr
              v-for="item in orders"
              :key="item.id"
            >
              <td><strong>#{{ item.id }}</strong></td>
              <td>
                <div>{{ item.client_name }}</div>
                <div class="text-caption text-medium-emphasis">
                  {{ item.client_phone || '—' }}
                </div>
              </td>
              <td>
                <div class="font-weight-semibold">
                  {{ item.equipment }}
                </div>
                <div
                  class="text-caption text-medium-emphasis text-truncate"
                  style="max-width: 260px;"
                >
                  {{ item.issue_or_work }}
                </div>
              </td>
              <td>{{ item.technician || 'Sin asignar' }}</td>
              <td>
                <strong>{{ formatPriceWithConversion(totalOrder(item), item.currency).primary }}</strong>
                <div class="text-caption text-medium-emphasis">
                  ≈ {{ formatPriceWithConversion(totalOrder(item), item.currency).secondary }}
                </div>
              </td>
              <td>
                <VChip
                  size="small"
                  :color="statusLabels[item.status]?.color || 'secondary'"
                  variant="tonal"
                >
                  {{ statusLabels[item.status]?.title || item.status }}
                </VChip>
              </td>
              <td class="text-right">
                <VBtn
                  icon="ri-pencil-line"
                  variant="text"
                  size="small"
                  @click="openEdit(item)"
                />
                <VBtn
                  icon="ri-delete-bin-line"
                  variant="text"
                  color="error"
                  size="small"
                  @click="removeOrder(item)"
                />
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCardText>
    </VCard>

    <VDialog
      v-model="dialog"
      max-width="680"
      persistent
    >
      <VCard>
        <VCardTitle class="pa-5 d-flex justify-space-between align-center">
          <span>{{ isEditing ? 'Editar orden' : 'Nueva orden de instalación / servicio' }}</span>
          <VBtn
            icon="ri-close-line"
            variant="text"
            @click="dialog = false"
          />
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-5">
          <VRow>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.client_name"
                label="Cliente"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.client_phone"
                label="Teléfono"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="form.equipment"
                label="Equipo / Vehículo"
                placeholder="Ej: Planta Taramps MD 1200 / Corolla 2018"
                required
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.issue_or_work"
                label="Falla reportada / Trabajo a realizar"
                rows="2"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.technician"
                label="Técnico asignado"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VSelect
                v-model="form.status"
                label="Estado"
                :items="[
                  { title: 'Recibido', value: 'recibido' },
                  { title: 'En instalación / revisión', value: 'en_proceso' },
                  { title: 'Listo para entregar', value: 'listo' },
                  { title: 'Entregado', value: 'entregado' },
                ]"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model.number="form.labor_cost"
                label="Mano de obra"
                type="number"
                step="0.01"
                min="0"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model.number="form.parts_cost"
                label="Repuestos / Materiales"
                type="number"
                step="0.01"
                min="0"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.currency"
                label="Moneda"
                :items="[
                  { title: 'Dólar (USD $)', value: 'USD' },
                  { title: 'Bolívares (VES Bs.)', value: 'VES' },
                ]"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.notes"
                label="Notas internas"
                rows="2"
              />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4 justify-end">
          <VBtn
            variant="text"
            @click="dialog = false"
          >
            Cancelar
          </VBtn>
          <VBtn
            color="primary"
            :loading="saving"
            prepend-icon="ri-save-line"
            @click="saveOrder"
          >
            Guardar orden
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      timeout="3000"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </div>
</template>
