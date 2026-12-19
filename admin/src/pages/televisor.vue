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
  width: 100dvw;
  height: 100dvh;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  background: radial-gradient(circle at 18% 50%, rgba(131, 222, 95, 0.16), transparent 45%),
              radial-gradient(circle at 88% 20%, rgba(131, 222, 95, 0.1), transparent 35%),
              #0a0d12;
  color: #f4f6f9;
  overflow: hidden;
  padding: clamp(12px, 2.2vh, 32px) clamp(16px, 3vw, 52px) clamp(8px, 1.6vh, 22px);
}

.tv-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
  padding-bottom: clamp(8px, 1.5vh, 20px);
  border-bottom: 1px solid rgba(131, 222, 95, 0.22);
}

.tv-header :deep(img) {
  height: clamp(24px, 4.2vh, 48px) !important;
  width: auto !important;
}

.tv-subtitle {
  font-size: clamp(0.75rem, min(1vw, 1.7vh), 1.05rem);
  color: #9aa5b5;
  padding-left: clamp(10px, 1vw, 16px);
  border-left: 2px solid rgba(131, 222, 95, 0.5);
}

.tv-rate-chip {
  display: inline-flex;
  align-items: center;
  gap: clamp(6px, 0.7vw, 10px);
  padding: clamp(4px, 0.75vh, 9px) clamp(10px, 1.2vw, 18px);
  border-radius: 999px;
  font-size: clamp(0.75rem, min(1.05vw, 1.75vh), 1.1rem);
  background: rgba(131, 222, 95, 0.14);
  border: 1px solid rgba(131, 222, 95, 0.45);
  color: #eafce3;
  white-space: nowrap;
}

.tv-dot {
  width: clamp(7px, 0.9vh, 11px);
  height: clamp(7px, 0.9vh, 11px);
  border-radius: 50%;
  background: #83de5f;
  box-shadow: 0 0 12px #83de5f;
}

.tv-counter {
  font-size: clamp(0.78rem, min(1.1vw, 1.85vh), 1.15rem);
  font-weight: 700;
  color: #83de5f;
  padding: clamp(4px, 0.65vh, 7px) clamp(10px, 1vw, 14px);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.06);
  white-space: nowrap;
}

.tv-main {
  flex: 1 1 0%;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 0;
  overflow: hidden;
  padding: clamp(10px, 1.8vh, 26px) 0;
}

.tv-center {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.tv-slide {
  display: grid;
  grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.15fr);
  gap: clamp(18px, 3vw, 56px);
  align-items: center;
  width: 100%;
  height: 100%;
  min-height: 0;
  overflow: hidden;
}

.tv-image-side {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  min-height: 0;
  min-width: 0;
}

.tv-image-frame {
  width: 100%;
  height: 100%;
  max-height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle at 50% 48%, rgba(255, 255, 255, 0.08) 0%, rgba(16, 22, 30, 0.88) 72%);
  border: 1px solid rgba(131, 222, 95, 0.28);
  border-radius: clamp(16px, 2.2vh, 28px);
  padding: clamp(10px, 2vh, 28px);
  overflow: hidden;
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55), 0 0 42px rgba(131, 222, 95, 0.1);
}

.tv-product-img {
  width: 100%;
  height: 100%;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  object-position: center;
  image-rendering: auto;
  transform: translateZ(0);
  backface-visibility: hidden;
  filter: contrast(1.03) saturate(1.05) drop-shadow(0 18px 34px rgba(0, 0, 0, 0.5));
}

.tv-info-side {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: clamp(6px, 1.35vh, 16px);
  min-width: 0;
  min-height: 0;
  max-height: 100%;
  overflow: hidden;
}

.tv-meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: clamp(6px, 0.8vw, 12px);
}

.tv-badge-pill,
.tv-category-pill,
.tv-stock-pill {
  padding: clamp(3px, 0.6vh, 7px) clamp(10px, 1.1vw, 18px);
  border-radius: 999px;
  font-size: clamp(0.68rem, min(0.95vw, 1.55vh), 0.95rem);
  font-weight: 800;
  letter-spacing: 0.08em;
}

.tv-badge-pill {
  font-weight: 900;
  text-transform: uppercase;
  background: #83de5f;
  color: #0e1a0a;
  box-shadow: 0 0 18px rgba(131, 222, 95, 0.35);
}

.tv-category-pill {
  font-weight: 700;
  text-transform: uppercase;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #e4eaf3;
}

