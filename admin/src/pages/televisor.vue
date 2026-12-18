<script setup>
/* eslint-disable camelcase */
import SupertronickLogo from '../components/SupertronickLogo.vue'
import { useCurrency } from '../composables/useCurrency'
import { $publicApi } from '../utils/publicApi'

definePage({
  meta: {
    layout: 'blank',
    public: true,
  },
})

const { currency, applyCurrencyData, formatPriceWithConversion } = useCurrency()

const products = ref([])

const settings = ref({
  interval_seconds: 10,
  title: 'Supertronick',
  subtitle: 'Elite Sound — Catálogo Destacado',
  show_stock: true,
  show_both_currencies: true,
})

const currentIndex = ref(0)
const progress = ref(0)
const loading = ref(true)

let slideTimer = null
let progressTimer = null
let refreshTimer = null
let catalogChannel = null

const currentProduct = computed(() => {
  if (!products.value.length)
    return null
  
  return products.value[currentIndex.value % products.value.length]
})

const currentPrices = computed(() => {
  if (!currentProduct.value)
    return null

  return formatPriceWithConversion(currentProduct.value.price, currentProduct.value.currency || 'USD')
})

const currentOldPrice = computed(() => {
  if (!currentProduct.value || !currentProduct.value.old_price)
    return null
  const oldVal = Number(currentProduct.value.old_price)
  const currVal = Number(currentProduct.value.price || 0)
  if (!oldVal || oldVal <= currVal)
    return null

  return formatPriceWithConversion(oldVal, currentProduct.value.currency || 'USD').primary
})

const currentDiscountPct = computed(() => {
  if (!currentProduct.value || !currentProduct.value.old_price)
    return 0
  const oldVal = Number(currentProduct.value.old_price)
  const currVal = Number(currentProduct.value.price || 0)
  if (!oldVal || oldVal <= currVal)
    return 0

  return Math.round(((oldVal - currVal) / oldVal) * 100)
})

const currentSpecItems = computed(() => {
  const s = currentProduct.value?.specs || {}
  const items = []

  if (s.rms_watts)
    items.push({ icon: 'ri-flashlight-line', label: 'Potencia RMS', value: s.rms_watts })
  if (s.peak_watts)
    items.push({ icon: 'ri-sound-module-line', label: 'Potencia Pico', value: s.peak_watts })
  if (s.impedance)
    items.push({ icon: 'ri-equalizer-line', label: 'Impedancia', value: s.impedance.includes('Ω') ? s.impedance : `${s.impedance} Ω` })
  if (s.channels)
    items.push({ icon: 'ri-git-branch-line', label: 'Canales', value: s.channels })
  if (s.inches)
    items.push({ icon: 'ri-disc-line', label: 'Pulgadas', value: s.inches.includes('"') || s.inches.includes('pulg') ? s.inches : `${s.inches}"` })
  if (s.connectivity)
    items.push({ icon: 'ri-bluetooth-line', label: 'Conectividad', value: s.connectivity })
  if (s.frequency_response)
    items.push({ icon: 'ri-pulse-line', label: 'Frecuencia', value: s.frequency_response })

  return items
})

const startTimers = () => {
  stopTimers()

  const intervalMs = Math.max(3, Number(settings.value.interval_seconds || 10)) * 1000
  const tickMs = 100

  progress.value = 0

  progressTimer = setInterval(() => {
    progress.value = Math.min(100, progress.value + (tickMs / intervalMs) * 100)
  }, tickMs)

  slideTimer = setInterval(() => {
    if (products.value.length > 1)
      currentIndex.value = (currentIndex.value + 1) % products.value.length
    progress.value = 0
  }, intervalMs)
}

const stopTimers = () => {
  if (slideTimer)
    clearInterval(slideTimer)
  if (progressTimer)
    clearInterval(progressTimer)
  slideTimer = null
  progressTimer = null
}

const nextSlide = () => {
  if (products.value.length > 1) {
    currentIndex.value = (currentIndex.value + 1) % products.value.length
    startTimers()
  }
}

const prevSlide = () => {
  if (products.value.length > 1) {
    currentIndex.value = (currentIndex.value - 1 + products.value.length) % products.value.length
    startTimers()
  }
}

