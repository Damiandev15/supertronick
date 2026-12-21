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
  'importExcelProduct',
])

const FILE_EXCEL = ref(null)
const duplicateAction = ref('skip')
const warning = ref(null)
const error_exits = ref(null)
const success = ref(null)

const isImporting = ref(false)
const isCancelling = ref(false)
const progress = ref(0)
const statusText = ref('')

let abortController = null
let cancelRequested = false
let createdProductIds = []

const resetState = () => {
  FILE_EXCEL.value = null
  warning.value = null
  error_exits.value = null
  success.value = null
  isImporting.value = false
  isCancelling.value = false
  progress.value = 0
  statusText.value = ''
  cancelRequested = false
  createdProductIds = []
}

const loadFile = $event => {
  const file = $event.target.files?.[0]
  if (!file) {
    FILE_EXCEL.value = null

    return
  }

  const validExtensions = ['.xlsx', '.xls', '.csv']
  const fileName = file.name.toLowerCase()
  if (!validExtensions.some(ext => fileName.endsWith(ext))) {
    error_exits.value = 'Solamente se permiten archivos Excel (.xlsx, .xls, .csv)'
    FILE_EXCEL.value = null

    return
  }

  error_exits.value = null
  warning.value = null
  success.value = null
  FILE_EXCEL.value = file
}

const cancelImport = async () => {
  if (!isImporting.value || isCancelling.value)
    return

  cancelRequested = true
  isCancelling.value = true
  statusText.value = 'Cancelando y revirtiendo productos importados...'
  if (abortController)
    abortController.abort()
}

const upload = async () => {
  warning.value = null
  error_exits.value = null
  success.value = null

  if (!FILE_EXCEL.value) {
    warning.value = 'Se debe subir un archivo Excel para la importación'

    return
  }

  isImporting.value = true
  isCancelling.value = false
  cancelRequested = false
  createdProductIds = []
  progress.value = 1
  statusText.value = 'Leyendo archivo Excel...'

  try {
    const formData = new FormData()

    formData.append('excel', FILE_EXCEL.value)

    abortController = new AbortController()

    const parseResp = await $api('products/import-excel/parse', {
      method: 'POST',
      body: formData,
      signal: abortController.signal,
      onResponseError({ response }) {
        error_exits.value = response._data?.error || response._data?.message || 'Error al leer el archivo Excel'
      },
    })

    const rows = parseResp?.rows || []
    const total = rows.length
    if (!total) {
      error_exits.value = 'No se encontraron productos válidos en el archivo.'
      isImporting.value = false

      return
    }

    const batchSize = 5
    let processed = 0
    let totalCreated = 0
    let totalUpdated = 0
    let totalSkipped = 0

    for (let i = 0; i < total; i += batchSize) {
      if (cancelRequested)
        break

      const batch = rows.slice(i, i + batchSize)

      abortController = new AbortController()

      const batchResp = await $api('products/import-excel/batch', {
        method: 'POST',
        body: {
          rows: batch,
          duplicate_action: duplicateAction.value,
        },
        signal: abortController.signal,
        onResponseError({ response }) {
          error_exits.value = response._data?.error || response._data?.message || 'Error al importar lote'
        },
      })

      if (batchResp?.created_ids?.length)
        createdProductIds.push(...batchResp.created_ids)

      totalCreated += batchResp?.created || 0
      totalUpdated += batchResp?.updated || 0
      totalSkipped += batchResp?.skipped || 0
      processed += batch.length

      progress.value = Math.min(100, Math.max(1, Math.round((processed / total) * 100)))
      statusText.value = `Procesando ${processed} de ${total} productos (${progress.value}%)...`
    }

    if (cancelRequested) {
      if (createdProductIds.length > 0) {
        await $api('products/import-excel/rollback', {
          method: 'POST',
          body: { product_ids: createdProductIds },
        })
      }
      progress.value = 0
      statusText.value = ''
      warning.value = 'Importación cancelada. Se eliminaron los productos que se habían importado de este archivo.'
      isImporting.value = false
      isCancelling.value = false
      emit('importExcelProduct', 200)

      return
    }

    progress.value = 100
    statusText.value = 'Importación completada (100%)'
    success.value = `Importación finalizada: ${totalCreated} creados, ${totalUpdated} reemplazados, ${totalSkipped} omitidos.`
    emit('importExcelProduct', 200)
    FILE_EXCEL.value = null
  }
  catch (error) {
    if (cancelRequested || error?.name === 'AbortError') {
      if (createdProductIds.length > 0) {
        await $api('products/import-excel/rollback', {
          method: 'POST',
          body: { product_ids: createdProductIds },
        })
      }
      progress.value = 0
      statusText.value = ''
      warning.value = 'Importación cancelada. Se eliminaron los productos que se habían importado de este archivo.'
      emit('importExcelProduct', 200)
    }
    else if (!error_exits.value) {
      error_exits.value = 'Ocurrió un error inesperado durante la importación.'
    }
  }
  finally {
    isImporting.value = false
    isCancelling.value = false
  }
}

