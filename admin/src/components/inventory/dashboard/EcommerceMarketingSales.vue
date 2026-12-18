<script setup>
import accountLogo from '../../../assets/images/cards/accounting-logo.png'
import { useCurrency } from '../../../composables/useCurrency'

const { fetchCurrency, formatBase } = useCurrency()
const sucursales = ref([])

const loadSucursalesReporteSales = async () => {
  try {
    const resp = await $api('kpi/sucursales_reporte_sales', {
      method: 'POST',
      body: {},
      onResponseError({ response }) {
        console.error(response._data.error)
      },
    })

    sucursales.value = resp.sucursales || []
  }
  catch (error) {
    console.error(error)
  }
}

onMounted(() => {
  fetchCurrency()
  loadSucursalesReporteSales()
})
</script>

<template>
  <VCard class="st-sucursal-card">
    <VCarousel
      v-if="sucursales.length > 0"
      :continuous="false"
      :show-arrows="false"
      hide-delimiter-background
      delimiter-icon="ri-circle-fill"
      height="auto"
      class="carousel-delimiter-top-end st-sucursal-carousel"
    >
      <VCarouselItem
        v-for="item in sucursales"
        :key="item.name"
      >
        <VCardItem>
          <VCardTitle class="text-high-emphasis font-weight-bold">
            {{ item.name }}
          </VCardTitle>
          <VCardSubtitle class="text-medium-emphasis">
            Total <strong class="text-primary">{{ formatBase(item.sales_total_sucursal) }}</strong>

            <div
              v-if="item.variation_perncetage_sale_total >= 0"
              class="d-inline-block text-success font-weight-medium ms-2"
            >
              <div class="d-flex align-center">
                +{{ item.variation_perncetage_sale_total }}%
                <VIcon
                  icon="ri-arrow-up-s-line"
                  size="20"
                />
              </div>
            </div>

            <div
              v-if="item.variation_perncetage_sale_total < 0"
              class="d-inline-block text-error font-weight-medium ms-2"
            >
              <div class="d-flex align-center">
                -{{ item.variation_perncetage_sale_total }}%
                <VIcon
                  icon="ri-arrow-down-s-line"
                  size="20"
                />
              </div>
            </div>
          </VCardSubtitle>
        </VCardItem>

        <VCardText class="py-0">
          <div class="d-flex flex-column flex-sm-row gap-6 mb-3">
            <div class="text-center">
              <img
                width="86"
                height="102"
                :src="accountLogo"
                class="rounded"
              >
            </div>
            <div class="flex-grow-1">
              <h6 class="text-h6 text-high-emphasis mb-2">
                {{ item.name }}
              </h6>
              <div>
                <VRow no-gutters>
                  <VCol
                    cols="6"
                    class="text-no-wrap text-xs d-flex align-center gap-x-2 pb-3 pe-2"
                  >
                    <div
                      style="background-color: rgba(var(--v-theme-primary), 0.14);"
                      class="rounded px-2 py-1 text-body-2 text-primary font-weight-semibold"
                    >
                      {{ item.n_sales }}
                    </div>
                    <div class="text-body-2 text-high-emphasis text-truncate">
                      N° de Ventas
                    </div>
                  </VCol>

                  <VCol
                    cols="6"
                    class="text-no-wrap text-xs d-flex align-center gap-x-2 pb-3"
                  >
                    <div
                      style="background-color: rgba(var(--v-theme-primary), 0.14);"
                      class="rounded px-2 py-1 text-body-2 text-primary font-weight-semibold"
                    >
                      {{ item.n_cotizaciones }}
                    </div>
                    <div class="text-body-2 text-high-emphasis text-truncate">
                      N° Cotizaciones
                    </div>
                  </VCol>

                  <VCol
                    cols="6"
                    class="text-no-wrap text-xs d-flex align-center gap-x-2 pb-3 pe-2"
                  >
                    <div
                      style="background-color: rgba(var(--v-theme-primary), 0.14);"
                      class="rounded px-2 py-1 text-body-2 text-primary font-weight-semibold"
                    >
                      {{ formatBase(item.amount_total_payment) }}
                    </div>
                    <div class="text-body-2 text-high-emphasis text-truncate">
                      Pagado
                    </div>
                  </VCol>

                  <VCol
                    cols="6"
                    class="text-no-wrap text-xs d-flex align-center gap-x-2 pb-3"
                  >
                    <div
                      style="background-color: rgba(var(--v-theme-primary), 0.14);"
                      class="rounded px-2 py-1 text-body-2 text-primary font-weight-semibold"
                    >
                      {{ formatBase(item.amount_total_not_payment) }}
                    </div>
                    <div class="text-body-2 text-high-emphasis text-truncate">
                      Adeudado
                    </div>
                  </VCol>
                </VRow>
              </div>
            </div>
          </div>
        </VCardText>
      </VCarouselItem>
    </VCarousel>
  </VCard>
</template>

<style scoped>
.st-sucursal-card {
  background: linear-gradient(135deg, rgba(131, 222, 95, 0.14) 0%, rgb(var(--v-theme-surface)) 55%) !important;
  border: 1px solid rgba(131, 222, 95, 0.35) !important;
}

.st-sucursal-carousel :deep(.v-carousel__controls .v-btn) {
  color: rgba(var(--v-theme-on-surface), 0.35);
}

.st-sucursal-carousel :deep(.v-carousel__controls .v-btn--active) {
  color: rgb(var(--v-theme-primary));
}
</style>
