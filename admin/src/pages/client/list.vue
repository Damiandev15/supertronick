<script setup>
/* eslint-disable camelcase */
definePage({ meta: { permission: 'list_client' } })

const headers = [
  { title: 'ID', key: 'id' },
  { title: 'Nombre Completo', key: 'full_name' },
  { title: 'Tipo Cliente', key: 'type_client' },
  { title: 'Documento', key: 'n_document' },
  { title: 'Correo', key: 'email' },
  { title: 'Teléfono', key: 'phone' },
  { title: 'Estado', key: 'state' },
  { title: 'Acciones', key: 'action' },
]

const list_clients = ref([])
const currentPage = ref(1)
const totalPage = ref(0)
const searchQuery = ref('')
const loading = ref(false)

const clientTypes = ref([
  { id: 1, name: 'Cliente Final', description: 'Persona natural / consumidor final' },
  { id: 2, name: 'Cliente Empresa', description: 'Empresa o persona jurídica' },
])

// Unified create / edit client dialog
const isClientDialogVisible = ref(false)
const isEditingClient = ref(false)
const editingClientId = ref(null)
const savingClient = ref(false)
const clientError = ref('')

const clientForm = ref({
  type_client: 1,
  name: '',
  surname: '',
  full_name: '',
  type_document: 'Cédula de identidad',
  n_document: '',
  email: '',
  phone: '',
  gender: 'M',
  address: '',
  state: 1,
})

// Client types manager dialog
const isClientTypesDialogVisible = ref(false)
const newTypeName = ref('')
const newTypeDesc = ref('')
const editingTypeId = ref(null)
const savingType = ref(false)
const typeError = ref('')

// Delete client dialog
const isClientDeleteDialogVisible = ref(false)
const client_selected_delete = ref(null)

const isCompanyType = computed(() => Number(clientForm.value.type_client) === 2)

const getClientTypeName = typeId => {
  const found = clientTypes.value.find(t => Number(t.id) === Number(typeId))
  if (found)
    return found.name
  if (Number(typeId) === 1)
    return 'Cliente Final'
  if (Number(typeId) === 2)
    return 'Cliente Empresa'

  return `Tipo #${typeId}`
}

const avatarText = value => {
  if (!value)
    return ''

  return value.split(' ').filter(Boolean).slice(0, 2).map(w => w.charAt(0).toUpperCase()).join('')
}

const list = async () => {
  loading.value = true
  try {
    const resp = await $api(`clients?page=${currentPage.value}&search=${encodeURIComponent(searchQuery.value || '')}`, {
      method: 'GET',
    })

    list_clients.value = resp.clients?.data || []
    totalPage.value = resp.total_page || 0
  }
  catch (error) {
    console.error(error)
  }
  finally {
    loading.value = false
  }
}

const loadClientTypes = async () => {
  try {
    const resp = await $api('client-types', { method: 'GET' })
    if (Array.isArray(resp.client_types) && resp.client_types.length)
      clientTypes.value = resp.client_types
  }
  catch (err) {
    console.error(err)
  }
}

const openCreateClient = () => {
  isEditingClient.value = false
  editingClientId.value = null
  clientError.value = ''
  clientForm.value = {
    type_client: clientTypes.value[0]?.id || 1,
    name: '',
    surname: '',
    full_name: '',
    type_document: 'Cédula de identidad',
    n_document: '',
    email: '',
    phone: '',
    gender: 'M',
    address: '',
    state: 1,
  }
  isClientDialogVisible.value = true
}

const editItem = item => {
  isEditingClient.value = true
  editingClientId.value = item.id
  clientError.value = ''
  clientForm.value = {
    type_client: Number(item.type_client) || 1,
    name: item.name || '',
    surname: item.surname || '',
    full_name: item.full_name || '',
    type_document: item.type_document || (Number(item.type_client) === 2 ? 'RIF' : 'Cédula de identidad'),
    n_document: item.n_document || '',
    email: item.email || '',
    phone: item.phone || '',
    gender: item.gender || 'M',
    address: item.address || '',
    state: Number(item.state) || 1,
  }
  isClientDialogVisible.value = true
}

