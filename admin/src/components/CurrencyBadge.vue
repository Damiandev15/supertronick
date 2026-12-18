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
  <div class="d-flex align-center gap-1 mt-1 text-caption text-primary">
    <VIcon
      icon="ri-exchange-dollar-line"
      size="14"
    />
    <span>{{ label }}:</span>
    <strong>{{ formatVES(vesAmount) }}</strong>
    <span class="text-medium-emphasis">(Tasa: {{ Number(currency.effective_rate || 0).toFixed(2) }})</span>
  </div>
</template>