.tv-brand-model {
  display: flex;
  align-items: center;
  gap: clamp(6px, 0.8vw, 12px);
  font-size: clamp(0.82rem, min(1.3vw, 2.2vh), 1.4rem);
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
  font-size: clamp(1.35rem, min(3.4vw, 5.8vh), 4.2rem);
  font-weight: 900;
  line-height: 1.06;
  color: #ffffff;
  text-transform: capitalize;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.tv-product-desc {
  font-size: clamp(0.82rem, min(1.3vw, 2.2vh), 1.45rem);
  line-height: 1.35;
  color: #c2cbd8;
  white-space: pre-line;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.tv-specs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(clamp(112px, 11vw, 180px), 1fr));
  gap: clamp(6px, 0.9vh, 12px);
}

.tv-spec-card {
  display: flex;
  align-items: center;
  gap: clamp(6px, 0.8vw, 12px);
  padding: clamp(5px, 0.9vh, 12px) clamp(8px, 1vw, 16px);
  border-radius: clamp(10px, 1.3vh, 16px);
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(131, 222, 95, 0.22);
  min-width: 0;
}

.tv-spec-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.tv-spec-label {
  font-size: clamp(0.6rem, min(0.75vw, 1.25vh), 0.78rem);
  text-transform: uppercase;
  letter-spacing: 0.07em;
  color: #9aa5b5;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tv-spec-value {
  font-size: clamp(0.78rem, min(1.15vw, 2vh), 1.25rem);
  font-weight: 800;
  color: #f4f6f9;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tv-price-box {
  margin-top: clamp(2px, 0.5vh, 8px);
  padding: clamp(10px, 1.8vh, 24px) clamp(14px, 2.2vw, 32px);
  border-radius: clamp(14px, 2vh, 24px);
  background: linear-gradient(135deg, rgba(131, 222, 95, 0.16), rgba(131, 222, 95, 0.04));
  border: 2px solid rgba(131, 222, 95, 0.55);
  box-shadow: 0 0 36px rgba(131, 222, 95, 0.14);
}

.tv-price-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: clamp(2px, 0.5vh, 6px);
}

.tv-price-label {
  font-size: clamp(0.68rem, min(0.9vw, 1.5vh), 0.9rem);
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
  font-size: clamp(0.8rem, min(1.1vw, 1.8vh), 1.15rem);
  color: #9aa5b5;
  text-decoration: line-through;
  font-weight: 600;
}

.tv-discount-pill {
  padding: 2px clamp(6px, 0.8vw, 12px);
  border-radius: 999px;
  font-size: clamp(0.68rem, min(0.85vw, 1.4vh), 0.85rem);
  font-weight: 800;
  background: #83de5f;
  color: #0e1a0a;
}

.tv-price-primary {
  font-size: clamp(1.75rem, min(4.3vw, 7.2vh), 5rem);
  font-weight: 900;
  line-height: 1;
  color: #83de5f;
}

.tv-price-secondary {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: clamp(8px, 1vw, 14px);
  margin-top: clamp(4px, 0.9vh, 12px);
  font-size: clamp(0.95rem, min(1.9vw, 3.1vh), 2.1rem);
  font-weight: 700;
  color: #f0f5ef;
}

.tv-bcv-tag {
  font-size: clamp(0.62rem, min(0.8vw, 1.35vh), 0.85rem);
  font-weight: 800;
  padding: clamp(2px, 0.4vh, 5px) clamp(6px, 0.8vw, 12px);
  border-radius: 6px;
  background: #83de5f;
  color: #0e1a0a;
  letter-spacing: 0.08em;
}

.tv-footer {
  display: flex;
  flex-direction: column;
  gap: clamp(4px, 0.8vh, 10px);
  flex-shrink: 0;
}

.tv-progress-track {
  width: 100%;
  height: clamp(4px, 0.65vh, 7px);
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
  font-size: clamp(0.72rem, min(0.9vw, 1.5vh), 0.92rem);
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

@media (max-width: 900px), (max-aspect-ratio: 4/3) {
  .tv-screen {
    padding: clamp(10px, 1.8vh, 20px) clamp(12px, 2.5vw, 24px);
  }
  .tv-slide {
    grid-template-columns: 1fr;
    grid-template-rows: minmax(0, 0.42fr) minmax(0, 0.58fr);
    gap: clamp(10px, 1.6vh, 20px);
  }
  .tv-image-frame {
    max-height: 100%;
  }
}
</style>
