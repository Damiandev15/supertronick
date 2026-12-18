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
const brands = ref([])
const faqs = ref([])
const banners = ref([])
const benefits = ref([])
const paymentMethods = ref([])
const about = ref({ title: '', description: '', stats: [] })
const testimonials = ref([])
const combos = ref([])
const gallery = ref([])
const mapsEmbedUrl = ref('')
const socialLinks = ref({})

const compareItems = ref([])
const compareDialog = ref(false)
const advisorUse = ref('ALL')
const advisorBudget = ref(500)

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

const advisorResults = computed(() => {
  const budget = Number(advisorBudget.value || 999999)

  return products.value
    .filter(p => normalizedPrice(p) <= budget)
    .filter(p => {
      if (advisorUse.value === 'ALL')
        return true

      const hay = `${p.name || ''} ${p.category || ''} ${p.description || ''}`.toLowerCase()
      if (advisorUse.value === 'car')
        return hay.includes('car') || hay.includes('planta') || hay.includes('bajo') || hay.includes('medio') || hay.includes('radio') || hay.includes('auto')
      if (advisorUse.value === 'home')
        return hay.includes('hogar') || hay.includes('barra') || hay.includes('tv') || hay.includes('bluetooth') || hay.includes('casa')

      return hay.includes('pro') || hay.includes('cabina') || hay.includes('corneta') || hay.includes('consola') || hay.includes('microfono')
    })
    .slice(0, 4)
})

const comboWhatsappUrl = combo => {
  const text = `Hola, me interesa el combo *${combo.name}* (${getDisplayPrice(combo)?.main || ''}). Incluye: ${combo.items || ''}`

  return buildWhatsappUrl(text) || `https://wa.me/?text=${encodeURIComponent(text)}`
}

const selectedProduct = ref(null)
const productDialog = ref(false)
const failedBrandLogos = ref({})

const activeSocialItems = computed(() => {
  const s = socialLinks.value || {}

  return [
    { key: 'instagram', label: 'Instagram', icon: 'ri-instagram-line', url: s.instagram },
    { key: 'facebook', label: 'Facebook', icon: 'ri-facebook-circle-line', url: s.facebook },
    { key: 'tiktok', label: 'TikTok', icon: 'ri-tiktok-line', url: s.tiktok },
  ]
})

const onBrandLogoError = idx => {
  failedBrandLogos.value = { ...failedBrandLogos.value, [idx]: true }
}

const repeatedBrands = computed(() => {
  if (!brands.value.length)
    return []

  const repeats = brands.value.length < 6 ? 4 : 2
  const out = []
  for (let r = 0; r < repeats; r++) {
    brands.value.forEach((b, i) => {
      out.push({ ...b, _key: `${r}-${i}`, _origIdx: i })
    })
  }

  return out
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
      || (p.category || '').toLowerCase().includes(q),
    )
  }

  if (sortBy.value === 'price_asc')
    list.sort((a, b) => normalizedPrice(a) - normalizedPrice(b))
  else if (sortBy.value === 'price_desc')
    list.sort((a, b) => normalizedPrice(b) - normalizedPrice(a))

  return list
})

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
    return window.location.origin

  return `${window.location.origin}/?producto=${selectedProduct.value.id}`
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