const saveClient = async () => {
  clientError.value = ''

  const payload = { ...clientForm.value }

  if (isCompanyType.value) {
    if (!payload.full_name?.trim()) {
      clientError.value = 'Debes ingresar la razón social o nombre de la empresa.'

      return
    }
    payload.name = payload.full_name.trim()
    payload.surname = ''
    payload.type_document = payload.type_document || 'RIF'
  }
  else {
    if (!payload.name?.trim()) {
      clientError.value = 'Debes ingresar el nombre del cliente.'

      return
    }
    payload.full_name = `${payload.name.trim()} ${(payload.surname || '').trim()}`.trim()
    payload.type_document = 'Cédula de identidad'
  }

  if (!payload.n_document?.toString().trim()) {
    clientError.value = 'Debes ingresar el número de documento.'

    return
  }

  if (!payload.phone?.toString().trim()) {
    clientError.value = 'Debes ingresar el teléfono.'

    return
  }

  savingClient.value = true
  try {
    const endpoint = isEditingClient.value ? `clients/${editingClientId.value}` : 'clients'
    const method = isEditingClient.value ? 'PATCH' : 'POST'
    const resp = await $api(endpoint, { method, body: payload })

    if (resp.message === 403) {
      clientError.value = resp.message_text || 'Ya existe un cliente con esos datos.'

      return
    }

    isClientDialogVisible.value = false
    await list()
  }
  catch (err) {
    console.error(err)
    clientError.value = err?.data?.message || 'Error al guardar el cliente.'
  }
  finally {
    savingClient.value = false
  }
}

const deleteItem = item => {
  client_selected_delete.value = item
  isClientDeleteDialogVisible.value = true
}

const addDeleteClient = client => {
  list_clients.value = list_clients.value.filter(c => c.id !== client.id)
}

const saveClientType = async () => {
  if (!newTypeName.value.trim()) {
    typeError.value = 'Escribe el nombre del tipo de cliente.'

    return
  }
  savingType.value = true
  typeError.value = ''
  try {
    if (editingTypeId.value) {
      await $api(`client-types/${editingTypeId.value}`, {
        method: 'PUT',
        body: { name: newTypeName.value.trim(), description: newTypeDesc.value.trim() },
      })
    }
    else {
      const resp = await $api('client-types', {
        method: 'POST',
        body: { name: newTypeName.value.trim(), description: newTypeDesc.value.trim() },
      })

      if (isClientDialogVisible.value && resp.client_type?.id)
        clientForm.value.type_client = resp.client_type.id
    }
    newTypeName.value = ''
    newTypeDesc.value = ''
    editingTypeId.value = null
    await loadClientTypes()
  }
  catch (err) {
    typeError.value = err?.data?.message || 'Error al guardar el tipo de cliente.'
  }
  finally {
    savingType.value = false
  }
}

const editClientType = t => {
  editingTypeId.value = t.id
  newTypeName.value = t.name
  newTypeDesc.value = t.description || ''
}

const deleteClientType = async t => {
  if (!confirm(`¿Eliminar el tipo "${t.name}"?`))
    return
  try {
    await $api(`client-types/${t.id}`, { method: 'DELETE' })
    await loadClientTypes()
  }
  catch (err) {
    typeError.value = err?.data?.message || 'No se pudo eliminar este tipo.'
  }
}

watch(currentPage, () => {
  list()
})

