<script setup>
    import { useCurrency } from '@/composables/useCurrency'

    const { currency, fetchCurrency, formatBase } = useCurrency()
    const statisticsWithImages = ref([])
    const statisticsVertical = ref([])
    const infoData = ref(null)
    const asesorData = ref(null)
    const lowStockAlerts = ref([])
    definePage({
        meta: {
          permission: 'all'
        },
    })

    const buildStats = () => {
      if (infoData.value) {
        const resp = infoData.value
        statisticsVertical.value = [
          {
            title: 'Ventas Totales',
            subtitle: 'Mes actual',
            color: 'primary',
            icon: 'ri-shopping-cart-line',
            stats: formatBase(resp.total_sales_month_current),
            change: resp.variation_percentage_total_sales,
          },
          {
            title: resp.sucursales_most_sales_month_current ? resp.sucursales_most_sales_month_current.sucursale_most_sales : 'Sin sucursal',
            subtitle: 'Sucursal líder',
            color: 'success',
            icon: 'ri-handbag-line',
            stats: formatBase(resp.sucursales_most_sales_month_current ? resp.sucursales_most_sales_month_current.total_sales : 0),
            change: resp.variation_percentage_sucursal_most_sale,
          },
          {
            title: 'Compras Totales',
            subtitle: 'Mes actual',
            color: 'secondary',
            icon: 'ri-truck-line',
            stats: formatBase(resp.purchase_total_month_current),
            change: resp.variation_percentage_purchase,
          },
        ]
      }
      if (asesorData.value) {
        const resp = asesorData.value
        statisticsWithImages.value = [
          {
            title: 'Asesor Comercial',
            subtitle: resp.asesores_m_most_sales_month_current ? resp.asesores_m_most_sales_month_current.asesor_full_name : 'No hay',
            stats: formatBase(resp.asesores_m_most_sales_month_current ? resp.asesores_m_most_sales_month_current.total_sales : 0),
            change: resp.variation_percentage_asesor_m_most_sales,
            image: 'https://cdn-icons-png.flaticon.com/512/3271/3271504.png',
            imgWidth: 99,
            color: 'primary',
          },
          {
            title: 'Asesora Comercial',
            subtitle: resp.asesores_f_most_sales_month_current ? resp.asesores_f_most_sales_month_current.asesor_full_name : 'No hay',
            stats: formatBase(resp.asesores_f_most_sales_month_current ? resp.asesores_f_most_sales_month_current.total_sales : 0),
            change: resp.variation_percentage_asesor_f_most_sales,
            image: 'https://cdn-icons-png.flaticon.com/512/3271/3271502.png',
            imgWidth: 85,
            color: 'success',
          },
        ]
      }
    }

    const information_general = async() => {
      try {
        const resp = await $api("kpi/information_general",{
            method: 'POST',
            body:{},
            onResponseError({response}){
                console.log(response._data.error);
            }
        })
        infoData.value = resp
        buildStats()
      } catch (error) {
        console.log(error);
      }
    }

    const asesor_most_sales = async() => {
      try {
        const resp = await $api("kpi/asesor_most_sales",{
            method: 'POST',
            body:{},
            onResponseError({response}){
                console.log(response._data.error);
            }
        })
        asesorData.value = resp
        buildStats()
      } catch (error) {
        console.log(error);
      }
    }

    watch(() => [currency.base_currency, currency.effective_rate], () => {
      buildStats()
    })

    const loadLowStock = async () => {
      try {
        const resp = await $api("kpi/low-stock", { method: 'GET' })
        lowStockAlerts.value = resp.alerts || []
      } catch (error) {
        console.log(error)
      }
    }

    onMounted(() => {
      fetchCurrency()
      information_general()
      asesor_most_sales()
      loadLowStock()
    })
</script>
<template>
    <div>
        <VRow class="match-height" v-if="isPermission('dashboard')">
            <VCol
              v-for="statistics in statisticsVertical"
              :key="statistics.title"
              cols="12"
              sm="6"
              md="2"
            >
              <CardStatisticsVertical2 v-bind="statistics" />
            </VCol>

            <!-- 👉 Images Cards -->
            <VCol
                v-for="statistics in statisticsWithImages"
                :key="statistics.title"
                cols="12"
                sm="6"
                md="3"
            >
                <CardStatisticsWithImages2 v-bind="statistics" />
            </VCol>
            
            

            <!-- 👉 Total Visits -->
            <VCol
                cols="12"
                md="3"
                sm="6"
            >
                <EcommerceTotalVisits />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <EcommerceMarketingSales />
            </VCol>

            <VCol
                cols="12"
                md="3"
                sm="6"
            >
                <CrmCongratulationsNorris />
            </VCol>

            <!-- 👉 Weekly Sales -->
            <VCol
                cols="12"
                md="6"
            >
                <AnalyticsWeeklySales />
            </VCol>

            <!-- 👉 Top Referral Sources -->
            <VCol
              cols="12"
              md="6"
            >
              <EcommerceTopReferralSources />
            </VCol>

            <VCol cols="12">
              <VCard v-if="lowStockAlerts.length > 0">
                <VCardTitle class="pa-5 pb-2 d-flex align-center gap-2">
                  <VIcon
                    icon="ri-error-warning-line"
                    color="warning"
                  />
                  <span>Alertas de Stock Bajo</span>
                  <VChip
                    size="small"
                    color="warning"
                    variant="tonal"
                    class="ms-2"
                  >
                    {{ lowStockAlerts.length }}
                  </VChip>
                </VCardTitle>
                <VTable density="compact">
                  <thead>
                    <tr>
                      <th>SKU</th>
                      <th>Producto</th>
                      <th>Precio</th>
                      <th class="text-right">
                        Stock Actual
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="item in lowStockAlerts"
                      :key="item.id"
                    >
                      <td class="text-medium-emphasis">
                        {{ item.sku || '—' }}
                      </td>
                      <td class="font-weight-semibold">
                        {{ item.title }}
                      </td>
                      <td>{{ formatBase(item.price_general) }}</td>
                      <td class="text-right">
                        <VChip
                          size="x-small"
                          :color="Number(item.total_stock) <= 0 ? 'error' : 'warning'"
                          variant="tonal"
                        >
                          {{ item.total_stock }} uds
                        </VChip>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCard>
            </VCol>

        </VRow>
    </div>
</template>