const loadLanding = async () => {
  loading.value = true
  try {
    const resp = await $publicApi('public/landing', { method: 'GET' })

    products.value = resp.products || []
    if (resp.whatsapp)
      whatsapp.value = resp.whatsapp
    if (Array.isArray(resp.brands))
      brands.value = resp.brands.filter(b => b && b.name)
    if (Array.isArray(resp.faqs))
      faqs.value = resp.faqs.filter(f => f && f.question)
    if (Array.isArray(resp.banners))
      banners.value = resp.banners.filter(b => b && (b.title || b.image_url))
    if (Array.isArray(resp.benefits))
      benefits.value = resp.benefits.filter(b => b && b.title)
    if (Array.isArray(resp.payment_methods))
      paymentMethods.value = resp.payment_methods.filter(pm => pm && pm.name)
    if (resp.about)
      about.value = resp.about
    if (Array.isArray(resp.testimonials))
      testimonials.value = resp.testimonials.filter(t => t && t.comment)
    if (Array.isArray(resp.combos))
      combos.value = resp.combos.filter(c => c && c.name)
    if (Array.isArray(resp.gallery))
      gallery.value = resp.gallery.filter(g => g && g.image_url)
    if (resp.maps_embed_url)
      mapsEmbedUrl.value = resp.maps_embed_url
    if (resp.social_links)
      socialLinks.value = resp.social_links
    if (resp.currency) {
      applyCurrencyData(resp.currency)

      displayCurrency.value = resp.currency.base_currency || 'USD'
    }

    // Auto-open shared product link (?producto=ID)
    if (route.query.producto) {
      const found = products.value.find(p => String(p.id) === String(route.query.producto))
      if (found)
        openProductDetail(found)
    }
  }
  catch (err) {
    console.error('Error loading landing:', err)
  }
  finally {
    loading.value = false
  }
}

onMounted(() => {
  document.body.classList.add('has-wa-fab')
  loadLanding()
})

onBeforeUnmount(() => {
  document.body.classList.remove('has-wa-fab')
})
</script>

