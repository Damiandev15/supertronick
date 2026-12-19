<script setup>
definePage({ meta: { permission: 'list_client' } })

const headers = [
  { title: 'ID', key: 'id' },
  { title: 'Tipo de cliente', key: 'name' },
  { title: 'Descripción', key: 'description' },
  { title: 'Acciones', key: 'actions' },
]

const clientTypes = ref([])
const searchQuery = ref('')
const loading = ref(false)

const isDialogVisible = ref(false)
const editingId = ref(null)
const typeName = ref('')
const typeDesc = ref('')
const saving = ref(false)
const errorMsg = ref('')

const filteredTypes = computed(() => {
  const q = (searchQuery.value || '').trim().toLowerCase()
  if (!q)
    return clientTypes.value

  return clientTypes.value.filter(t =>
    (t.name || '').toLowerCase().includes(q)
    || (t.description || '').toLowerCase().includes(q),
  )
})

const loadClientTypes = async () => {
  loading.value = true
  try {
    const resp = await $api('client-types', { method: 'GET' })

    clientTypes.value = Array.isArray(resp.client_types) ? resp.client_types : []
  }
  catch (err) {
    console.error(err)
  }
  finally {
    loading.value = false
  }
}

const openCreate = () => {
  editingId.value = null
  typeName.value = ''
  typeDesc.value = ''
  errorMsg.value = ''
  isDialogVisible.value = true
}

const openEdit = item => {
  editingId.value = item.id
  typeName.value = item.name || ''
  typeDesc.value = item.description || ''
  errorMsg.value = ''
  isDialogVisible.value = true
}

const saveType = async () => {
  if (!typeName.value.trim()) {
    errorMsg.value = 'Escribe el nombre del tipo de cliente.'

    return
  }

  saving.value = true
  errorMsg.value = ''
  try {
    const body = {
      name: typeName.value.trim(),
      description: typeDesc.value.trim() || null,
    }

    if (editingId.value)
      await $api(`client-types/${editingId.value}`, { method: 'PUT', body })
    else
      await $api('client-types', { method: 'POST', body })

    isDialogVisible.value = false
    await loadClientTypes()
  }
  catch (err) {
    errorMsg.value = err?.data?.message || 'Error al guardar el tipo de cliente.'
  }
  finally {
    saving.value = false
  }
}

const deleteType = async item => {
  if (!confirm(`¿Eliminar "${item.name}"?`))
    return

  try {
    await $api(`client-types/${item.id}`, { method: 'DELETE' })
    await loadClientTypes()
  }
  catch (err) {
    alert(err?.data?.message || 'No se pudo eliminar este tipo de cliente.')
  }
}

onMounted(() => {
  loadClientTypes()
})
</script>

<template>
  <div>
    <VCard title="Clientes">
      <VCardText>
        <VRow class="justify-space-between align-center">
          <VCol
            cols="12"
            sm="5"
          >
            <VTextField
              v-model="searchQuery"
              placeholder="Buscar tipo de cliente..."
              density="compact"
              prepend-inner-icon="ri-search-line"
              clearable
            />
          </VCol>
          <VCol
            cols="12"
            md="auto"
            class="d-flex justify-end ms-auto"
          >
            <VBtn
              v-if="isPermission('register_client')"
              color="primary"
              prepend-icon="ri-add-line"
              @click="openCreate"
            >
              Crear Cliente
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>

      <VProgressLinear
        v-if="loading"
        indeterminate
        color="primary"
      />

      <VTable>
        <thead>
          <tr>
            <th
              v-for="header in headers"
              :key="header.key"
              class="text-uppercase"
              :class="{ 'text-right': header.key === 'actions' }"
            >
              {{ header.title }}
            </th>
          </tr>
        </thead>

        <tbody>
          <tr v-if="!loading && filteredTypes.length === 0">
            <td
              colspan="4"
              class="text-center py-8 text-medium-emphasis"
            >
              No hay tipos de cliente registrados. Haz clic en <strong>Crear Cliente</strong> para agregar uno.
            </td>
          </tr>
          <tr
            v-for="item in filteredTypes"
            :key="item.id"
          >
            <td>{{ item.id }}</td>
            <td class="font-weight-semibold">
              {{ item.name }}
            </td>
            <td class="text-medium-emphasis">
              {{ item.description || '—' }}
            </td>
            <td class="text-right text-no-wrap">
              <IconBtn
                v-if="isPermission('edit_client')"
                size="small"
                title="Editar"
                @click="openEdit(item)"
              >
                <VIcon icon="ri-pencil-line" />
              </IconBtn>
              <IconBtn
                v-if="isPermission('delete_client') && item.id !== 1 && item.id !== 2"
                size="small"
                color="error"
                title="Eliminar"
                @click="deleteType(item)"
              >
                <VIcon icon="ri-delete-bin-line" />
              </IconBtn>
            </td>
          </tr>
        </tbody>
      </VTable>
    </VCard>

    <VDialog
      v-model="isDialogVisible"
      max-width="500"
    >
      <VCard>
        <VCardTitle class="d-flex align-center justify-space-between pa-5">
          <span>{{ editingId ? 'Editar Cliente' : 'Crear Cliente' }}</span>
          <IconBtn @click="isDialogVisible = false">
            <VIcon icon="ri-close-line" />
          </IconBtn>
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-5">
          <VAlert
            v-if="errorMsg"
            type="error"
            variant="tonal"
            density="compact"
            class="mb-4"
            closable
            @click:close="errorMsg = ''"
          >
            {{ errorMsg }}
          </VAlert>

          <VRow>
            <VCol cols="12">
              <VTextField
                v-model="typeName"
                label="Nombre"
                placeholder="Ej: Cliente Cashea, Mayorista, VIP"
                autofocus
                @keyup.enter="saveType"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="typeDesc"
                label="Descripción (opcional)"
                placeholder="Ej: Compras por cuotas / precio especial"
                @keyup.enter="saveType"
              />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4">
          <VSpacer />
          <VBtn
            variant="outlined"
            color="secondary"
            @click="isDialogVisible = false"
          >
            Cancelar
          </VBtn>
          <VBtn
            color="primary"
            :loading="saving"
            @click="saveType"
          >
            {{ editingId ? 'Guardar cambios' : 'Crear Cliente' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