const loadTvData = async () => {
  try {
    const resp = await $publicApi('public/televisor', { method: 'GET' })

    products.value = resp.products || []
    if (resp.settings)
      settings.value = { ...settings.value, ...resp.settings }
    if (resp.currency)
      applyCurrencyData(resp.currency)
    if (currentIndex.value >= products.value.length)
      currentIndex.value = 0
  }
  catch (err) {
    console.error('Error loading TV data:', err)
  }
  finally {
    loading.value = false
  }
}

onMounted(async () => {
  await loadTvData()
  startTimers()

  // Refresh products & BCV rate every 5 seconds automatically (real-time sync across TVs/devices)
  refreshTimer = setInterval(loadTvData, 5000)

  // Instant update when edited/reordered in the dashboard on the same browser
  if (typeof BroadcastChannel !== 'undefined') {
    catalogChannel = new BroadcastChannel('supertronick-catalog')
    catalogChannel.onmessage = () => {
      loadTvData()
    }
  }
})

onBeforeUnmount(() => {
  stopTimers()
  if (refreshTimer)
    clearInterval(refreshTimer)
  if (catalogChannel) {
    catalogChannel.close()
    catalogChannel = null
  }
})
</script>

<template>
  <div class="tv-screen">
    <!-- Top bar -->
    <header class="tv-header">
      <div class="d-flex align-center gap-4">
        <SupertronickLogo
          :height="42"
          force-light
        />
        <div
          v-if="settings.subtitle"
          class="tv-subtitle d-none d-md-block"
        >
          {{ settings.subtitle }}
        </div>
      </div>

      <div class="d-flex align-center gap-4">
        <div class="tv-rate-chip">
          <span class="tv-dot" />
          Tasa BCV: <strong>Bs. {{ Number(currency.effective_rate || 0).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
        </div>
        <div
          v-if="products.length > 0"
          class="tv-counter"
        >
          {{ currentIndex + 1 }} / {{ products.length }}
        </div>
      </div>
    </header>

    <!-- Main Showcase -->
    <main class="tv-main">
      <div
        v-if="loading"
        class="tv-center"
      >
        <VProgressCircular
          indeterminate
          color="primary"
          size="72"
        />
      </div>

      <div
        v-else-if="!currentProduct"
        class="tv-center text-center"
      >
        <VIcon
          icon="ri-tv-2-line"
          size="96"
          color="primary"
        />
        <h2 class="text-h3 text-white font-weight-bold mt-4">
          Sin productos configurados para Televisor
        </h2>
        <p class="text-h6 text-grey-lighten-1 mt-2">
          Activa la opción "Mostrar en TV" en el módulo Landing Page del panel administrativo.
        </p>
      </div>

      <Transition
        v-else
        name="tv-fade"
        mode="out-in"
      >
        <div
          :key="currentProduct.id"
          class="tv-slide"
        >
          <!-- Photo side -->
          <div class="tv-image-side">
            <div class="tv-image-frame">
              <img
                v-if="currentProduct.image_url"
                :src="currentProduct.image_url"
                :alt="currentProduct.name"
                class="tv-product-img"
                decoding="sync"
                loading="eager"
              >
              <VIcon
                v-else
                icon="ri-speaker-3-line"
                size="140"
                color="primary"
              />
            </div>
          </div>

          <!-- Details side -->
          <div class="tv-info-side">
            <!-- Badges row -->
            <div class="tv-meta-row">
              <div
                v-if="currentProduct.badge"
                class="tv-badge-pill"
              >
                {{ currentProduct.badge }}
              </div>
              <div
                v-if="currentProduct.category"
                class="tv-category-pill"
              >
                {{ currentProduct.category }}
              </div>
              <div
                v-if="settings.show_stock"
                class="tv-stock-pill"
                :class="currentProduct.stock > 0 ? 'in-stock' : 'out-stock'"
              >
                {{ currentProduct.stock > 0 ? `DISPONIBLE • ${currentProduct.stock} EN STOCK` : 'AGOTADO' }}
              </div>
            </div>

            <!-- Brand & Model -->
            <div
              v-if="currentProduct.brand || currentProduct.model"
              class="tv-brand-model"
            >
              <span v-if="currentProduct.brand">{{ currentProduct.brand }}</span>
              <span
                v-if="currentProduct.brand && currentProduct.model"
                class="tv-sep"
              >•</span>
              <span
                v-if="currentProduct.model"
                class="tv-model-text"
              >Modelo {{ currentProduct.model }}</span>
            </div>

            <h1 class="tv-product-name">
              {{ currentProduct.name }}
            </h1>

            <p class="tv-product-desc">
              {{ currentProduct.description || 'Calidad garantizada Supertronick — Elite Sound.' }}
            </p>

            <!-- Audio Technical Specs -->
            <div
              v-if="currentSpecItems.length"
              class="tv-specs-grid"
            >
              <div
                v-for="spec in currentSpecItems"
                :key="spec.label"
                class="tv-spec-card"
              >
                <VIcon
                  :icon="spec.icon"
                  size="22"
                  color="primary"
                />
                <div class="tv-spec-text">
                  <span class="tv-spec-label">{{ spec.label }}</span>
                  <span class="tv-spec-value">{{ spec.value }}</span>
                </div>
              </div>
            </div>

            <div class="tv-price-box">
              <div class="tv-price-header">
                <div class="tv-price-label">
                  PRECIO
                </div>
                <div
                  v-if="currentOldPrice"
                  class="tv-old-price-wrap"
                >
                  <span class="tv-old-price">{{ currentOldPrice }}</span>
                  <span class="tv-discount-pill">-{{ currentDiscountPct }}%</span>
                </div>
              </div>
              <div class="tv-price-primary">
                {{ currentPrices.primary }}
              </div>
              <div
                v-if="settings.show_both_currencies"
                class="tv-price-secondary"
              >
                {{ currentPrices.secondary }}
                <span class="tv-bcv-tag">TASA BCV</span>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </main>

    <!-- Footer progress bar & subtle controls -->
    <footer class="tv-footer">
      <div class="tv-progress-track">
        <div
          class="tv-progress-fill"
          :style="{ width: `${progress}%` }"
        />
      </div>

      <div class="tv-footer-meta">
        <span>Cambio automático cada {{ settings.interval_seconds }}s</span>
        <div class="d-flex gap-2">
          <VBtn
            icon="ri-arrow-left-s-line"
            variant="text"
            color="white"
            size="small"
            @click="prevSlide"
          />
          <VBtn
            icon="ri-arrow-right-s-line"
            variant="text"
            color="white"
            size="small"
            @click="nextSlide"
          />
          <VBtn
            icon="ri-home-4-line"
            variant="text"
            color="white"
            size="small"
            to="/"
          />
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.tv-screen {
  position: fixed;
  inset: 0;
  display: flex;
  flex-direction: column;
  background: radial-gradient(circle at 18% 50%, rgba(131, 222, 95, 0.16), transparent 45%),
              radial-gradient(circle at 88% 20%, rgba(131, 222, 95, 0.1), transparent 35%),
              #0a0d12;
  color: #f4f6f9;
  overflow: hidden;
  padding: 28px 44px 20px;
}

.tv-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 18px;
  border-bottom: 1px solid rgba(131, 222, 95, 0.22);
}

.tv-subtitle {
  font-size: 1rem;
  color: #9aa5b5;
  padding-left: 16px;
  border-left: 2px solid rgba(131, 222, 95, 0.5);
}

.tv-rate-chip {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 8px 18px;
  border-radius: 999px;
  font-size: 1.05rem;
  background: rgba(131, 222, 95, 0.14);
  border: 1px solid rgba(131, 222, 95, 0.45);
  color: #eafce3;
}

.tv-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #83de5f;
  box-shadow: 0 0 12px #83de5f;
}

