<script setup>
import { $publicApi } from '../utils/publicApi'
import { useCurrency } from '../composables/useCurrency'
import SupertronickLogo from '../components/SupertronickLogo.vue'

definePage({
  meta: {
    layout: 'blank',
    public: true,
  },
})

const route = useRoute()
const { currency, applyCurrencyData, formatPriceWithConversion } = useCurrency()

const loading = ref(true)
const products = ref([])
const search = ref('')
const selectedCategory = ref('ALL')
const sortBy = ref('featured')
const displayCurrency = ref('USD')
const copiedLink = ref(false)

const whatsapp = ref({ number: '', message: 'Hola, estoy interesado en sus productos de Supertronick.' })
const socialLinks = ref({})

const selectedProduct = ref(null)
const productDialog = ref(false)
const compareItems = ref([])
const compareDialog = ref(false)

const activeSocialItems = computed(() => {
  const s = socialLinks.value || {}

  return [
    { key: 'instagram', label: 'Instagram', icon: 'ri-instagram-line', url: s.instagram },
    { key: 'facebook', label: 'Facebook', icon: 'ri-facebook-circle-line', url: s.facebook },
    { key: 'tiktok', label: 'TikTok', icon: 'ri-tiktok-line', url: s.tiktok },
  ]
})

const categories = computed(() => {
  const set = new Set()

  products.value.forEach(p => {
    if (p.category && String(p.category).trim())
      set.add(String(p.category).trim())
  })

  return ['ALL', ...Array.from(set)]
})

const badgeLabel = badge => {
  if (badge === 'NUEVO')
    return 'NUEVO'
  if (badge === 'MAS_VENDIDO')
    return 'MÁS VENDIDO'
  if (badge === 'OFERTA')
    return 'OFERTA'

  return ''
}

const badgeClass = badge => {
  if (badge === 'OFERTA')
    return 'badge-sale'
  if (badge === 'MAS_VENDIDO')
    return 'badge-hot'

  return 'badge-new'
}

const getDisplayPrice = (item, field = 'price') => {
  const val = item?.[field]
  if (val === null || val === undefined || val === '')
    return null

  const conv = formatPriceWithConversion(val, item.currency || 'USD')
  if (displayCurrency.value === item.currency)
    return { main: conv.primary, alt: conv.secondary }

  return { main: conv.secondary, alt: conv.primary }
}

const normalizedPrice = item => {
  const p = Number(item.price || 0)
  const rate = Number(currency.effective_rate || 1)
  if (item.currency === 'VES')
    return rate > 0 ? p / rate : p

  return p
}

const filteredProducts = computed(() => {
  let list = [...products.value]

  if (selectedCategory.value !== 'ALL')
    list = list.filter(p => (p.category || '').trim() === selectedCategory.value)

  const q = search.value.trim().toLowerCase()
  if (q) {
    list = list.filter(p =>
      (p.name || '').toLowerCase().includes(q)
      || (p.description || '').toLowerCase().includes(q)
      || (p.category || '').toLowerCase().includes(q)
      || (p.brand || '').toLowerCase().includes(q),
    )
  }

  if (sortBy.value === 'price_asc')
    list.sort((a, b) => normalizedPrice(a) - normalizedPrice(b))
  else if (sortBy.value === 'price_desc')
    list.sort((a, b) => normalizedPrice(b) - normalizedPrice(a))

  return list
})

const toggleCompare = item => {
  const exists = compareItems.value.find(p => p.id === item.id)
  if (exists) {
    compareItems.value = compareItems.value.filter(p => p.id !== item.id)

    return
  }
  if (compareItems.value.length >= 2)
    compareItems.value = [compareItems.value[1], item]
  else
    compareItems.value.push(item)
}

const isCompared = id => compareItems.value.some(p => p.id === id)

const hasSpecs = item => {
  if (!item?.specs)
    return false

  return Object.values(item.specs).some(v => v && String(v).trim() !== '')
}