onMounted(() => {
  list()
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
              placeholder="Buscar clientes por nombre, documento, correo o teléfono"
              density="compact"
              prepend-inner-icon="ri-search-line"
              clearable
              @keyup.enter="list"
              @click:clear="searchQuery = ''; list()"
            />
          </VCol>
          <VCol
            cols="12"
            md="auto"
            class="d-flex justify-end align-center gap-3 flex-wrap ms-auto"
          >
            <VBtn
              v-if="isPermission('register_client')"
              color="primary"
              prepend-icon="ri-user-add-line"
              @click="openCreateClient"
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
            >
              {{ header.title }}
            </th>
          </tr>
        </thead>

        <tbody>
          <tr v-if="!loading && list_clients.length === 0">
            <td
              colspan="8"
              class="text-center py-8 text-medium-emphasis"
            >
              No hay clientes registrados. Haz clic en <strong>Crear Cliente</strong> para agregar uno.
            </td>
          </tr>
          <tr
            v-for="client in list_clients"
            :key="client.id"
          >
            <td>{{ client.id }}</td>
            <td>
              <div class="d-flex align-center gap-2">
                <VAvatar
                  size="32"
                  color="primary"
                  variant="tonal"
                >
                  <span class="text-caption font-weight-bold">{{ avatarText(client.full_name) }}</span>
                </VAvatar>
                <span class="font-weight-medium">{{ client.full_name }}</span>
              </div>
            </td>
            <td>
              <VChip
                size="small"
                color="primary"
                variant="tonal"
              >
                {{ getClientTypeName(client.type_client) }}
              </VChip>
            </td>
            <td>
              <div class="text-caption text-medium-emphasis">
                {{ client.type_document }}
              </div>
              <div>{{ client.n_document }}</div>
            </td>
            <td>{{ client.email || '—' }}</td>
            <td>{{ client.phone }}</td>
            <td>
              <VChip
                size="small"
                :color="Number(client.state) === 1 ? 'success' : 'error'"
                variant="tonal"
              >
                {{ Number(client.state) === 1 ? 'Activo' : 'Inactivo' }}
              </VChip>
            </td>
            <td>
              <div class="d-flex gap-1">
                <IconBtn
                  v-if="isPermission('edit_client')"
                  size="small"
                  title="Editar cliente"
                  @click="editItem(client)"
                >
                  <VIcon icon="ri-pencil-line" />
                </IconBtn>
                <IconBtn
                  v-if="isPermission('delete_client')"
                  size="small"
                  color="error"
                  title="Eliminar cliente"
                  @click="deleteItem(client)"
                >
                  <VIcon icon="ri-delete-bin-line" />
                </IconBtn>
              </div>
            </td>
          </tr>
        </tbody>
      </VTable>

      <VCardText
        v-if="totalPage > 1"
        class="d-flex justify-center"
      >
        <VPagination
          v-model="currentPage"
          :length="totalPage"
        />
      </VCardText>
    </VCard>

    <!-- Modal unificado Crear / Editar Cliente -->
    <VDialog
      v-model="isClientDialogVisible"
      max-width="640"
      persistent
    >
      <VCard>
        <VCardTitle class="d-flex align-center justify-space-between pa-5">
          <span>{{ isEditingClient ? 'Editar Cliente' : 'Crear Cliente' }}</span>
          <IconBtn @click="isClientDialogVisible = false">
            <VIcon icon="ri-close-line" />
          </IconBtn>
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-5">
          <VAlert
            v-if="clientError"
            type="error"
            variant="tonal"
            density="compact"
            class="mb-4"
            closable
            @click:close="clientError = ''"
          >
            {{ clientError }}
          </VAlert>

          <VRow>
            <VCol
              cols="12"
              class="d-flex align-center gap-2"
            >
              <VSelect
                v-model="clientForm.type_client"
                :items="clientTypes"
                item-title="name"
                item-value="id"
                label="Tipo de cliente"
                class="flex-grow-1"
              />
              <VBtn
                icon="ri-settings-3-line"
                variant="tonal"
                color="primary"
                title="Gestionar tipos de cliente"
                @click="isClientTypesDialogVisible = true"
              />
            </VCol>

            <template v-if="isCompanyType">
              <VCol cols="12">
                <VTextField
                  v-model="clientForm.full_name"
                  label="Razón social / Nombre de empresa"
                  placeholder="Ej: Inversiones Supertronick C.A."
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="clientForm.n_document"
                  label="RIF"
                  placeholder="Ej: J-12345678-9"
                />
              </VCol>
            </template>

            <template v-else>
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="clientForm.name"
                  label="Nombre"
                  placeholder="Ej: José"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="clientForm.surname"
                  label="Apellido"
                  placeholder="Ej: Mendoza"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="clientForm.n_document"
                  label="Cédula de identidad"
                  placeholder="Ej: 12345678"
                />
              </VCol>
            </template>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="clientForm.phone"
                label="Teléfono"
                placeholder="Ej: 04121234567"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="clientForm.email"
                label="Correo electrónico (opcional)"
                type="email"
                placeholder="Ej: cliente@correo.com"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VSelect
                v-model="clientForm.state"
                :items="[
                  { title: 'Activo', value: 1 },
                  { title: 'Inactivo', value: 2 },
                ]"
                label="Estado"
              />
            </VCol>

            <VCol cols="12">
              <VTextField
                v-model="clientForm.address"
                label="Dirección (opcional)"
                placeholder="Ej: Av. Principal, Local 4"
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
            @click="isClientDialogVisible = false"
          >
            Cancelar
          </VBtn>
          <VBtn
            color="primary"
            :loading="savingClient"
            @click="saveClient"
          >
            {{ isEditingClient ? 'Guardar cambios' : 'Crear Cliente' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Modal rápido para crear/editar tipos de cliente -->
    <VDialog
      v-model="isClientTypesDialogVisible"
      max-width="540"
    >
      <VCard title="Gestionar tipos de cliente">
        <VCardText>
          <VAlert
            v-if="typeError"
            type="error"
            variant="tonal"
            density="compact"
            class="mb-3"
            closable
            @click:close="typeError = ''"
          >
            {{ typeError }}
          </VAlert>

          <VRow class="mb-3">
            <VCol
              cols="12"
              sm="5"
            >
              <VTextField
                v-model="newTypeName"
                label="Nombre"
                placeholder="Ej: Mayorista, VIP"
                density="compact"
              />
            </VCol>
            <VCol
              cols="12"
              sm="5"
            >
              <VTextField
                v-model="newTypeDesc"
                label="Descripción (opcional)"
                density="compact"
              />
            </VCol>
            <VCol
              cols="12"
              sm="2"
              class="d-flex align-center"
            >
              <VBtn
                block
                color="primary"
                :loading="savingType"
                @click="saveClientType"
              >
                {{ editingTypeId ? 'OK' : '+' }}
              </VBtn>
            </VCol>
          </VRow>

          <VTable density="compact">
            <thead>
              <tr>
                <th>Tipo</th>
                <th>Descripción</th>
                <th class="text-right">
                  Acciones
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="t in clientTypes"
                :key="t.id"
              >
                <td class="font-weight-semibold">
                  {{ t.name }}
                </td>
                <td class="text-caption text-medium-emphasis">
                  {{ t.description || '—' }}
                </td>
                <td class="text-right text-no-wrap">
                  <IconBtn
                    size="small"
                    @click="editClientType(t)"
                  >
                    <VIcon icon="ri-pencil-line" />
                  </IconBtn>
                  <IconBtn
                    v-if="t.id !== 1 && t.id !== 2"
                    size="small"
                    color="error"
                    @click="deleteClientType(t)"
                  >
                    <VIcon icon="ri-delete-bin-line" />
                  </IconBtn>
                </td>
              </tr>
            </tbody>
          </VTable>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn
            variant="text"
            @click="isClientTypesDialogVisible = false"
          >
            Listo
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <ClientDeleteDialog
      v-if="client_selected_delete"
      v-model:is-dialog-visible="isClientDeleteDialogVisible"
      :client-selected="client_selected_delete"
      @delete-client="addDeleteClient"
    />
  </div>
</template>