.tv-counter {
  font-size: 1.1rem;
  font-weight: 700;
  color: #83de5f;
  padding: 6px 14px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.06);
}

.tv-main {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 0;
  padding: 24px 0;
}

.tv-center {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.tv-slide {
  display: grid;
  grid-template-columns: 1fr 1.1fr;
  gap: 56px;
  align-items: center;
  width: 100%;
  height: 100%;
  max-height: 100%;
}

.tv-image-side {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100%;
  min-height: 0;
}

.tv-image-frame {
  width: 100%;
  height: 100%;
  max-height: 70vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(131, 222, 95, 0.25);
  border-radius: 28px;
  overflow: hidden;
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55), 0 0 40px rgba(131, 222, 95, 0.08);
}

.tv-product-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  padding: 20px;
  image-rendering: -webkit-optimize-contrast;
  image-rendering: auto;
  filter: drop-shadow(0 18px 36px rgba(0, 0, 0, 0.55));
}

.tv-info-side {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 14px;
  min-width: 0;
}

.tv-meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.tv-badge-pill {
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 0.85rem;
  font-weight: 900;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  background: #83de5f;
  color: #0e1a0a;
  box-shadow: 0 0 18px rgba(131, 222, 95, 0.35);
}

.tv-category-pill {
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #e4eaf3;
}

