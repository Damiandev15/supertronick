<script setup>
definePage({
  meta: {
    permission: 'manage_warranties',
  },
})

const loading = ref(false)
const saving = ref(false)
const search = ref('')
const warranties = ref([])
const dialog = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const productOptions = ref([])
const loadingProducts = ref(false)
const selectedProductObj = ref(null)
const snackbar = ref({ show: false, text: '', color: 'success' })

const loadProductOptions = async (q = '') => {
  loadingProducts.value = true
  try {
    const resp = await $api(`sales/search_product?search=${encodeURIComponent(q || '')}`, { method: 'GET' })

    productOptions.value = resp.products?.data || []
  }
  catch (err) {
    console.error(err)
  }
  finally {
    loadingProducts.value = false
  }
}

const onProductSelect = val => {
  if (!val) {
    form.value.product_name = ''

    return
  }
  if (typeof val === 'string') {
    form.value.product_name = val

    return
  }
  form.value.product_name = val.title || ''
  if (val.sku)
    form.value.serial_number = val.sku
}

const notify = (text, color = 'success') => {
  snackbar.value = { show: true, text, color }
}

const form = ref({
  product_name: '',
  serial_number: '',
  client_name: '',
  client_phone: '',
  sale_ref: '',
  purchase_date: new Date().toISOString().slice(0, 10),
  warranty_months: 6,
  status: 'activa',
  notes: '',
})

const statusColor = status => {
  if (status === 'activa')
    return 'success'
  if (status === 'reclamo')
    return 'warning'
  if (status === 'vencida')
    return 'error'

  return 'secondary'
}

const daysLeft = expiresAt => {
  if (!expiresAt)
    return 0

  const diff = Math.ceil((new Date(expiresAt) - new Date()) / (1000 * 60 * 60 * 24))

  return diff
}

const loadWarranties = async () => {
  loading.value = true
  try {
    const q = search.value ? `?search=${encodeURIComponent(search.value)}` : ''
    const resp = await $api(`warranties${q}`, { method: 'GET' })

    warranties.value = resp.warranties || []
  }
  catch (err) {
    console.error(err)
    notify('No se pudieron cargar las garantías.', 'error')
  }
  finally {
    loading.value = false
  }
}

const openCreate = () => {
  isEditing.value = false
  editingId.value = null
  selectedProductObj.value = null
  loadProductOptions('')
  form.value = {
    product_name: '',
    serial_number: '',
    client_name: '',
    client_phone: '',
    sale_ref: '',
    purchase_date: new Date().toISOString().slice(0, 10),
    warranty_months: 6,
    status: 'activa',
    notes: '',
  }
  dialog.value = true
}

const openEdit = item => {
  isEditing.value = true
  editingId.value = item.id
  form.value = {
    product_name: item.product_name,
    serial_number: item.serial_number,
    client_name: item.client_name,
    client_phone: item.client_phone || '',
    sale_ref: item.sale_ref || '',
    purchase_date: item.purchase_date,
    warranty_months: item.warranty_months,
    status: item.status,
    notes: item.notes || '',
  }
  dialog.value = true
}

const saveWarranty = async () => {
  saving.value = true
  try {
    const endpoint = isEditing.value ? `warranties/${editingId.value}` : 'warranties'
    const resp = await $api(endpoint, { method: 'POST', body: form.value })

    notify(resp.message || 'Garantía guardada.')
    dialog.value = false
    await loadWarranties()
  }
  catch (err) {
    console.error(err)
    notify(err?.data?.message || 'Error al guardar la garantía.', 'error')
  }
  finally {
    saving.value = false
  }
}

const removeWarranty = async item => {
  if (!confirm(`¿Eliminar la garantía del serial "${item.serial_number}"?`))
    return
  try {
    await $api(`warranties/${item.id}`, { method: 'DELETE' })
    notify('Garantía eliminada.')
    await loadWarranties()
  }
  catch (err) {
    console.error(err)
    notify('Error al eliminar.', 'error')
  }
}

onMounted(loadWarranties)
</script>

