<script setup>
/* eslint-disable camelcase */
import { useCurrency } from '../composables/useCurrency'

const { currency, fetchCurrency } = useCurrency()

const products = ref([])
const categories = ref([])
const searchQuery = ref('')
const selectedCategory = ref(null)
const currentPage = ref(1)
const totalPage = ref(1)
const totalProducts = ref(0)
const isLoading = ref(false)

const getCasheaPrice = item => {
  const wallet = (item.wallets || []).find(w => Number(w.type_client) === 3)

  return wallet ? Number(wallet.price || 0) : 0
}

const formatBs = amount => {
  const rate = Number(currency.effective_rate || currency.bcv_rate || 0)
  const val = Number(amount || 0) * rate

  return val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatUsd = amount => {
  return Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const getTotalStock = item =>
  (item.warehouses || []).reduce((sum, w) => sum + Number(w.stock || 0), 0)

const avatarText = value => {
  if (!value)
    return ''

  return value.trim().charAt(0).toUpperCase()
}

const loadConfig = async () => {
  try {
    const resp = await $api('products/config', { method: 'GET' })

    categories.value = resp.categories || []
  }
  catch (error) {
    console.log(error)
  }
}

const loadProducts = async () => {
  isLoading.value = true
  try {
    const resp = await $api(`products/index?page=${currentPage.value}`, {
      method: 'POST',
      body: {
        search: searchQuery.value || undefined,
        product_categorie_id: selectedCategory.value || undefined,
      },
    })

    products.value = resp.products?.data || []
    totalPage.value = resp.total_page || 1
    totalProducts.value = resp.total || 0
  }
  catch (error) {
    console.log(error)
  }
  finally {
    isLoading.value = false
  }
}

const searchProducts = () => {
  currentPage.value = 1
  loadProducts()
}

const resetFilters = () => {
  searchQuery.value = ''
  selectedCategory.value = null
  currentPage.value = 1
  loadProducts()
}

watch(currentPage, () => {
  loadProducts()
})

onMounted(async () => {
  await fetchCurrency()
  await loadConfig()
  await loadProducts()
})

definePage({ meta: { permission: 'all' } })
</script>

<template>
  <div>
    <VCard>
      <VCardItem>
        <VCardTitle class="text-h5">
          🏷️ Lista de Precios
        </VCardTitle>
        <VCardSubtitle>
          Consulta rápida de precios en {{ currency.base_currency || 'USD' }} y bolívares (Tasa BCV: Bs. {{ Number(currency.effective_rate || currency.bcv_rate || 0).toFixed(2) }})
        </VCardSubtitle>
      </VCardItem>

      <VCardText>
        <VRow class="align-center mb-4">
          <VCol
            cols="12"
            md="5"
          >
            <VTextField
              v-model="searchQuery"
              label="Buscar producto o SKU"
              placeholder="Ej: Reproductor, DA-273000T..."
              prepend-inner-icon="ri-search-line"
              clearable
              @keyup.enter="searchProducts"
              @click:clear="resetFilters"
            />
          </VCol>
          <VCol
            cols="12"
            md="4"
          >
            <VSelect
              v-model="selectedCategory"
              :items="categories"
              item-title="name"
              item-value="id"
              label="Categoría"
              placeholder="Todas"
              clearable
              @update:model-value="searchProducts"
            />
          </VCol>
          <VCol
            cols="12"
            md="3"
            class="d-flex gap-2"
          >
            <VBtn
              color="primary"
              prepend-icon="ri-search-line"
              @click="searchProducts"
            >
              Buscar
            </VBtn>
            <VBtn
              color="secondary"
              variant="tonal"
              icon="ri-refresh-line"
              title="Limpiar filtros"
              @click="resetFilters"
            />
          </VCol>
        </VRow>

        <div class="d-flex justify-space-between align-center mb-3 text-body-2 text-medium-emphasis">
          <span>Mostrando {{ products.length }} de {{ totalProducts }} productos</span>
        </div>

        <VTable
          hover
          class="text-no-wrap"
        >
          <thead>
            <tr>
              <th>Producto</th>
              <th>SKU</th>
              <th>Categoría</th>
              <th class="text-center">
                Stock
              </th>
              <th class="text-end">
                Cliente Bolívares
              </th>
              <th class="text-end">
                Cliente Divisas
              </th>
              <th class="text-end">
                Cliente Cashea
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="isLoading">
              <td
                colspan="7"
                class="text-center py-6"
              >
                <VProgressCircular
                  indeterminate
                  color="primary"
                />
              </td>
            </tr>
            <tr v-else-if="products.length === 0">
              <td
                colspan="7"
                class="text-center py-6 text-medium-emphasis"
              >
                No se encontraron productos.
              </td>
            </tr>
            <tr
              v-for="item in products"
              v-else
              :key="item.id"
            >
              <td>
                <div class="d-flex align-center gap-3 py-2">
                  <VAvatar
                    size="36"
                    rounded="lg"
                    :color="item.imagen ? '' : 'primary'"
                    :variant="!item.imagen ? 'tonal' : undefined"
                  >
                    <VImg
                      v-if="item.imagen"
                      :src="item.imagen"
                    />
                    <span
                      v-else
                      class="font-weight-semibold"
                    >{{ avatarText(item.title) }}</span>
                  </VAvatar>
                  <span class="font-weight-medium text-wrap">{{ item.title }}</span>
                </div>
              </td>
              <td>
                <VChip
                  size="small"
                  variant="tonal"
                  color="secondary"
                >
                  {{ item.sku }}
                </VChip>
              </td>
              <td>{{ item.product_categorie?.name || '—' }}</td>
              <td class="text-center">
                <VChip
                  v-if="Number(item.disponibilidad) === 2 || getTotalStock(item) > 0"
                  size="small"
                  :color="getTotalStock(item) <= 0 ? 'error' : getTotalStock(item) <= 5 ? 'warning' : 'success'"
                  variant="tonal"
                >
                  {{ getTotalStock(item) }} uds
                </VChip>
                <VChip
                  v-else
                  size="small"
                  color="info"
                  variant="tonal"
                >
                  Ilimitado
                </VChip>
              </td>
              <td class="text-end">
                <div class="font-weight-semibold">
                  $ {{ formatUsd(item.price_general) }}
                </div>
                <div class="text-caption text-success">
                  Bs. {{ formatBs(item.price_general) }}
                </div>
              </td>
              <td class="text-end">
                <div class="font-weight-semibold">
                  $ {{ formatUsd(item.price_company) }}
                </div>
                <div class="text-caption text-success">
                  Bs. {{ formatBs(item.price_company) }}
                </div>
              </td>
              <td class="text-end">
                <div class="font-weight-semibold">
                  $ {{ formatUsd(getCasheaPrice(item)) }}
                </div>
                <div class="text-caption text-success">
                  Bs. {{ formatBs(getCasheaPrice(item)) }}
                </div>
              </td>
            </tr>
          </tbody>
        </VTable>

        <div class="d-flex justify-center mt-4">
          <VPagination
            v-model="currentPage"
            :length="totalPage"
            :total-visible="7"
            rounded="circle"
          />
        </div>
      </VCardText>
    </VCard>
  </div>
</template>