const onFormReset = () => {
  if (isImporting.value)
    return

  resetState()
  emit('update:isDialogVisible', false)
}

const dialogVisibleUpdate = val => {
  if (!val && isImporting.value)
    return

  if (!val)
    resetState()

  emit('update:isDialogVisible', val)
}
</script>

<template>
  <VDialog
    max-width="650"
    :model-value="props.isDialogVisible"
    :persistent="isImporting"
    @update:model-value="dialogVisibleUpdate"
  >
    <VCard class="pa-sm-11 pa-3">
      <DialogCloseBtn
        v-if="!isImporting"
        variant="text"
        size="default"
        @click="onFormReset"
      />

      <VCardText class="pt-5">
        <div class="text-center pb-6">
          <h4 class="text-h4 mb-2">
            Importar Productos desde Excel
          </h4>
          <p class="text-body-2 text-medium-emphasis mb-0">
            Sube un archivo .xlsx, .xls o .csv con los productos a importar
          </p>
        </div>

        <VForm
          class="mt-2"
          @submit.prevent="upload"
        >
          <VRow>
            <VCol
              v-if="warning"
              cols="12"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="warning"
                @click:close="warning = null"
              >
                {{ warning }}
              </VAlert>
            </VCol>

            <VCol
              v-if="error_exits"
              cols="12"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="error"
                @click:close="error_exits = null"
              >
                {{ error_exits }}
              </VAlert>
            </VCol>

            <VCol
              v-if="success"
              cols="12"
            >
              <VAlert
                closable
                close-label="Cerrar alerta"
                color="success"
                @click:close="success = null"
              >
                {{ success }}
              </VAlert>
            </VCol>

            <VCol cols="12">
              <VFileInput
                label="Archivo Excel (.xlsx, .xls, .csv)"
                accept=".xlsx,.xls,.csv"
                :disabled="isImporting"
                @change="loadFile($event)"
              />
            </VCol>

            <VCol cols="12">
              <div class="text-subtitle-2 mb-2">
                Si el SKU ya existe en el sistema:
              </div>
              <VRadioGroup
                v-model="duplicateAction"
                inline
                :disabled="isImporting"
              >
                <VRadio
                  label="Omitir producto"
                  value="skip"
                />
                <VRadio
                  label="Reemplazar por el nuevo"
                  value="replace"
                />
              </VRadioGroup>
            </VCol>

            <VCol
              v-if="isImporting || progress > 0"
              cols="12"
            >
              <div class="d-flex justify-space-between text-caption mb-1">
                <span>{{ statusText }}</span>
                <span class="font-weight-bold">{{ progress }}%</span>
              </div>
              <VProgressLinear
                :model-value="progress"
                color="primary"
                height="12"
                rounded
                striped
              />
            </VCol>

            <VCol
              cols="12"
              class="d-flex flex-wrap justify-center gap-4 mt-2"
            >
              <VBtn
                v-if="!isImporting"
                type="submit"
                color="primary"
                :disabled="!FILE_EXCEL"
              >
                Importar
              </VBtn>

              <VBtn
                v-if="isImporting"
                color="error"
                variant="tonal"
                :loading="isCancelling"
                @click="cancelImport"
              >
                Cancelar Importación
              </VBtn>

              <VBtn
                v-if="!isImporting"
                color="secondary"
                variant="tonal"
                @click="onFormReset"
              >
                Cerrar
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>
    </VCard>
  </VDialog>
</template>