<template>
  <div>
    <VRow class="mb-4">
      <VCol cols="12">
        <div class="d-flex justify-space-between align-center flex-wrap gap-3">
          <div>
            <h4 class="text-h4 font-weight-bold mb-1">
              Garantías y Seriales
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Control de números de serie, fechas de vencimiento y reclamos de equipos de sonido
            </p>
          </div>
          <VBtn
            color="primary"
            prepend-icon="ri-add-line"
            @click="openCreate"
          >
            Registrar garantía
          </VBtn>
        </div>
      </VCol>
    </VRow>

    <VCard>
      <VCardText class="pa-5">
        <VRow class="mb-4 align-center">
          <VCol
            cols="12"
            md="6"
          >
            <VTextField
              v-model="search"
              placeholder="Buscar por serial, cliente o equipo..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
              @keyup.enter="loadWarranties"
              @click:clear="loadWarranties"
            />
          </VCol>
          <VCol
            cols="12"
            md="6"
            class="d-flex justify-end"
          >
            <VBtn
              variant="tonal"
              size="small"
              prepend-icon="ri-search-line"
              @click="loadWarranties"
            >
              Buscar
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
              <th>Serial</th>
              <th>Equipo</th>
              <th>Cliente</th>
              <th>Compra</th>
              <th>Vence</th>
              <th>Estado</th>
              <th class="text-right">
                Acciones
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && warranties.length === 0">
              <td
                colspan="7"
                class="text-center py-8 text-medium-emphasis"
              >
                No hay garantías registradas todavía.
              </td>
            </tr>
            <tr
              v-for="item in warranties"
              :key="item.id"
            >
              <td>
                <strong class="text-primary">{{ item.serial_number }}</strong>
                <div
                  v-if="item.sale_ref"
                  class="text-caption text-medium-emphasis"
                >
                  Ref: {{ item.sale_ref }}
                </div>
              </td>
              <td>{{ item.product_name }}</td>
              <td>
                <div>{{ item.client_name }}</div>
                <div class="text-caption text-medium-emphasis">
                  {{ item.client_phone || '—' }}
                </div>
              </td>
              <td>{{ item.purchase_date }}</td>
              <td>
                <div>{{ item.expires_at }}</div>
                <div
                  class="text-caption"
                  :class="daysLeft(item.expires_at) > 0 ? 'text-success' : 'text-error'"
                >
                  {{ daysLeft(item.expires_at) > 0 ? `${daysLeft(item.expires_at)} días restantes` : 'Vencida' }}
                </div>
              </td>
              <td>
                <VChip
                  size="small"
                  :color="statusColor(item.status)"
                  variant="tonal"
                  class="text-capitalize"
                >
                  {{ item.status }}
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
                  @click="removeWarranty(item)"
                />
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCardText>
    </VCard>

    <VDialog
      v-model="dialog"
      max-width="640"
      persistent
    >
      <VCard>
        <VCardTitle class="pa-5 d-flex justify-space-between align-center">
          <span>{{ isEditing ? 'Editar garantía' : 'Registrar garantía / serial' }}</span>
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
              md="7"
            >
              <VAutocomplete
                v-model="selectedProductObj"
                :items="productOptions"
                :loading="loadingProducts"
                item-title="title"
                item-value="id"
                return-object
                label="Equipo / Producto"
                placeholder="Buscar o seleccionar producto..."
                clearable
                @update:search="val => loadProductOptions(val || '')"
                @update:model-value="onProductSelect"
              />
            </VCol>
            <VCol
              cols="12"
              md="5"
            >
              <VTextField
                v-model="form.serial_number"
                label="Número de serial"
                readonly
                required
              />
            </VCol>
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
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.purchase_date"
                label="Fecha de compra"
                type="date"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model.number="form.warranty_months"
                label="Meses de garantía"
                type="number"
                min="1"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.status"
                label="Estado"
                :items="[
                  { title: 'Activa', value: 'activa' },
                  { title: 'En reclamo', value: 'reclamo' },
                  { title: 'Vencida', value: 'vencida' },
                  { title: 'Finalizada', value: 'finalizada' },
                ]"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.sale_ref"
                label="N° Venta / Factura (opcional)"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.notes"
                label="Observaciones"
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
            @click="saveWarranty"
          >
            Guardar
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