const specRows = item => {
  const s = item?.specs || {}

  return [
    { label: 'Marca / Modelo', value: [item?.brand, item?.model].filter(Boolean).join(' ') },
    { label: 'Potencia RMS', value: s.rms_watts },
    { label: 'Potencia Pico', value: s.peak_watts },
    { label: 'Impedancia', value: s.impedance },
    { label: 'Canales', value: s.channels },
    { label: 'Pulgadas', value: s.inches },
    { label: 'Conectividad', value: s.connectivity },
    { label: 'Frecuencia', value: s.frequency_response },
  ].filter(r => r.value && String(r.value).trim() !== '')
}

const cleanWhatsappNumber = computed(() => String(whatsapp.value.number || '').replace(/\D/g, ''))

const buildWhatsappUrl = (text = '') => {
  if (!cleanWhatsappNumber.value)
    return null

  const msg = encodeURIComponent(text || whatsapp.value.message || 'Hola, estoy interesado en sus productos de Supertronick.')

  return `https://wa.me/${cleanWhatsappNumber.value}?text=${msg}`
}

const generalWhatsappUrl = computed(() => buildWhatsappUrl(whatsapp.value.message))

const productShareUrl = computed(() => {
  if (!selectedProduct.value)
    return `${window.location.origin}/catalogo`

  return `${window.location.origin}/catalogo?producto=${selectedProduct.value.id}`
})

const productWhatsappUrl = computed(() => {
  if (!selectedProduct.value)
    return null

  const p = selectedProduct.value
  const priceInfo = getDisplayPrice(p)
  const text = `Hola, me gustaría consultar disponibilidad del producto: *${p.name}* (${priceInfo.main} / ${priceInfo.alt}).\nVer ficha: ${productShareUrl.value}`

  return buildWhatsappUrl(text)
})

const copyProductLink = async () => {
  try {
    await navigator.clipboard.writeText(productShareUrl.value)
    copiedLink.value = true
    setTimeout(() => { copiedLink.value = false }, 2200)
  }
  catch (err) {
    console.error(err)
  }
}

const openProductDetail = item => {
  selectedProduct.value = item
  copiedLink.value = false
  productDialog.value = true
}

const loadCatalog = async () => {
  loading.value = true
  try {
    const resp = await $publicApi('public/landing', { method: 'GET' })

    products.value = resp.products || []
    if (resp.whatsapp)
      whatsapp.value = resp.whatsapp
    if (resp.social_links)
      socialLinks.value = resp.social_links
    if (resp.currency) {
      applyCurrencyData(resp.currency)

      displayCurrency.value = resp.currency.base_currency || 'USD'
    }

    if (route.query.producto) {
      const found = products.value.find(p => String(p.id) === String(route.query.producto))
      if (found)
        openProductDetail(found)
    }
  }
  catch (err) {
    console.error('Error loading catalog:', err)
  }
  finally {
    loading.value = false
  }
}

onMounted(() => {
  document.body.classList.add('has-wa-fab')
  loadCatalog()
})

onBeforeUnmount(() => {
  document.body.classList.remove('has-wa-fab')
})
</script>

