import { $publicApi } from '@/utils/publicApi'

const state = reactive({
  loaded: false,
  loading: false,
  base_currency: 'USD',
  secondary_currency: 'VES',
  bcv_rate: 1,
  manual_rate: null,
  effective_rate: 1,
  auto_bcv: true,
  last_synced_at: null,
  source: 'BCV (DolarApi)',
})

let inflightPromise = null

export function useCurrency() {
  const fetchCurrency = async (force = false) => {
    if (state.loaded && !force)
      return state

    if (inflightPromise && !force)
      return inflightPromise

    state.loading = true
    inflightPromise = $publicApi('public/currency', { method: 'GET' })
      .then(data => {
        Object.assign(state, data, { loaded: true })

        return state
      })
      .catch(err => {
        console.error('Error fetching currency rate:', err)

        return state
      })
      .finally(() => {
        state.loading = false
        inflightPromise = null
      })

    return inflightPromise
  }

  const applyCurrencyData = data => {
    if (data)
      Object.assign(state, data, { loaded: true })
  }

  const usdToVes = amount => {
    const num = Number(amount) || 0
    const rate = Number(state.effective_rate) || 1

    return Number((num * rate).toFixed(2))
  }

  const vesToUsd = amount => {
    const num = Number(amount) || 0
    const rate = Number(state.effective_rate) || 1
    if (rate <= 0)
      return 0

    return Number((num / rate).toFixed(2))
  }

  const formatUSD = amount => {
    const num = Number(amount) || 0

    return `$ ${num.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
  }

  const formatVES = amount => {
    const num = Number(amount) || 0

    return `Bs. ${num.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
  }

  const currencySymbol = computed(() => (state.base_currency === 'VES' ? 'Bs.' : '$'))

  const formatBase = amount => {
    const num = Number(amount) || 0
    if (state.base_currency === 'VES')
      return formatVES(usdToVes(num))

    return formatUSD(num)
  }

  const formatPriceWithConversion = (amount, currency = 'USD') => {
    const num = Number(amount) || 0
    if (currency === 'VES') {
      return {
        primary: formatVES(num),
        secondary: formatUSD(vesToUsd(num)),
        primaryCurrency: 'VES',
        secondaryCurrency: 'USD',
      }
    }

    return {
      primary: formatUSD(num),
      secondary: formatVES(usdToVes(num)),
      primaryCurrency: 'USD',
      secondaryCurrency: 'VES',
    }
  }

  return {
    currency: state,
    currencySymbol,
    fetchCurrency,
    applyCurrencyData,
    usdToVes,
    vesToUsd,
    formatUSD,
    formatVES,
    formatBase,
    formatPriceWithConversion,
  }
}
