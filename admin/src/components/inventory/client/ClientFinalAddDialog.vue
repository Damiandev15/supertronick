<script setup>
/* eslint-disable camelcase */
const props = defineProps({
  isDialogVisible: {
    type: Boolean,
    required: true,
  },
})

const emit = defineEmits([
  'update:isDialogVisible',
  'addClient',
])

const clientTypes = [
  { id: 1, name: 'Cliente Bolivares' },
  { id: 2, name: 'Cliente Divisas' },
  { id: 3, name: 'Cliente Cashea' },
]

const name = ref('')
const surname = ref('')
const nDocument = ref('')
const phone = ref('')
const typeClient = ref(1)

const warning = ref(null)
const errorExits = ref(null)
const success = ref(null)
const saving = ref(false)

const store = async () => {
  warning.value = null
  errorExits.value = null
  success.value = null

  if (!name.value.trim()) {
    warning.value = 'Se debe llenar el nombre del cliente.'

    return
  }
  if (!surname.value.trim()) {
    warning.value = 'Se debe llenar el apellido del cliente.'

    return
  }
  if (!nDocument.value.trim()) {
    warning.value = 'Se debe llenar la cédula de identidad.'

    return
  }
  if (!phone.value.trim()) {
    warning.value = 'Se debe llenar el número de teléfono.'

    return
  }

  saving.value = true
  try {
    const resp = await $api('clients', {
      method: 'POST',
      body: {
        name: name.value.trim(),
        surname: surname.value.trim(),
        full_name: `${name.value.trim()} ${surname.value.trim()}`,
        phone: phone.value.trim(),
        email: null,
        type_document: 'Cédula de identidad',
        n_document: nDocument.value.trim(),
        type_client: typeClient.value,
        gender: 'M',
        address: '',
        ubigeo_region: '',
        ubigeo_provincia: '',
        ubigeo_distrito: '',
        region: '',
        provincia: '',
        distrito: '',
        state: 1,
      },
      onResponseError({ response }) {
        errorExits.value = response?._data?.error || 'Error al registrar el cliente.'
      },
    })

    if (resp.message == 403) {
      errorExits.value = resp.message_text || 'El cliente ya existe.'

      return
    }

    success.value = 'El cliente se ha registrado correctamente.'
    emit('addClient', resp.client)
    name.value = ''
    surname.value = ''
    nDocument.value = ''
    phone.value = ''
    typeClient.value = 1
    emit('update:isDialogVisible', false)
  }
  catch (error) {
    console.error(error)
  }
  finally {
    saving.value = false
  }
}

const onFormReset = () => {
  emit('update:isDialogVisible', false)
}

const dialogVisibleUpdate = val => {
  emit('update:isDialogVisible', val)
}
</script>

<template>
  <VDialog
    max-width="560"
    :model-value="props.isDialogVisible"
    @update:model-value="dialogVisibleUpdate"
  >
    <VCard class="pa-sm-8 pa-4">
      <DialogCloseBtn
        variant="text"
        size="default"
        @click="onFormReset"
      />

      <VCardText class="pt-4">
        <div class="text-center pb-5">
          <h4 class="text-h4 mb-1">
            Agregar Cliente
          </h4>
        </div>

        <VForm @submit.prevent="store">
          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="name"
                label="Nombre"
                placeholder="Ej: José"
                autofocus
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="surname"
                label="Apellido"
                placeholder="Ej: Mendoza"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="nDocument"
                label="Cédula de Identidad"
                placeholder="Ej: 12345678"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="phone"
                label="Número de teléfono"
                placeholder="Ej: 04121234567"
              />
            </VCol>

            <VCol cols="12">
              <VSelect
                v-model="typeClient"
                :items="clientTypes"
                item-title="name"
                item-value="id"
                label="Tipo de cliente"
              />
            </VCol>

            <VCol
              v-if="warning"
              cols="12"
            >
              <VAlert
                color="warning"
                variant="tonal"
                density="compact"
                closable
                close-label="Cerrar alerta"
              >
                {{ warning }}
              </VAlert>
            </VCol>

            <VCol
              v-if="errorExits"
              cols="12"
            >
              <VAlert
                color="error"
                variant="tonal"
                density="compact"
                closable
                close-label="Cerrar alerta"
              >
                {{ errorExits }}
              </VAlert>
            </VCol>

            <VCol
              cols="12"
              class="d-flex flex-wrap justify-center gap-4 pt-4"
            >
              <VBtn
                type="submit"
                color="primary"
                :loading="saving"
              >
                Guardar
              </VBtn>

              <VBtn
                color="secondary"
                variant="outlined"
                @click="onFormReset"
              >
                Cancelar
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>
    </VCard>
  </VDialog>
</template>