<template>
  <div class="st-landing">
    <!-- Encabezado compartido -->
    <header class="st-header">
      <div class="st-container st-header-inner">
        <RouterLink
          to="/"
          class="d-flex align-center st-header-left"
        >
          <SupertronickLogo
            :height="32"
            force-light
          />
        </RouterLink>

        <nav class="st-header-center">
          <VBtn
            to="/"
            variant="text"
            color="white"
            size="small"
            prepend-icon="ri-home-4-line"
          >
            Inicio
          </VBtn>
          <VBtn
            to="/catalogo"
            color="primary"
            size="small"
            prepend-icon="ri-shopping-bag-3-line"
            class="font-weight-bold"
          >
            Catálogo
          </VBtn>
        </nav>

        <div class="st-header-right">
          <div class="st-rate-pill">
            <span class="st-dot" />
            BCV: <strong>Bs. {{ Number(currency.effective_rate || 0).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong> / USD
          </div>
        </div>
      </div>
    </header>

    <!-- Catálogo completo -->
    <section class="st-catalog">
      <div class="st-container">
        <div class="st-catalog-header mb-6">
          <div class="st-hero-badge mb-3">
            CATÁLOGO DIGITAL
          </div>
          <h1 class="text-h3 font-weight-extrabold text-white mb-2">
            Equipos de Sonido y Tecnología
          </h1>
          <p class="text-body-1 text-grey-lighten-1 mb-0">
            Precios actualizados automáticamente en Dólares y Bolívares a tasa oficial BCV.
          </p>
        </div>

        <div class="st-catalog-bar">
          <div>
            <p class="text-body-2 text-grey-lighten-1 mb-0">
              {{ filteredProducts.length }} producto{{ filteredProducts.length === 1 ? '' : 's' }} disponible{{ filteredProducts.length === 1 ? '' : 's' }}
            </p>
          </div>

          <div class="d-flex align-center gap-3 flex-wrap">
            <div
              class="st-currency-toggle"
              role="group"
              aria-label="Moneda"
            >
              <button
                type="button"
                class="st-toggle-btn"
                :class="{ active: displayCurrency === 'USD' }"
                @click="displayCurrency = 'USD'"
              >
                USD $
              </button>
              <button
                type="button"
                class="st-toggle-btn"
                :class="{ active: displayCurrency === 'VES' }"
                @click="displayCurrency = 'VES'"
              >
                Bs.
              </button>
            </div>

            <VSelect
              v-model="sortBy"
              density="compact"
              variant="outlined"
              hide-details
              class="st-search"
              style="min-width: 170px;"
              :items="[
                { title: 'Destacados', value: 'featured' },
                { title: 'Menor precio', value: 'price_asc' },
                { title: 'Mayor precio', value: 'price_desc' },
              ]"
            />

            <VTextField
              v-model="search"
              placeholder="Buscar producto..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              variant="outlined"
              hide-details
              clearable
              style="min-width: 220px;"
              class="st-search"
            />
          </div>
        </div>

        <!-- Filtros por categoría -->
        <div
          v-if="categories.length > 1"
          class="d-flex flex-wrap gap-2 mb-6"
        >
          <button
            v-for="cat in categories"
            :key="cat"
            type="button"
            class="st-cat-pill"
            :class="{ active: selectedCategory === cat }"
            @click="selectedCategory = cat"
          >
            {{ cat === 'ALL' ? 'Todos' : cat }}
          </button>
        </div>

        <div
          v-if="loading"
          class="text-center py-16"
        >
          <VProgressCircular
            indeterminate
            color="primary"
            size="48"
          />
          <p class="text-grey-lighten-1 mt-4">
            Cargando catálogo Supertronick...
          </p>
        </div>

        <div
          v-else-if="filteredProducts.length === 0"
          class="st-empty"
        >
          <VIcon
            icon="ri-store-2-line"
            size="56"
            color="primary"
          />
          <h3 class="text-h5 text-white mt-3 mb-2">
            No encontramos productos con ese filtro
          </h3>
          <p class="text-grey-lighten-1 mb-0">
            Prueba otra categoría o término de búsqueda.
          </p>
        </div>

        <VRow
          v-else
          class="mt-2"
        >
          <VCol
            v-for="item in filteredProducts"
            :key="item.id"
            cols="12"
            sm="6"
            md="4"
            lg="3"
          >
            <div
              class="st-card"
              @click="openProductDetail(item)"
            >
              <div class="st-card-img-wrap">
                <img
                  v-if="item.image_url"
                  :src="item.image_url"
                  :alt="item.name"
                  class="st-card-img"
                  decoding="async"
                  loading="lazy"
                >
                <div
                  v-else
                  class="st-card-placeholder"
                >
                  <VIcon
                    icon="ri-speaker-3-line"
                    size="56"
                    color="primary"
                  />
                </div>
                <span
                  v-if="item.badge"
                  class="st-product-badge"
                  :class="badgeClass(item.badge)"
                >
                  {{ badgeLabel(item.badge) }}
                </span>
                <span
                  class="st-stock-badge"
                  :class="item.stock > 0 ? 'in-stock' : 'out-stock'"
                >
                  {{ item.stock > 0 ? `Stock: ${item.stock}` : 'Agotado' }}
                </span>
              </div>

              <div class="st-card-body">
                <span
                  v-if="item.category"
                  class="st-card-cat"
                >
                  {{ item.category }}
                </span>
                <h3 class="st-card-title">
                  {{ item.name }}
                </h3>
                <p class="st-card-desc">
                  {{ item.description || 'Consulta disponibilidad y características en tienda.' }}
                </p>

                <div class="st-card-footer">
                  <div>
                    <div
                      v-if="item.old_price && item.old_price > item.price"
                      class="st-price-old"
                    >
                      {{ getDisplayPrice(item, 'old_price').main }}
                    </div>
                    <div class="st-price-main">
                      {{ getDisplayPrice(item).main }}
                    </div>
                    <div class="st-price-alt">
                      ≈ {{ getDisplayPrice(item).alt }}
                    </div>
                  </div>
                  <div class="d-flex flex-column align-end gap-1">
                    <span class="st-currency-tag">
                      BCV
                    </span>
                    <button
                      type="button"
                      class="st-compare-btn"
                      :class="{ active: isCompared(item.id) }"
                      @click.stop="toggleCompare(item)"
                    >
                      <VIcon
                        :icon="isCompared(item.id) ? 'ri-check-line' : 'ri-scales-3-line'"
                        size="13"
                      />
                      {{ isCompared(item.id) ? 'En comparador' : 'Comparar' }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Footer compartido -->
    <footer class="st-footer">
      <div class="st-container">
        <VRow class="align-center gy-4">
          <VCol
            cols="12"
            md="5"
          >
            <SupertronickLogo
              :height="28"
              force-light
            />
            <div class="text-caption text-grey-lighten-1 mt-3 d-flex flex-column gap-1">
              <span v-if="socialLinks.address">
                <VIcon
                  icon="ri-map-pin-line"
                  size="14"
                  color="primary"
                  class="me-1"
                />
                {{ socialLinks.address }}
              </span>
              <span v-if="socialLinks.schedule">
                <VIcon
                  icon="ri-time-line"
                  size="14"
                  color="primary"
                  class="me-1"
                />
                {{ socialLinks.schedule }}
              </span>
              <span v-if="socialLinks.email">
                <VIcon
                  icon="ri-mail-line"
                  size="14"
                  color="primary"
                  class="me-1"
                />
                {{ socialLinks.email }}
              </span>
            </div>
          </VCol>

          <VCol
            cols="12"
            md="7"
            class="d-flex flex-column align-md-end gap-3"
          >
            <div class="d-flex align-center gap-2 flex-wrap">
              <a
                v-for="item in activeSocialItems"
                :key="item.key"
                :href="item.url || '#'"
                :target="item.url ? '_blank' : undefined"
                rel="noopener noreferrer"
                class="st-social-btn"
                :aria-label="item.label"
                :title="item.url ? item.label : `${item.label} (configurar en el panel)`"
                @click="!item.url && $event.preventDefault()"
              >
                <VIcon
                  :icon="item.icon"
                  size="22"
                />
              </a>
            </div>
            <span class="text-caption text-grey-lighten-1">
              © {{ new Date().getFullYear() }} Supertronick — Elite Sound. Precios referenciales sujetos a tasa oficial BCV.
            </span>
          </VCol>
        </VRow>
      </div>
    </footer>

    <!-- Modal detalle de producto + ficha técnica + WhatsApp + compartir -->
    <VDialog
      v-model="productDialog"
      max-width="780"
    >
      <VCard
        v-if="selectedProduct"
        class="st-modal-card"
      >
        <VBtn
          icon="ri-close-line"
          variant="text"
          color="white"
          class="st-modal-close"
          @click="productDialog = false"
        />
        <VRow no-gutters>
          <VCol
            cols="12"
            md="6"
            class="st-modal-img-col"
          >
            <img
              v-if="selectedProduct.image_url"
              :src="selectedProduct.image_url"
              :alt="selectedProduct.name"
              class="st-modal-img"
            >
            <div
              v-else
              class="st-card-placeholder"
              style="min-height: 280px;"
            >
              <VIcon
                icon="ri-speaker-3-line"
                size="72"
                color="primary"
              />
            </div>
          </VCol>
          <VCol
            cols="12"
            md="6"
            class="pa-6 d-flex flex-column"
          >
            <div class="d-flex align-center gap-2 flex-wrap">
              <span
                class="st-modal-stock"
                :class="selectedProduct.stock > 0 ? 'in-stock' : 'out-stock'"
              >
                {{ selectedProduct.stock > 0 ? `Disponible (${selectedProduct.stock} en stock)` : 'Agotado' }}
              </span>
              <span
                v-if="selectedProduct.badge"
                class="st-modal-badge"
                :class="badgeClass(selectedProduct.badge)"
              >
                {{ badgeLabel(selectedProduct.badge) }}
              </span>
            </div>
            <h3 class="text-h5 font-weight-bold text-white mt-3 mb-2">
              {{ selectedProduct.name }}
            </h3>
            <p class="st-modal-desc flex-grow-1">
              {{ selectedProduct.description || 'Consulta disponibilidad y características por WhatsApp.' }}
            </p>
            <div
              v-if="hasSpecs(selectedProduct) || selectedProduct.brand || selectedProduct.model"
              class="st-specs-grid mb-4"
            >
              <div
                v-for="row in specRows(selectedProduct)"
                :key="row.label"
                class="st-spec-item"
              >
                <span class="st-spec-label">{{ row.label }}</span>
                <strong class="st-spec-value">{{ row.value }}</strong>
              </div>
            </div>
            <div class="st-modal-prices mt-4 mb-4">
              <div
                v-if="selectedProduct.old_price && selectedProduct.old_price > selectedProduct.price"
                class="st-price-old"
              >
                {{ getDisplayPrice(selectedProduct, 'old_price').main }}
              </div>
              <div class="st-price-main">
                {{ getDisplayPrice(selectedProduct).main }}
              </div>
              <div class="st-price-alt">
                ≈ {{ getDisplayPrice(selectedProduct).alt }} (Tasa BCV)
              </div>
            </div>
            <div class="d-flex flex-column gap-2">
              <VBtn
                v-if="productWhatsappUrl"
                :href="productWhatsappUrl"
                target="_blank"
                rel="noopener noreferrer"
                block
                size="large"
                color="#25D366"
                class="text-white font-weight-bold"
                prepend-icon="ri-whatsapp-line"
              >
                Consultar disponibilidad
              </VBtn>
              <VBtn
                block
                variant="outlined"
                color="primary"
                size="small"
                :prepend-icon="copiedLink ? 'ri-check-line' : 'ri-share-line'"
                @click="copyProductLink"
              >
                {{ copiedLink ? '¡Enlace copiado!' : 'Copiar enlace del producto' }}
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCard>
    </VDialog>

    <!-- Barra flotante comparador -->
    <div
      v-if="compareItems.length > 0"
      class="st-compare-bar"
    >
      <div class="d-flex align-center gap-3 flex-wrap">
        <VIcon
          icon="ri-scales-3-line"
          color="primary"
        />
        <span class="text-body-2 text-white">
          Comparando <strong>{{ compareItems.length }}/2</strong> producto{{ compareItems.length === 1 ? '' : 's' }}
        </span>
        <VBtn
          v-if="compareItems.length === 2"
          size="small"
          color="primary"
          class="font-weight-bold"
          @click="compareDialog = true"
        >
          Ver comparación
        </VBtn>
        <VBtn
          size="small"
          variant="text"
          color="white"
          @click="compareItems = []"
        >
          Limpiar
        </VBtn>
      </div>
    </div>

    <!-- Modal comparador -->
    <VDialog
      v-model="compareDialog"
      max-width="760"
    >
      <VCard class="st-modal-card pa-6">
        <div class="d-flex justify-space-between align-center mb-4">
          <h3 class="text-h5 font-weight-bold text-white">
            Comparador de Equipos
          </h3>
          <VBtn
            icon="ri-close-line"
            variant="text"
            color="white"
            @click="compareDialog = false"
          />
        </div>
        <VTable
          v-if="compareItems.length === 2"
          class="bg-transparent text-white"
        >
          <thead>
            <tr>
              <th>Característica</th>
              <th>{{ compareItems[0].name }}</th>
              <th>{{ compareItems[1].name }}</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="text-grey-lighten-1">
                Precio
              </td>
              <td class="text-primary font-weight-bold">
                {{ getDisplayPrice(compareItems[0]).main }}
              </td>
              <td class="text-primary font-weight-bold">
                {{ getDisplayPrice(compareItems[1]).main }}
              </td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Stock
              </td>
              <td>{{ compareItems[0].stock }} uds</td>
              <td>{{ compareItems[1].stock }} uds</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Marca / Modelo
              </td>
              <td>{{ [compareItems[0].brand, compareItems[0].model].filter(Boolean).join(' ') || '—' }}</td>
              <td>{{ [compareItems[1].brand, compareItems[1].model].filter(Boolean).join(' ') || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Potencia RMS
              </td>
              <td>{{ compareItems[0].specs?.rms_watts || '—' }}</td>
              <td>{{ compareItems[1].specs?.rms_watts || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Potencia Pico
              </td>
              <td>{{ compareItems[0].specs?.peak_watts || '—' }}</td>
              <td>{{ compareItems[1].specs?.peak_watts || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Impedancia
              </td>
              <td>{{ compareItems[0].specs?.impedance || '—' }}</td>
              <td>{{ compareItems[1].specs?.impedance || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Canales
              </td>
              <td>{{ compareItems[0].specs?.channels || '—' }}</td>
              <td>{{ compareItems[1].specs?.channels || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Pulgadas
              </td>
              <td>{{ compareItems[0].specs?.inches || '—' }}</td>
              <td>{{ compareItems[1].specs?.inches || '—' }}</td>
            </tr>
            <tr>
              <td class="text-grey-lighten-1">
                Conectividad
              </td>
              <td>{{ compareItems[0].specs?.connectivity || '—' }}</td>
              <td>{{ compareItems[1].specs?.connectivity || '—' }}</td>
            </tr>
          </tbody>
        </VTable>
      </VCard>
    </VDialog>

    <!-- Botón flotante WhatsApp -->
    <a
      :href="generalWhatsappUrl || `https://wa.me/?text=${encodeURIComponent(whatsapp.message || 'Hola, estoy interesado en sus productos de Supertronick.')}`"
      target="_blank"
      rel="noopener noreferrer"
      class="st-wa-fab"
      aria-label="Contactar por WhatsApp"
      title="Chatear por WhatsApp"
    >
      <VIcon
        icon="ri-whatsapp-line"
        size="30"
        color="white"
      />
    </a>
  </div>
</template>

<style scoped>
.st-landing {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: radial-gradient(circle at top right, rgba(131, 222, 95, 0.14), transparent 36%),
              radial-gradient(circle at bottom left, rgba(131, 222, 95, 0.08), transparent 40%),
              #0e1218;
  color: #f4f6f9;
}

/* Mantener contraste alto en /catalogo aunque el dashboard esté en modo claro */
.st-landing :deep(.text-grey-lighten-1) {
  color: #b7c0cc !important;
}

.st-landing :deep(.text-white) {
  color: #ffffff !important;
}

.st-landing :deep(.v-field__input),
.st-landing :deep(.v-select__selection-text) {
  color: #f4f6f9 !important;
}

.st-landing :deep(.v-field__prepend-inner .v-icon),
.st-landing :deep(.v-field__append-inner .v-icon) {
  color: #b7c0cc !important;
}

.st-container {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 24px;
}

.st-header {
  position: sticky;
  top: 0;
  z-index: 20;
  background: rgba(14, 18, 24, 0.85);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid rgba(131, 222, 95, 0.16);
}

.st-header-inner {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  min-height: 72px;
  gap: 16px;
}

.st-header-left {
  justify-self: start;
}

.st-header-center {
  display: flex;
  align-items: center;
  justify-self: center;
  gap: 10px;
}

.st-header-right {
  display: flex;
  align-items: center;
  justify-self: end;
}

@media (max-width: 768px) {
  .st-header-inner {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    min-height: auto;
    padding: 10px 0 8px;
    gap: 10px 8px;
  }

  .st-header-left {
    display: flex;
    align-items: center;
    flex: 0 1 auto;
    min-width: 0;
  }

  .st-header-left :deep(img) {
    height: 26px !important;
    width: auto !important;
    max-width: 165px;
    object-fit: contain;
  }

  .st-header-center {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }

  .st-header-center :deep(.v-btn) {
    font-size: 0.78rem !important;
    padding: 0 10px !important;
    height: 32px !important;
    min-width: auto !important;
  }

  .st-header-right {
    width: 100%;
    justify-content: center;
    padding-top: 8px;
    border-top: 1px solid rgba(131, 222, 95, 0.14);
  }

  .st-header-right .st-rate-pill {
    width: 100%;
    justify-content: center;
    font-size: 0.78rem;
    padding: 5px 12px;
    border-radius: 10px;
  }
}

.st-rate-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  border-radius: 999px;
  font-size: 0.82rem;
  background: rgba(131, 222, 95, 0.12);
  border: 1px solid rgba(131, 222, 95, 0.35);
  color: #e9f9e2;
}

.st-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #83de5f;
  box-shadow: 0 0 8px #83de5f;
}

.st-hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 16px;
  border-radius: 999px;
  background: rgba(131, 222, 95, 0.12);
  border: 1px solid rgba(131, 222, 95, 0.3);
  color: #83de5f;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.1em;
}

.st-catalog {
  flex: 1;
  padding: 48px 0 80px;
}

.st-catalog-header {
  text-align: center;
}

.st-catalog-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.st-currency-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.14);
}

.st-toggle-btn {
  padding: 8px 18px;
  border: none;
  border-radius: 7px;
  background: transparent;
  color: #cfd6e1;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.18s ease, color 0.18s ease;
}

.st-toggle-btn:hover:not(.active) {
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
}

.st-toggle-btn.active {
  background: #83de5f;
  color: #0e1a0a;
}

.st-cat-pill {
  padding: 6px 16px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: rgba(255, 255, 255, 0.04);
  color: #cfd6e1;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.18s ease;
}

.st-cat-pill.active,
.st-cat-pill:hover {
  border-color: #83de5f;
  background: rgba(131, 222, 95, 0.16);
  color: #83de5f;
}

.st-search :deep(.v-field) {
  background: rgba(255, 255, 255, 0.05);
  color: #fff;
}

.st-card {
  display: flex;
  flex-direction: column;
  height: 100%;
  background: #161b24;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  overflow: hidden;
  cursor: pointer;
  transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.st-card:hover {
  transform: translateY(-4px);
  border-color: rgba(131, 222, 95, 0.55);
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.45), 0 0 20px rgba(131, 222, 95, 0.12);
}

.st-card-img-wrap {
  position: relative;
  height: 220px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle at 50% 50%, #151c26, #0c0f15);
  padding: 12px;
  overflow: hidden;
}

.st-card-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  image-rendering: -webkit-optimize-contrast;
  image-rendering: auto;
  filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.45));
  transition: transform 0.25s ease;
}

.st-card:hover .st-card-img {
  transform: scale(1.03);
}

.st-card-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.st-product-badge,
.st-modal-badge {
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.05em;
}

.st-product-badge {
  position: absolute;
  top: 12px;
  left: 12px;
}

.badge-new { background: #26c6f9; color: #07222b; }
.badge-hot { background: #fdb528; color: #291b00; }
.badge-sale { background: #ff4d49; color: #fff; }

.st-stock-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
}

.st-stock-badge.in-stock { background: rgba(131, 222, 95, 0.92); color: #0e1a0a; }
.st-stock-badge.out-stock { background: rgba(255, 77, 73, 0.92); color: #fff; }

.st-card-body {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 18px;
}

.st-card-cat {
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #83de5f;
  margin-bottom: 4px;
}

.st-card-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: #ffffff;
  margin-bottom: 8px;
}

.st-card-desc {
  font-size: 0.86rem;
  color: #a6b0bf;
  line-height: 1.45;
  flex: 1;
  white-space: pre-line;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 16px;
}

.st-card-footer {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  padding-top: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.st-price-old {
  font-size: 0.82rem;
  color: #8a95a6;
  text-decoration: line-through;
  margin-bottom: 2px;
}

.st-price-main {
  font-size: 1.3rem;
  font-weight: 800;
  color: #83de5f;
  line-height: 1.1;
}

.st-price-alt {
  font-size: 0.82rem;
  color: #a6b0bf;
  margin-top: 4px;
}

.st-currency-tag {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
  background: rgba(131, 222, 95, 0.14);
  color: #83de5f;
  letter-spacing: 0.06em;
}

.st-compare-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  border-radius: 6px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: transparent;
  color: #b7c0cc;
  font-size: 0.68rem;
  font-weight: 600;
  cursor: pointer;
}

.st-compare-btn.active,
.st-compare-btn:hover {
  border-color: #83de5f;
  color: #83de5f;
  background: rgba(131, 222, 95, 0.12);
}

.st-compare-bar {
  position: fixed;
  left: 50%;
  bottom: 24px;
  transform: translateX(-50%);
  z-index: 997;
  padding: 12px 22px;
  border-radius: 999px;
  background: rgba(16, 22, 30, 0.96);
  border: 1px solid rgba(131, 222, 95, 0.5);
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.6);
}

.st-empty {
  text-align: center;
  padding: 72px 24px;
  background: #161b24;
  border: 1px dashed rgba(131, 222, 95, 0.3);
  border-radius: 16px;
}

.st-social-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: rgba(131, 222, 95, 0.12);
  border: 1px solid rgba(131, 222, 95, 0.35);
  color: #83de5f;
  transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.st-social-btn:hover {
  background: #83de5f;
  color: #0e1a0a;
  transform: translateY(-2px);
}

.st-footer {
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding: 32px 0;
  background: #0b0e13;
}

.st-modal-card {
  position: relative;
  background: #141922 !important;
  border: 1px solid rgba(131, 222, 95, 0.35);
  overflow: hidden;
}

.st-modal-close {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 5;
}

.st-modal-img-col {
  background: radial-gradient(circle at 50% 50%, #151c26, #0c0f15);
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 300px;
  padding: 20px;
}

.st-modal-img {
  max-width: 100%;
  max-height: 440px;
  width: auto;
  height: auto;
  object-fit: contain;
  image-rendering: -webkit-optimize-contrast;
  image-rendering: auto;
  filter: drop-shadow(0 14px 28px rgba(0, 0, 0, 0.55));
}

.st-modal-stock {
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
}

.st-modal-stock.in-stock {
  background: rgba(131, 222, 95, 0.18);
  color: #83de5f;
  border: 1px solid rgba(131, 222, 95, 0.45);
}

.st-modal-stock.out-stock {
  background: rgba(255, 77, 73, 0.2);
  color: #ff8683;
  border: 1px solid rgba(255, 77, 73, 0.45);
}

.st-modal-desc {
  color: #b7c0cc;
  font-size: 0.94rem;
  line-height: 1.5;
  white-space: pre-line;
}

.st-specs-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}

.st-spec-item {
  display: flex;
  flex-direction: column;
  padding: 8px 10px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.06);
}

.st-spec-label { font-size: 0.68rem; color: #9aa5b5; }
.st-spec-value { font-size: 0.82rem; color: #ffffff; }

.st-modal-prices {
  padding: 14px 16px;
  border-radius: 12px;
  background: rgba(131, 222, 95, 0.08);
  border: 1px solid rgba(131, 222, 95, 0.25);
}

.st-wa-fab {
  position: fixed;
  right: 24px;
  bottom: 24px;
  z-index: 998;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #25d366;
  box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

@media (max-width: 600px) {
  .st-container {
    padding: 0 14px;
  }

  .st-catalog {
    padding: 24px 0 48px;
  }

  .st-catalog-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }

  .st-catalog-bar .st-search {
    min-width: 0 !important;
    flex: 1 1 auto;
  }

  .st-footer {
    padding-bottom: 92px;
    padding-right: 72px;
  }

  .st-compare-bar {
    width: calc(100vw - 24px);
    max-width: 380px;
    border-radius: 16px;
    padding: 10px 14px;
    bottom: 90px;
  }

  .st-wa-fab {
    right: 16px;
    bottom: 16px;
    width: 52px;
    height: 52px;
  }

  .st-specs-grid {
    grid-template-columns: 1fr;
  }
}

.st-wa-fab:hover {
  transform: scale(1.08);
  box-shadow: 0 12px 28px rgba(37, 211, 102, 0.6);
}
</style>