<template>
  <div class="st-landing">
    <!-- Encabezado -->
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
            color="primary"
            size="small"
            prepend-icon="ri-home-4-line"
            class="font-weight-bold"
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

    <!-- Hero -->
    <section class="st-hero">
      <div class="st-container st-hero-inner">
        <div class="st-hero-badge">
          <VIcon
            icon="ri-flashlight-fill"
            size="16"
            color="primary"
          />
          ELITE SOUND • CATÁLOGO DIGITAL
        </div>
        <h1 class="st-hero-title">
          Potencia, tecnología y sonido
          <span class="st-accent">Supertronick</span>
        </h1>
        <p class="st-hero-subtitle">
          Explora nuestro catálogo actualizado con precios en Dólares y Bolívares convertidos automáticamente a tasa oficial BCV.
        </p>

        <div class="d-flex justify-center gap-3 flex-wrap mt-6">
          <VBtn
            color="primary"
            size="large"
            prepend-icon="ri-shopping-bag-3-line"
            class="font-weight-bold"
            to="/catalogo"
          >
            Ver Catálogo
          </VBtn>
        </div>
      </div>
    </section>

    <!-- Beneficios / Propuesta de valor -->
    <section
      v-if="benefits.length > 0"
      class="st-benefits-section"
    >
      <div class="st-container">
        <VRow>
          <VCol
            v-for="(ben, idx) in benefits"
            :key="`ben-${idx}`"
            cols="12"
            sm="6"
            md="3"
          >
            <div class="st-benefit-card">
              <div class="st-benefit-icon">
                <VIcon
                  :icon="ben.icon || 'ri-shield-check-line'"
                  size="24"
                  color="primary"
                />
              </div>
              <h3 class="text-subtitle-1 font-weight-bold text-white mb-1">
                {{ ben.title }}
              </h3>
              <p class="text-caption text-grey-lighten-1 mb-0">
                {{ ben.description }}
              </p>
            </div>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Banner Promocional Deslizable -->
    <section
      v-if="banners.length > 0"
      class="st-section-tight"
    >
      <div class="st-container">
        <VCarousel
          cycle
          interval="6000"
          hide-delimiter-background
          :show-arrows="banners.length > 1 ? 'hover' : false"
          height="280"
          class="st-banner-carousel"
        >
          <VCarouselItem
            v-for="(banner, idx) in banners"
            :key="`banner-${idx}`"
          >
            <div
              class="st-banner-slide"
              :style="banner.image_url ? `background-image: linear-gradient(95deg, rgba(10,14,20,0.95) 38%, rgba(10,14,20,0.45) 100%), url('${banner.image_url}');` : ''"
            >
              <div class="st-banner-content">
                <span
                  v-if="banner.tag"
                  class="st-hero-badge mb-3"
                >
                  <VIcon
                    icon="ri-flashlight-fill"
                    size="13"
                    color="primary"
                  />
                  {{ banner.tag }}
                </span>
                <h2 class="st-banner-title">
                  {{ banner.title }}
                </h2>
                <p
                  v-if="banner.subtitle"
                  class="st-banner-sub"
                >
                  {{ banner.subtitle }}
                </p>
                <VBtn
                  v-if="banner.cta_text"
                  :to="banner.cta_link && banner.cta_link !== '#catalogo' ? undefined : '/catalogo'"
                  :href="banner.cta_link && banner.cta_link !== '#catalogo' ? banner.cta_link : undefined"
                  color="primary"
                  size="default"
                  append-icon="ri-arrow-right-line"
                  class="mt-5 font-weight-bold"
                >
                  {{ banner.cta_text }}
                </VBtn>
              </div>

              <!-- Visual decorativo derecho (solo cuando no hay imagen de fondo) -->
              <div
                v-if="!banner.image_url"
                class="st-banner-visual d-none d-md-flex"
                aria-hidden="true"
              >
                <div class="st-eq-ring">
                  <div class="st-eq-bars">
                    <span /><span /><span /><span /><span /><span /><span />
                  </div>
                </div>
              </div>
            </div>
          </VCarouselItem>
        </VCarousel>
      </div>
    </section>

    <!-- Combos / Kits de Sonido -->
    <section
      v-if="combos.length > 0"
      class="st-section"
    >
      <div class="st-container">
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            KITS LISTOS
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Combos de Sonido
          </h2>
          <p class="text-body-2 text-grey-lighten-1 mb-0">
            Paquetes completos con mejor precio que comprar por separado
          </p>
        </div>
        <VRow>
          <VCol
            v-for="(combo, idx) in combos"
            :key="`combo-${idx}`"
            cols="12"
            md="6"
          >
            <div class="st-combo-card">
              <div class="d-flex justify-space-between align-start gap-3 mb-2">
                <h3 class="text-h5 font-weight-bold text-white">
                  {{ combo.name }}
                </h3>
                <span class="st-modal-badge badge-sale">
                  COMBO
                </span>
              </div>
              <p class="text-body-2 text-grey-lighten-1 mb-3">
                {{ combo.description }}
              </p>
              <div class="st-combo-items mb-4">
                <VIcon
                  icon="ri-checkbox-circle-line"
                  color="primary"
                  size="18"
                  class="me-2"
                />
                <span>{{ combo.items }}</span>
              </div>
              <div class="d-flex justify-space-between align-center flex-wrap gap-3 mt-auto">
                <div>
                  <div
                    v-if="combo.old_price && combo.old_price > combo.price"
                    class="st-price-old"
                  >
                    {{ getDisplayPrice(combo, 'old_price').main }}
                  </div>
                  <div class="st-price-main">
                    {{ getDisplayPrice(combo).main }}
                  </div>
                  <div class="st-price-alt">
                    ≈ {{ getDisplayPrice(combo).alt }}
                  </div>
                </div>
                <VBtn
                  :href="comboWhatsappUrl(combo)"
                  target="_blank"
                  rel="noopener noreferrer"
                  color="#25D366"
                  class="text-white font-weight-bold"
                  prepend-icon="ri-whatsapp-line"
                >
                  Pedir Combo
                </VBtn>
              </div>
            </div>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Asesor rápido de compatibilidad -->
    <section
      v-if="products.length > 0"
      class="st-section-tight"
    >
      <div class="st-container">
        <div class="st-advisor-box">
          <VRow class="align-center gy-4">
            <VCol
              cols="12"
              md="5"
            >
              <div class="st-hero-badge mb-2">
                ASESOR RÁPIDO
              </div>
              <h3 class="text-h5 font-weight-bold text-white mb-2">
                ¿Qué equipo va contigo?
              </h3>
              <p class="text-body-2 text-grey-lighten-1 mb-4">
                Elige tu uso y presupuesto máximo en USD para ver recomendaciones del catálogo.
              </p>
              <div class="d-flex flex-wrap gap-2 mb-4">
                <button
                  v-for="opt in [
                    { v: 'ALL', l: 'Todos' },
                    { v: 'car', l: 'Car Audio' },
                    { v: 'home', l: 'Hogar' },
                    { v: 'pro', l: 'Profesional' },
                  ]"
                  :key="opt.v"
                  type="button"
                  class="st-cat-pill"
                  :class="{ active: advisorUse === opt.v }"
                  @click="advisorUse = opt.v"
                >
                  {{ opt.l }}
                </button>
              </div>
              <VTextField
                v-model.number="advisorBudget"
                label="Presupuesto máximo (USD)"
                type="number"
                prefix="$"
                density="compact"
                variant="outlined"
                hide-details
                class="st-search"
              />
            </VCol>
            <VCol
              cols="12"
              md="7"
            >
              <div
                v-if="advisorResults.length === 0"
                class="text-body-2 text-grey-lighten-1 text-center py-6"
              >
                No hay coincidencias con ese presupuesto/uso. Prueba aumentar el monto o seleccionar <strong>Todos</strong>.
              </div>
              <VRow v-else>
                <VCol
                  v-for="rec in advisorResults"
                  :key="`rec-${rec.id}`"
                  cols="12"
                  sm="6"
                >
                  <div
                    class="st-rec-card"
                    @click="openProductDetail(rec)"
                  >
                    <div class="font-weight-bold text-white text-truncate">
                      {{ rec.name }}
                    </div>
                    <div class="text-caption text-grey-lighten-1">
                      {{ rec.brand || rec.category || 'Audio' }}
                    </div>
                    <div class="st-price-main text-subtitle-1 mt-1">
                      {{ getDisplayPrice(rec).main }}
                    </div>
                  </div>
                </VCol>
              </VRow>
            </VCol>
          </VRow>
        </div>
      </div>
    </section>

    <!-- Galería de Proyectos / Instalaciones -->
    <section
      v-if="gallery.length > 0"
      class="st-section"
    >
      <div class="st-container">
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            PROYECTOS REALES
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Galería de Instalaciones
          </h2>
        </div>
        <VRow>
          <VCol
            v-for="(g, idx) in gallery"
            :key="`gal-${idx}`"
            cols="12"
            sm="6"
            md="4"
          >
            <div class="st-gallery-card">
              <img
                :src="g.image_url"
                :alt="g.title"
                class="st-gallery-img"
              >
              <div class="pa-4">
                <span
                  v-if="g.category"
                  class="st-card-cat d-block"
                >
                  {{ g.category }}
                </span>
                <div class="font-weight-bold text-white">
                  {{ g.title }}
                </div>
                <div class="text-caption text-grey-lighten-1 mt-1">
                  {{ g.description }}
                </div>
              </div>
            </div>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Métodos de Pago -->
    <section
      v-if="paymentMethods.length > 0"
      class="st-section-tight"
    >
      <div class="st-container text-center">
        <div class="st-hero-badge mb-3">
          FACILIDADES
        </div>
        <h2 class="text-h4 font-weight-bold text-white mb-6">
          Métodos de Pago Aceptados
        </h2>
        <div class="d-flex justify-center flex-wrap gap-3">
          <div
            v-for="(pm, idx) in paymentMethods"
            :key="`pm-${idx}`"
            class="st-payment-pill"
          >
            <VIcon
              :icon="pm.icon || 'ri-bank-card-line'"
              size="20"
              color="primary"
            />
            <span>{{ pm.name }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Marcas con las que trabajamos (carrusel infinito sin tarjetas) -->
    <section
      v-if="brands.length > 0"
      class="st-section"
    >
      <div class="st-container">
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            ALIADOS
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Marcas con las que trabajamos
          </h2>
          <p class="text-body-2 text-grey-lighten-1 mb-0">
            Calidad garantizada en equipos originales de las mejores marcas
          </p>
        </div>
        <div class="st-marquee-viewport">
          <div class="st-marquee-track">
            <div
              v-for="brand in repeatedBrands"
              :key="brand._key"
              class="st-brand-card"
            >
              <img
                v-if="brand.logo_url && !failedBrandLogos[brand._origIdx]"
                :src="brand.logo_url"
                :alt="brand.name"
                class="st-brand-logo"
                @error="onBrandLogoError(brand._origIdx)"
              >
              <span
                v-else
                class="st-brand-name"
              >
                {{ brand.name }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Sobre Nosotros + Métricas -->
    <section
      v-if="about && (about.description || (about.stats && about.stats.length))"
      class="st-section"
    >
      <div class="st-container">
        <VRow class="align-center gy-6">
          <VCol
            cols="12"
            md="6"
          >
            <div class="st-hero-badge mb-3">
              NOSOTROS
            </div>
            <h2 class="text-h4 font-weight-bold text-white mb-3">
              {{ about.title || 'Sobre Supertronick — Elite Sound' }}
            </h2>
            <p
              class="text-body-1 text-grey-lighten-1 mb-0"
              style="line-height: 1.7;"
            >
              {{ about.description }}
            </p>
          </VCol>
          <VCol
            cols="12"
            md="6"
          >
            <VRow>
              <VCol
                v-for="(st, idx) in (about.stats || [])"
                :key="`stat-${idx}`"
                cols="6"
              >
                <div class="st-stat-card">
                  <div class="st-stat-value">
                    {{ st.value }}
                  </div>
                  <div class="st-stat-label">
                    {{ st.label }}
                  </div>
                </div>
              </VCol>
            </VRow>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Testimonios -->
    <section
      v-if="testimonials.length > 0"
      class="st-section"
    >
      <div class="st-container">
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            RESEÑAS
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Lo que dicen nuestros clientes
          </h2>
        </div>
        <VRow>
          <VCol
            v-for="(t, idx) in testimonials"
            :key="`t-${idx}`"
            cols="12"
            md="4"
          >
            <div class="st-testimonial-card">
              <div class="d-flex gap-1 mb-3">
                <VIcon
                  v-for="n in Number(t.rating || 5)"
                  :key="n"
                  icon="ri-star-fill"
                  size="18"
                  color="#FDB528"
                />
              </div>
              <p class="st-testimonial-text">
                "{{ t.comment }}"
              </p>
              <div class="font-weight-bold text-white mt-auto">
                {{ t.name }}
              </div>
            </div>
          </VCol>
        </VRow>
      </div>
    </section>

    <!-- Preguntas Frecuentes -->
    <section
      v-if="faqs.length > 0"
      class="st-section"
    >
      <div
        class="st-container"
        style="max-width: 880px;"
      >
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            AYUDA
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Preguntas Frecuentes
          </h2>
          <p class="text-body-2 text-grey-lighten-1 mb-0">
            Respuestas rápidas sobre compras, envíos, garantía y tasa BCV
          </p>
        </div>
        <VExpansionPanels
          variant="accordion"
          class="st-faq-panels"
        >
          <VExpansionPanel
            v-for="(faq, idx) in faqs"
            :key="`faq-${idx}`"
            class="st-faq-item"
          >
            <VExpansionPanelTitle class="text-white font-weight-semibold">
              {{ faq.question }}
            </VExpansionPanelTitle>
            <VExpansionPanelText class="text-grey-lighten-1">
              {{ faq.answer }}
            </VExpansionPanelText>
          </VExpansionPanel>
        </VExpansionPanels>
      </div>
    </section>

    <!-- Ubicación y Mapa -->
    <section
      v-if="mapsEmbedUrl || socialLinks.address"
      id="ubicacion"
      class="st-section"
    >
      <div class="st-container">
        <div class="st-section-head">
          <div class="st-hero-badge mb-3">
            UBICACIÓN
          </div>
          <h2 class="text-h4 font-weight-bold text-white mb-2">
            Encuéntranos en tienda
          </h2>
          <p
            v-if="socialLinks.address"
            class="text-body-2 text-grey-lighten-1 mb-0"
          >
            {{ socialLinks.address }}
          </p>
        </div>
        <div
          v-if="mapsEmbedUrl"
          class="st-map-wrap"
        >
          <iframe
            :src="mapsEmbedUrl"
            width="100%"
            height="360"
            style="border: 0; display: block;"
            allowfullscreen
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
          />
        </div>
      </div>
    </section>

    <!-- Footer -->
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

    <!-- Modal detalle de producto + WhatsApp + Compartir -->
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

    <!-- Barra flotante del comparador -->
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

    <!-- Modal comparador de 2 productos -->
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

    <!-- Botón flotante de WhatsApp -->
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
  background: radial-gradient(circle at top right, rgba(131, 222, 95, 0.14), transparent 36%),
              radial-gradient(circle at bottom left, rgba(131, 222, 95, 0.08), transparent 40%),
              #0e1218;
  color: #f4f6f9;
}

/* Mantener contraste alto en la Landing Page aunque el dashboard esté en modo claro */
.st-landing :deep(.text-grey-lighten-1) {
  color: #b7c0cc !important;
}

.st-landing :deep(.text-white) {
  color: #ffffff !important;
}

.st-landing :deep(.v-expansion-panel-text__wrapper) {
  color: #c2cbd8 !important;
}

.st-landing :deep(.v-expansion-panel-title) {
  color: #ffffff !important;
}

.st-landing :deep(.v-expansion-panel-title__icon) {
  color: #83de5f !important;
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

.st-hero {
  padding: 80px 0 48px;
  text-align: center;
}

.st-hero-inner {
  max-width: 820px;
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
  margin-bottom: 20px;
}

.st-hero-title {
  font-size: clamp(2.2rem, 5vw, 3.6rem);
  font-weight: 800;
  line-height: 1.12;
  color: #ffffff;
  margin-bottom: 18px;
}

.st-accent {
  color: #83de5f;
  text-shadow: 0 0 28px rgba(131, 222, 95, 0.35);
}

.st-hero-subtitle {
  font-size: 1.1rem;
  color: #b7c0cc;
  max-width: 640px;
  margin: 0 auto;
}

.st-benefits-section {
  padding: 16px 0 44px;
}

.st-benefit-card {
  height: 100%;
  padding: 22px;
  border-radius: 16px;
  background: rgba(22, 27, 36, 0.85);
  border: 1px solid rgba(255, 255, 255, 0.08);
  transition: border-color 0.2s ease;
}

.st-benefit-card:hover {
  border-color: rgba(131, 222, 95, 0.45);
}

.st-benefit-icon {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  background: rgba(131, 222, 95, 0.12);
  border: 1px solid rgba(131, 222, 95, 0.28);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 14px;
}

.st-section-tight {
  padding: 28px 0 44px;
}

.st-banner-carousel {
  border-radius: 22px;
  overflow: hidden;
  border: 1px solid rgba(131, 222, 95, 0.28);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
}

.st-banner-carousel :deep(.v-window__left),
.st-banner-carousel :deep(.v-window__right) {
  background: rgba(14, 18, 24, 0.72) !important;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(131, 222, 95, 0.35);
  color: #83de5f !important;
  width: 38px !important;
  height: 38px !important;
}

.st-banner-carousel :deep(.v-carousel__controls .v-btn) {
  color: rgba(255, 255, 255, 0.35) !important;
  width: 12px !important;
  height: 12px !important;
  margin: 0 4px;
}

.st-banner-carousel :deep(.v-carousel__controls .v-btn--active) {
  color: #83de5f !important;
  transform: scale(1.25);
}

.st-banner-slide {
  position: relative;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 32px;
  padding: 40px 80px 50px;
  background: radial-gradient(circle at 82% 50%, rgba(131, 222, 95, 0.2), transparent 44%),
              radial-gradient(circle at 12% 10%, rgba(131, 222, 95, 0.1), transparent 40%),
              linear-gradient(125deg, #101913 0%, #131922 52%, #0d1219 100%);
  background-size: cover;
  background-position: center;
}

.st-banner-content {
  max-width: 600px;
  position: relative;
  z-index: 2;
}

.st-banner-title {
  font-size: clamp(1.65rem, 3.1vw, 2.4rem);
  font-weight: 800;
  color: #fff;
  line-height: 1.15;
  margin-bottom: 10px;
}

.st-banner-sub {
  color: #c2cbd8;
  font-size: 1rem;
  line-height: 1.5;
  margin-bottom: 0;
}

.st-banner-visual {
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  padding-right: 16px;
}

.st-eq-ring {
  width: 170px;
  height: 170px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle, rgba(131, 222, 95, 0.2), rgba(131, 222, 95, 0.03) 68%, transparent 72%);
  border: 1.5px solid rgba(131, 222, 95, 0.35);
  box-shadow: 0 0 42px rgba(131, 222, 95, 0.16), inset 0 0 28px rgba(131, 222, 95, 0.1);
}

.st-eq-bars {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  height: 76px;
}

.st-eq-bars span {
  width: 8px;
  border-radius: 999px;
  background: linear-gradient(180deg, #a7f086 0%, #83de5f 55%, rgba(131, 222, 95, 0.25) 100%);
  box-shadow: 0 0 12px rgba(131, 222, 95, 0.45);
  animation: st-eq-pulse 1.4s ease-in-out infinite alternate;
}

.st-eq-bars span:nth-child(1) { height: 28px; animation-delay: 0.1s; }
.st-eq-bars span:nth-child(2) { height: 52px; animation-delay: 0.3s; }
.st-eq-bars span:nth-child(3) { height: 70px; animation-delay: 0.0s; }
.st-eq-bars span:nth-child(4) { height: 44px; animation-delay: 0.4s; }
.st-eq-bars span:nth-child(5) { height: 64px; animation-delay: 0.2s; }
.st-eq-bars span:nth-child(6) { height: 38px; animation-delay: 0.5s; }
.st-eq-bars span:nth-child(7) { height: 24px; animation-delay: 0.15s; }

@keyframes st-eq-pulse {
  0% {
    transform: scaleY(0.55);
    opacity: 0.75;
  }
  100% {
    transform: scaleY(1);
    opacity: 1;
  }
}

@media (max-width: 768px) {
  .st-banner-slide {
    padding: 28px 24px 48px;
  }
}

.st-catalog {
  padding: 28px 0 64px;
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
  background: #0c0f15;
  overflow: hidden;
}

.st-card-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.st-card-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.st-product-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.05em;
}

.st-modal-badge {
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.05em;
}

.badge-new {
  background: #26c6f9;
  color: #07222b;
}

.badge-hot {
  background: #fdb528;
  color: #291b00;
}

.badge-sale {
  background: #ff4d49;
  color: #fff;
}

.st-stock-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
}

.st-stock-badge.in-stock {
  background: rgba(131, 222, 95, 0.92);
  color: #0e1a0a;
}

.st-stock-badge.out-stock {
  background: rgba(255, 77, 73, 0.92);
  color: #fff;
}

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

.st-payment-pill {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 22px;
  border-radius: 999px;
  background: #161b24;
  border: 1px solid rgba(131, 222, 95, 0.25);
  font-weight: 600;
  color: #eef3f8;
}

.st-empty {
  text-align: center;
  padding: 72px 24px;
  background: #161b24;
  border: 1px dashed rgba(131, 222, 95, 0.3);
  border-radius: 16px;
}

.st-section {
  padding: 56px 0;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.st-section-head {
  text-align: center;
  margin-bottom: 32px;
}

.st-marquee-viewport {
  position: relative;
  overflow: hidden;
  width: 100%;
  padding: 26px 0;
  mask-image: linear-gradient(to right, transparent, #000 10%, #000 90%, transparent);
  -webkit-mask-image: linear-gradient(to right, transparent, #000 10%, #000 90%, transparent);
}

.st-marquee-track {
  display: flex;
  align-items: center;
  width: max-content;
  gap: 72px;
  animation: st-marquee-scroll 28s linear infinite;
}

.st-marquee-viewport:hover .st-marquee-track {
  animation-play-state: paused;
}

@keyframes st-marquee-scroll {
  0% {
    transform: translateX(0);
  }
  100% {
    transform: translateX(-50%);
  }
}

.st-brand-card {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: transparent;
  border: none;
  padding: 8px 4px;
}

.st-brand-logo {
  width: 168px;
  height: 68px;
  display: block;
  object-fit: contain;
  opacity: 0.72;
  transition: opacity 0.25s ease, transform 0.25s ease, filter 0.25s ease;
}

.st-brand-card:hover .st-brand-logo {
  opacity: 1;
  transform: scale(1.1);
  filter: drop-shadow(0 0 14px rgba(131, 222, 95, 0.45));
}

.st-brand-name {
  font-size: 1.2rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: #e6ecf5;
}

.st-stat-card {
  padding: 24px;
  border-radius: 16px;
  background: #161b24;
  border: 1px solid rgba(131, 222, 95, 0.22);
  text-align: center;
}

.st-stat-value {
  font-size: 2.1rem;
  font-weight: 900;
  color: #83de5f;
  line-height: 1.1;
}

.st-stat-label {
  font-size: 0.84rem;
  color: #b7c0cc;
  margin-top: 6px;
}

.st-testimonial-card {
  display: flex;
  flex-direction: column;
  height: 100%;
  padding: 24px;
  border-radius: 16px;
  background: #161b24;
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.st-testimonial-text {
  color: #c8d0dc;
  font-size: 0.94rem;
  line-height: 1.55;
  margin-bottom: 16px;
}

.st-faq-panels {
  gap: 12px;
}

.st-faq-item {
  background: #161b24 !important;
  border: 1px solid rgba(255, 255, 255, 0.08) !important;
  border-radius: 12px !important;
  margin-bottom: 10px;
}

.st-map-wrap {
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid rgba(131, 222, 95, 0.3);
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
  background: #0c0f15;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 280px;
}

.st-modal-img {
  width: 100%;
  height: 100%;
  max-height: 440px;
  object-fit: cover;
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

  .st-hero {
    padding: 36px 0 28px;
  }

  .st-footer {
    padding-bottom: 92px;
    padding-right: 72px;
  }

  .st-advisor-box {
    padding: 20px;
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

.st-combo-card {
  display: flex;
  flex-direction: column;
  height: 100%;
  padding: 26px;
  border-radius: 18px;
  background: linear-gradient(145deg, rgba(131, 222, 95, 0.08), #161b24 55%);
  border: 1px solid rgba(131, 222, 95, 0.3);
}

.st-combo-items {
  display: flex;
  align-items: center;
  padding: 12px 14px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.04);
  color: #e6ecf5;
  font-size: 0.88rem;
}

.st-advisor-box {
  padding: 32px;
  border-radius: 20px;
  background: linear-gradient(135deg, #101913, #151b26);
  border: 1px solid rgba(131, 222, 95, 0.3);
}

.st-rec-card {
  padding: 14px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  cursor: pointer;
  transition: border-color 0.2s ease;
}

.st-rec-card:hover {
  border-color: #83de5f;
}

.st-gallery-card {
  height: 100%;
  border-radius: 16px;
  overflow: hidden;
  background: #161b24;
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.st-gallery-img {
  width: 100%;
  height: 220px;
  object-fit: cover;
  display: block;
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

.st-spec-label {
  font-size: 0.68rem;
  color: #9aa5b5;
}

.st-spec-value {
  font-size: 0.82rem;
  color: #ffffff;
}
</style>
