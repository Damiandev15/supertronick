<script setup>
import { useCurrency } from '@/composables/useCurrency'

const props = defineProps({
  amount: {
    type: [Number, String],
    default: 0,
  },
  label: {
    type: String,
    default: 'Equivalente BCV',
  },
})

const { currency, fetchCurrency, usdToVes, formatVES } = useCurrency()

onMounted(() => {
  fetchCurrency()
})

const vesAmount = computed(() => usdToVes(Number(props.amount) || 0))
</script>

<template>
  <div class="st-currency-badge mt-2">
    <div class="d-flex align-center justify-space-between gap-2">
      <span class="d-inline-flex align-center gap-1 text-caption text-primary font-weight-medium">
        <VIcon
          icon="ri-exchange-dollar-line"
          size="14"
        />
        BCV
      </span>
      <strong class="text-body-2 text-primary font-weight-bold text-no-wrap">
        {{ formatVES(vesAmount) }}
      </strong>
    </div>
    <div class="text-caption text-medium-emphasis text-end st-rate-sub">
      Tasa: {{ Number(currency.effective_rate || 0).toFixed(2) }}
    </div>
  </div>
</template>

<style scoped>
.st-currency-badge {
  padding: 6px 10px;
  border-radius: 8px;
  background: rgba(131, 222, 95, 0.08);
  border: 1px solid rgba(131, 222, 95, 0.24);
}

.st-rate-sub {
  font-size: 0.7rem !important;
  line-height: 1.2;
  margin-top: 2px;
}
</style>