.tv-brand-model {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: clamp(1rem, 1.5vw, 1.3rem);
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #83de5f;
}

.tv-sep {
  opacity: 0.5;
}

.tv-model-text {
  color: #c2cbd8;
  font-weight: 600;
}

.tv-stock-pill {
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 0.85rem;
  font-weight: 800;
  letter-spacing: 0.08em;
}

.tv-stock-pill.in-stock {
  background: rgba(131, 222, 95, 0.16);
  color: #83de5f;
  border: 1px solid rgba(131, 222, 95, 0.5);
}

.tv-stock-pill.out-stock {
  background: rgba(255, 77, 73, 0.2);
  color: #ff8683;
  border: 1px solid rgba(255, 77, 73, 0.5);
}

.tv-product-name {
  font-size: clamp(2rem, 4vw, 3.6rem);
  font-weight: 900;
  line-height: 1.06;
  color: #ffffff;
  text-transform: capitalize;
}

.tv-product-desc {
  font-size: clamp(1rem, 1.5vw, 1.3rem);
  line-height: 1.4;
  color: #c2cbd8;
  white-space: pre-line;
  max-height: 14vh;
  overflow: hidden;
}

.tv-specs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 10px;
}

.tv-spec-card {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(131, 222, 95, 0.22);
}

.tv-spec-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.tv-spec-label {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #9aa5b5;
  font-weight: 600;
}

.tv-spec-value {
  font-size: clamp(0.95rem, 1.3vw, 1.18rem);
  font-weight: 800;
  color: #f4f6f9;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tv-price-box {
  margin-top: 4px;
  padding: 20px 28px;
  border-radius: 22px;
  background: linear-gradient(135deg, rgba(131, 222, 95, 0.16), rgba(131, 222, 95, 0.04));
  border: 2px solid rgba(131, 222, 95, 0.55);
  box-shadow: 0 0 36px rgba(131, 222, 95, 0.14);
}

.tv-price-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 6px;
}

.tv-price-label {
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.16em;
  color: #9ce47d;
}

.tv-old-price-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
}

.tv-old-price {
  font-size: 1.05rem;
  color: #9aa5b5;
  text-decoration: line-through;
  font-weight: 600;
}

.tv-discount-pill {
  padding: 2px 10px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 800;
  background: #83de5f;
  color: #0e1a0a;
}

.tv-price-primary {
  font-size: clamp(2.6rem, 5vw, 4.4rem);
  font-weight: 900;
  line-height: 1;
  color: #83de5f;
}

.tv-price-secondary {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-top: 10px;
  font-size: clamp(1.3rem, 2.2vw, 2rem);
  font-weight: 700;
  color: #f0f5ef;
}

.tv-bcv-tag {
  font-size: 0.78rem;
  font-weight: 800;
  padding: 4px 10px;
  border-radius: 6px;
  background: #83de5f;
  color: #0e1a0a;
  letter-spacing: 0.08em;
}

.tv-footer {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.tv-progress-track {
  width: 100%;
  height: 6px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.12);
  overflow: hidden;
}

.tv-progress-fill {
  height: 100%;
  background: #83de5f;
  box-shadow: 0 0 12px #83de5f;
  transition: width 0.1s linear;
}

.tv-footer-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  color: #8e99aa;
}

.tv-fade-enter-active,
.tv-fade-leave-active {
  transition: opacity 0.45s ease, transform 0.45s ease;
}

.tv-fade-enter-from {
  opacity: 0;
  transform: translateX(30px);
}

.tv-fade-leave-to {
  opacity: 0;
  transform: translateX(-30px);
}

@media (max-width: 960px) {
  .tv-screen {
    padding: 16px 20px;
  }
  .tv-slide {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  .tv-image-frame {
    max-height: 36vh;
  }
}
</style>
