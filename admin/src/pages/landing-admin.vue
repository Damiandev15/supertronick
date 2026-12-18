<script setup>
/* eslint-disable camelcase */
import { useCurrency } from '../composables/useCurrency'
import { isPermission } from '../utils/constants'

definePage({
  meta: {
    permission: 'list_landing',
  },
})

const { currency, fetchCurrency, formatPriceWithConversion } = useCurrency()

const activeTab = ref('catalog')
const loading = ref(false)
const saving = ref(false)
const search = ref('')
const products = ref([])
const inventoryOptions = ref([])
const syncingInv = ref(false)

const snackbar = ref({ show: false, text: '', color: 'success' })

const notify = (text, color = 'success') => {
  snackbar.value = { show: true, text, color }
}

// Product dialog
const dialog = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const duplicateSourceId = ref(null)
const imageFile = ref(null)
const imagePreview = ref(null)
const fileInput = ref(null)

const form = ref({
  product_id: null,
  name: '',
  category: '',
  brand: '',
  model: '',
  badge: '',
  description: '',
  specs: {
    rms_watts: '',
    peak_watts: '',
    impedance: '',
    channels: '',
    inches: '',
    connectivity: '',
    frequency_response: '',
  },
  stock: 0,
  price: 0,
  old_price: null,
  currency: 'USD',
  show_on_landing: true,
  show_on_tv: false,
  tv_order: 0,
  state: 1,
})

// TV Settings & Landing Content
const tvSettings = ref({
  interval_seconds: 10,
  title: 'Supertronick',
  subtitle: 'Elite Sound — Catálogo Destacado',
  show_stock: true,
  show_both_currencies: true,
  whatsapp_number: '',
  whatsapp_message: 'Hola, estoy interesado en sus productos de Supertronick.',
  brands: [],
  faqs: [],
  banners: [],
  benefits: [],
  payment_methods: [],
  about: {
    title: 'Sobre Supertronick — Elite Sound',
    description: '',
    stats: [],
  },
  testimonials: [],
  maps_embed_url: '',
  combos: [],
  gallery: [],
  social_links: {
    instagram: '',
    facebook: '',
    tiktok: '',
    email: '',
    address: '',
    schedule: '',
  },
})

const addBanner = () => {
  tvSettings.value.banners = [...(tvSettings.value.banners || []), { tag: '', title: '', subtitle: '', image_url: '', cta_text: 'Ver Catálogo', cta_link: '#catalogo' }]
}

const removeBanner = i => tvSettings.value.banners.splice(i, 1)

const addBenefit = () => {
  tvSettings.value.benefits = [...(tvSettings.value.benefits || []), { icon: 'ri-shield-check-line', title: '', description: '' }]
}

const removeBenefit = i => tvSettings.value.benefits.splice(i, 1)

const addPaymentMethod = () => {
  tvSettings.value.payment_methods = [...(tvSettings.value.payment_methods || []), { name: '', icon: 'ri-bank-card-line' }]
}

const removePaymentMethod = i => tvSettings.value.payment_methods.splice(i, 1)

const addAboutStat = () => {
  tvSettings.value.about.stats = [...(tvSettings.value.about.stats || []), { value: '', label: '' }]
}

const removeAboutStat = i => tvSettings.value.about.stats.splice(i, 1)

const addTestimonial = () => {
  tvSettings.value.testimonials = [...(tvSettings.value.testimonials || []), { name: '', rating: 5, comment: '' }]
}

const removeTestimonial = i => tvSettings.value.testimonials.splice(i, 1)

const addCombo = () => {
  tvSettings.value.combos = [...(tvSettings.value.combos || []), { name: '', description: '', items: '', price: 0, old_price: null, currency: 'USD', image_url: '' }]
}

const removeCombo = i => tvSettings.value.combos.splice(i, 1)

const addGalleryItem = () => {
  tvSettings.value.gallery = [...(tvSettings.value.gallery || []), { title: '', category: 'Car Audio', image_url: '', description: '' }]
}

const removeGalleryItem = i => tvSettings.value.gallery.splice(i, 1)

const loadInventoryOptions = async () => {
  try {
    const resp = await $api('catalog-inventory-options', { method: 'GET' })

    inventoryOptions.value = resp.products || []
  }
  catch (err) {
    console.error(err)
  }
}

const onSelectInventoryProduct = inv => {
  if (!inv) {
    form.value.product_id = null

    return
  }
  form.value.product_id = inv.id
  if (!form.value.name)
    form.value.name = inv.title
  if (Number(inv.price_general) > 0)
    form.value.price = Number(inv.price_general)
  form.value.stock = Number(inv.total_stock || 0)
}

const broadcastCatalogUpdate = () => {
  if (typeof BroadcastChannel !== 'undefined') {
    const ch = new BroadcastChannel('supertronick-catalog')

    ch.postMessage({ type: 'updated', at: Date.now() })
    ch.close()
  }
}

// Drag & drop reorder
const draggedIndex = ref(null)
const dragOverIndex = ref(null)
const isDragging = ref(false)
const canReorder = computed(() => isPermission('edit_landing') || isPermission('register_landing'))

const onDragStart = (index, event) => {
  if (!canReorder.value)
    return
  draggedIndex.value = index
  isDragging.value = true
  if (event.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', String(index))
  }
}

const onDragOver = (index, event) => {
  if (draggedIndex.value === null)
    return
  event.preventDefault()
  dragOverIndex.value = index
}

const onDragEnd = () => {
  draggedIndex.value = null
  dragOverIndex.value = null
  setTimeout(() => {
    isDragging.value = false
  }, 80)
}

const onDrop = async targetIndex => {
  const fromIndex = draggedIndex.value

  draggedIndex.value = null
  dragOverIndex.value = null

  if (fromIndex === null || fromIndex === targetIndex)
    return

  const reordered = [...products.value]
  const [moved] = reordered.splice(fromIndex, 1)

  reordered.splice(targetIndex, 0, moved)

  reordered.forEach((p, idx) => {
    p.tv_order = idx + 1
  })
  products.value = reordered

  try {
    await $api('catalog-products/reorder', {
      method: 'POST',
      body: {
        orders: reordered.map(p => ({ id: p.id, tv_order: p.tv_order })),
      },
    })
    broadcastCatalogUpdate()
    notify('Orden actualizado en tiempo real.')
  }
  catch (err) {
    console.error(err)
    notify('Error al actualizar el orden.', 'error')
    await loadProducts()
  }
  finally {
    setTimeout(() => {
      isDragging.value = false
    }, 80)
  }
}

const onRowClick = item => {
  if (isDragging.value)
    return
  if (isPermission('edit_landing'))
    openEdit(item)
}

const syncInventory = async () => {
  syncingInv.value = true
  try {
    const resp = await $api('catalog-products/sync-inventory', { method: 'POST' })

    notify(resp.message || 'Sincronización completada.')
    await loadProducts()
    broadcastCatalogUpdate()
  }
  catch (err) {
    console.error(err)
    notify('Error al sincronizar con el inventario.', 'error')
  }
  finally {
    syncingInv.value = false
  }
}

const addBrand = () => {
  tvSettings.value.brands = [...(tvSettings.value.brands || []), { name: '', logo_url: '' }]
}

const removeBrand = index => {
  tvSettings.value.brands.splice(index, 1)
}

const addFaq = () => {
  tvSettings.value.faqs = [...(tvSettings.value.faqs || []), { question: '', answer: '' }]
}

const removeFaq = index => {
  tvSettings.value.faqs.splice(index, 1)
}

const savingTv = ref(false)

const previewConversion = computed(() => {
  return formatPriceWithConversion(form.value.price || 0, form.value.currency || 'USD')
})

const loadProducts = async () => {
  loading.value = true
  try {
    const query = search.value ? `?search=${encodeURIComponent(search.value)}` : ''
    const resp = await $api(`catalog-products${query}`, { method: 'GET' })

    products.value = resp.products || []
  }
  catch (err) {
    console.error(err)
    notify('No se pudieron cargar los productos del catálogo.', 'error')
  }
  finally {
    loading.value = false
  }
}

const loadTvSettings = async () => {
  try {
    const resp = await $api('tv-settings', { method: 'GET' })
    if (resp.settings) {
      tvSettings.value = {
        ...tvSettings.value,
        ...resp.settings,
        brands: Array.isArray(resp.settings.brands) ? resp.settings.brands : [],
        faqs: Array.isArray(resp.settings.faqs) ? resp.settings.faqs : [],
        banners: Array.isArray(resp.settings.banners) ? resp.settings.banners : [],
        benefits: Array.isArray(resp.settings.benefits) ? resp.settings.benefits : [],
        payment_methods: Array.isArray(resp.settings.payment_methods) ? resp.settings.payment_methods : [],
        about: {
          title: 'Sobre Supertronick — Elite Sound',
          description: '',
          stats: [],
          ...(resp.settings.about || {}),
        },
        testimonials: Array.isArray(resp.settings.testimonials) ? resp.settings.testimonials : [],
        maps_embed_url: resp.settings.maps_embed_url || '',
        combos: Array.isArray(resp.settings.combos) ? resp.settings.combos : [],
        gallery: Array.isArray(resp.settings.gallery) ? resp.settings.gallery : [],
        social_links: {
          instagram: '',
          facebook: '',
          tiktok: '',
          email: '',
          address: '',
          schedule: '',
          ...(resp.settings.social_links || {}),
        },
      }
    }
  }
  catch (err) {
    console.error(err)
  }
}

const openCreate = () => {
  isEditing.value = false
  editingId.value = null
  duplicateSourceId.value = null
  imageFile.value = null
  imagePreview.value = null
  form.value = {
    product_id: null,
    name: '',
    category: '',
    brand: '',
    model: '',
    badge: '',
    description: '',
    specs: {
      rms_watts: '',
      peak_watts: '',
      impedance: '',
      channels: '',
      inches: '',
      connectivity: '',
      frequency_response: '',
    },
    stock: 0,
    price: 0,
    old_price: null,
    currency: currency.base_currency || 'USD',
    show_on_landing: true,
    show_on_tv: true,
    tv_order: products.value.length + 1,
    state: 1,
  }
  dialog.value = true
}

const openEdit = item => {
  isEditing.value = true
  editingId.value = item.id
  duplicateSourceId.value = null
  imageFile.value = null
  imagePreview.value = item.image_url || null
  form.value = {
    product_id: item.product_id || null,
    name: item.name,
    category: item.category || '',
    brand: item.brand || '',
    model: item.model || '',
    badge: item.badge || '',
    description: item.description || '',
    specs: {
      rms_watts: '',
      peak_watts: '',
      impedance: '',
      channels: '',
      inches: '',
      connectivity: '',
      frequency_response: '',
      ...(item.specs || {}),
    },
    stock: item.stock,
    price: item.price,
    old_price: item.old_price ?? null,
    currency: item.currency || 'USD',
    show_on_landing: !!item.show_on_landing,
    show_on_tv: !!item.show_on_tv,
    tv_order: item.tv_order || 0,
    state: item.state ?? 1,
  }
  dialog.value = true
}

const openDuplicate = item => {
  isEditing.value = false
  editingId.value = null
  duplicateSourceId.value = item.id
  imageFile.value = null
  imagePreview.value = item.image_url || null
  form.value = {
    product_id: item.product_id || null,
    name: `${item.name} (copia)`,
    category: item.category || '',
    brand: item.brand || '',
    model: item.model || '',
    badge: item.badge || '',
    description: item.description || '',
    specs: {
      rms_watts: '',
      peak_watts: '',
      impedance: '',
      channels: '',
      inches: '',
      connectivity: '',
      frequency_response: '',
      ...(item.specs || {}),
    },
    stock: item.stock,
    price: item.price,
    old_price: item.old_price ?? null,
    currency: item.currency || 'USD',
    show_on_landing: !!item.show_on_landing,
    show_on_tv: !!item.show_on_tv,
    tv_order: products.value.length + 1,
    state: item.state ?? 1,
  }
  dialog.value = true
}

const onFileChange = event => {
  const file = event.target.files?.[0]
  if (!file)
    return
  imageFile.value = file
  imagePreview.value = URL.createObjectURL(file)
}

const saveProduct = async () => {
  if (!form.value.name) {
    notify('El nombre del producto es obligatorio.', 'warning')
    
    return
  }
  saving.value = true
  try {
    const fd = new FormData()
    if (form.value.product_id)
      fd.append('product_id', String(form.value.product_id))
    fd.append('name', form.value.name)
    fd.append('category', form.value.category || '')
    fd.append('brand', form.value.brand || '')
    fd.append('model', form.value.model || '')
    fd.append('badge', form.value.badge || '')
    fd.append('description', form.value.description || '')
    fd.append('specs', JSON.stringify(form.value.specs || {}))
    fd.append('stock', String(form.value.stock ?? 0))
    fd.append('price', String(form.value.price ?? 0))
    if (form.value.old_price !== null && form.value.old_price !== '')
      fd.append('old_price', String(form.value.old_price))
    fd.append('currency', form.value.currency)
    fd.append('show_on_landing', form.value.show_on_landing ? '1' : '0')
    fd.append('show_on_tv', form.value.show_on_tv ? '1' : '0')
    fd.append('tv_order', String(form.value.tv_order ?? 0))
    fd.append('state', String(form.value.state ?? 1))
    if (imageFile.value)
      fd.append('image', imageFile.value)
    else if (!isEditing.value && duplicateSourceId.value)
      fd.append('duplicate_image_from', String(duplicateSourceId.value))

    const endpoint = isEditing.value ? `catalog-products/${editingId.value}` : 'catalog-products'
    const resp = await $api(endpoint, { method: 'POST', body: fd })

    notify(resp.message || 'Producto guardado.')
    dialog.value = false
    await loadProducts()
    broadcastCatalogUpdate()
  }
  catch (err) {
    console.error(err)
    notify(err?.data?.message || 'Error al guardar el producto.', 'error')
  }
  finally {
    saving.value = false
  }
}

const deleteProduct = async item => {
  if (!confirm(`¿Eliminar "${item.name}" del catálogo?`))
    return
  try {
    await $api(`catalog-products/${item.id}`, { method: 'DELETE' })
    notify('Producto eliminado.')
    await loadProducts()
    broadcastCatalogUpdate()
  }
  catch (err) {
    console.error(err)
    notify('Error al eliminar el producto.', 'error')
  }
}

const saveTvSettings = async () => {
  savingTv.value = true
  try {
    const resp = await $api('tv-settings', {
      method: 'POST',
      body: tvSettings.value,
    })

    notify(resp.message || 'Configuración del televisor guardada.')
    broadcastCatalogUpdate()
  }
  catch (err) {
    console.error(err)
    notify('Error al guardar la configuración del televisor.', 'error')
  }
  finally {
    savingTv.value = false
  }
}

onMounted(async () => {
  await fetchCurrency()
  await Promise.all([loadProducts(), loadTvSettings(), loadInventoryOptions()])
})
</script>

<template>
  <div>
    <VRow class="mb-4">
      <VCol cols="12">
        <div class="d-flex align-center justify-space-between flex-wrap gap-3">
          <div>
            <h4 class="text-h4 font-weight-bold mb-1">
              Landing Page y Televisor
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Administra los productos del catálogo digital y la pantalla de televisor (rotación automática)
            </p>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <VBtn
              variant="outlined"
              prepend-icon="ri-global-line"
              href="/"
              target="_blank"
            >
              Ver Landing Page
            </VBtn>
            <VBtn
              variant="outlined"
              color="primary"
              prepend-icon="ri-tv-2-line"
              href="/televisor"
              target="_blank"
            >
              Abrir /televisor
            </VBtn>
            <VBtn
              v-if="isPermission('edit_landing')"
              variant="tonal"
              color="info"
              prepend-icon="ri-refresh-line"
              :loading="syncingInv"
              @click="syncInventory"
            >
              Sincronizar inventario
            </VBtn>
            <VBtn
              v-if="isPermission('register_landing')"
              color="primary"
              prepend-icon="ri-add-line"
              @click="openCreate"
            >
              Nuevo producto
            </VBtn>
          </div>
        </div>
      </VCol>
    </VRow>

    <VTabs
      v-model="activeTab"
      class="mb-4"
    >
      <VTab value="catalog">
        <VIcon
          icon="ri-store-2-line"
          start
        />
        Catálogo Landing Page
      </VTab>
      <VTab
        v-if="isPermission('manage_tv')"
        value="tv"
      >
        <VIcon
          icon="ri-tv-2-line"
          start
        />
        Configuración Televisor
      </VTab>
      <VTab
        v-if="isPermission('manage_tv') || isPermission('edit_landing')"
        value="content"
      >
        <VIcon
          icon="ri-layout-masonry-line"
          start
        />
        Marcas, FAQ y Redes
      </VTab>
    </VTabs>

    <VWindow v-model="activeTab">
      <VWindowItem value="catalog">
        <VCard>
          <VCardText class="pa-5">
            <VRow class="mb-4 align-center">
              <VCol
                cols="12"
                md="5"
              >
                <VTextField
                  v-model="search"
                  placeholder="Buscar por nombre o características..."
                  prepend-inner-icon="ri-search-line"
                  clearable
                  density="compact"
                  hide-details
                  @keyup.enter="loadProducts"
                  @click:clear="loadProducts"
                />
              </VCol>
              <VCol
                cols="12"
                md="7"
                class="d-flex justify-end align-center gap-3"
              >
                <VChip
                  color="primary"
                  variant="tonal"
                  size="small"
                >
                  Tasa BCV: Bs. {{ Number(currency.effective_rate || 0).toFixed(2) }} / USD
                </VChip>
                <VBtn
                  variant="tonal"
                  size="small"
                  prepend-icon="ri-search-line"
                  @click="loadProducts"
                >
                  Filtrar
                </VBtn>
              </VCol>
            </VRow>

            <VProgressLinear
              v-if="loading"
              indeterminate
              color="primary"
              class="mb-3"
            />

            <VTable>
              <thead>
                <tr>
                  <th>Producto</th>
                  <th>Precio</th>
                  <th>Conversión BCV</th>
                  <th>Stock</th>
                  <th>Visibilidad</th>
                  <th>Orden TV</th>
                  <th class="text-right">
                    Acciones
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!loading && products.length === 0">
                  <td
                    colspan="7"
                    class="text-center py-8 text-medium-emphasis"
                  >
                    No hay productos registrados en el catálogo. Haz clic en <strong>Nuevo producto</strong> para agregar uno.
                  </td>
                </tr>
                <tr
                  v-for="(item, index) in products"
                  :key="item.id"
                  :draggable="canReorder"
                  class="st-catalog-row"
                  :class="{
                    'st-row-dragging': draggedIndex === index,
                    'st-row-dragover': dragOverIndex === index && draggedIndex !== index,
                  }"
                  @dragstart="onDragStart(index, $event)"
                  @dragover="onDragOver(index, $event)"
                  @drop.prevent="onDrop(index)"
                  @dragend="onDragEnd"
                  @click="onRowClick(item)"
                >
                  <td>
                    <div class="d-flex align-center gap-3 py-2">
                      <VIcon
                        v-if="canReorder"
                        icon="ri-draggable"
                        size="18"
                        class="text-medium-emphasis st-drag-handle"
                      />
                      <VAvatar
                        rounded="lg"
                        size="52"
                        color="grey-200"
                      >
                        <VImg
                          v-if="item.image_url"
                          :src="item.image_url"
                          cover
                        />
                        <VIcon
                          v-else
                          icon="ri-image-line"
                        />
                      </VAvatar>
                      <div>
                        <div class="font-weight-semibold">
                          {{ item.name }}
                        </div>
                        <div
                          class="text-caption text-medium-emphasis text-truncate"
                          style="max-width: 260px;"
                        >
                          {{ item.description || 'Sin descripción' }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <strong>{{ formatPriceWithConversion(item.price, item.currency).primary }}</strong>
                    <div class="text-caption text-medium-emphasis">
                      {{ item.currency }}
                    </div>
                  </td>
                  <td class="text-body-2">
                    {{ formatPriceWithConversion(item.price, item.currency).secondary }}
                  </td>
                  <td>
                    <VChip
                      size="small"
                      :color="item.stock > 0 ? 'success' : 'error'"
                      variant="tonal"
                    >
                      {{ item.stock }} uds
                    </VChip>
                  </td>
                  <td>
                    <div class="d-flex gap-1 flex-wrap">
                      <VChip
                        size="x-small"
                        :color="item.show_on_landing ? 'primary' : 'default'"
                        variant="tonal"
                      >
                        Landing
                      </VChip>
                      <VChip
                        size="x-small"
                        :color="item.show_on_tv ? 'info' : 'default'"
                        variant="tonal"
                      >
                        TV
                      </VChip>
                    </div>
                  </td>
                  <td>{{ item.tv_order }}</td>
                  <td
                    class="text-right text-no-wrap"
                    @click.stop
                  >
                    <VBtn
                      v-if="isPermission('register_landing')"
                      icon="ri-file-copy-line"
                      variant="text"
                      color="info"
                      size="small"
                      title="Duplicar producto"
                      @click="openDuplicate(item)"
                    />
                    <VBtn
                      v-if="isPermission('edit_landing')"
                      icon="ri-pencil-line"
                      variant="text"
                      size="small"
                      title="Editar producto"
                      @click="openEdit(item)"
                    />
                    <VBtn
                      v-if="isPermission('delete_landing')"
                      icon="ri-delete-bin-line"
                      variant="text"
                      color="error"
                      size="small"
                      title="Eliminar producto"
                      @click="deleteProduct(item)"
                    />
                  </td>
                </tr>
              </tbody>
            </VTable>
          </VCardText>
        </VCard>
      </VWindowItem>

      <VWindowItem value="tv">
        <VCard>
          <VCardTitle class="pa-5 pb-2">
            Configuración de la Pantalla /televisor
          </VCardTitle>
          <VCardText class="pa-5">
            <VForm @submit.prevent="saveTvSettings">
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="tvSettings.title"
                    label="Título principal"
                    required
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="tvSettings.subtitle"
                    label="Subtítulo"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model.number="tvSettings.interval_seconds"
                    label="Segundos por producto"
                    type="number"
                    min="3"
                    max="120"
                    hint="Por defecto 10 segundos"
                    persistent-hint
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                  class="d-flex align-center"
                >
                  <VSwitch
                    v-model="tvSettings.show_stock"
                    color="primary"
                    label="Mostrar stock disponible"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                  class="d-flex align-center"
                >
                  <VSwitch
                    v-model="tvSettings.show_both_currencies"
                    color="primary"
                    label="Mostrar precio en USD y Bs."
                  />
                </VCol>
                <VCol cols="12">
                  <VDivider class="my-2" />
                  <h6 class="text-subtitle-1 font-weight-semibold mt-4 mb-1">
                    WhatsApp de la Landing Page
                  </h6>
                  <p class="text-caption text-medium-emphasis mb-3">
                    Ingresa el número con código de país sin el símbolo + (ej: 584121234567). Se usará en el botón flotante y al consultar disponibilidad de un producto.
                  </p>
                </VCol>
                <VCol
                  cols="12"
                  md="5"
                >
                  <VTextField
                    v-model="tvSettings.whatsapp_number"
                    label="Número de WhatsApp"
                    placeholder="584121234567"
                    prepend-inner-icon="ri-whatsapp-line"
                    hint="Solo números con código de país"
                    persistent-hint
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="7"
                >
                  <VTextField
                    v-model="tvSettings.whatsapp_message"
                    label="Mensaje predeterminado"
                    placeholder="Hola, estoy interesado en sus productos de Supertronick."
                  />
                </VCol>
                <VCol
                  cols="12"
                  class="d-flex justify-end gap-3"
                >
                  <VBtn
                    variant="outlined"
                    prepend-icon="ri-tv-2-line"
                    href="/televisor"
                    target="_blank"
                  >
                    Vista previa /televisor
                  </VBtn>
                  <VBtn
                    type="submit"
                    color="primary"
                    :loading="savingTv"
                    prepend-icon="ri-save-line"
                  >
                    Guardar configuración TV
                  </VBtn>
                </VCol>
              </VRow>
            </VForm>
          </VCardText>
        </VCard>
      </VWindowItem>

      <VWindowItem value="content">
        <VRow>
          <!-- Marcas -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Marcas con las que trabajamos</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addBrand"
                >
                  Agregar marca
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <div
                  v-if="tvSettings.brands.length === 0"
                  class="text-body-2 text-medium-emphasis py-3"
                >
                  Sin marcas agregadas. Haz clic en <strong>Agregar marca</strong>.
                </div>
                <VRow
                  v-for="(brand, idx) in tvSettings.brands"
                  :key="`brand-${idx}`"
                  class="align-center mb-2"
                >
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <VTextField
                      v-model="brand.name"
                      label="Nombre de la marca"
                      placeholder="Ej: JBL, Sony, Pioneer..."
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="10"
                    md="7"
                  >
                    <VTextField
                      v-model="brand.logo_url"
                      label="URL del logo (opcional)"
                      placeholder="https://..."
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="2"
                    md="1"
                    class="text-right"
                  >
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeBrand(idx)"
                    />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Preguntas Frecuentes -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Preguntas Frecuentes (FAQ)</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addFaq"
                >
                  Agregar pregunta
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <div
                  v-if="tvSettings.faqs.length === 0"
                  class="text-body-2 text-medium-emphasis py-3"
                >
                  Sin preguntas frecuentes. Haz clic en <strong>Agregar pregunta</strong>.
                </div>
                <VCard
                  v-for="(faq, idx) in tvSettings.faqs"
                  :key="`faq-${idx}`"
                  variant="outlined"
                  class="mb-3 pa-4"
                >
                  <div class="d-flex justify-space-between align-center mb-2">
                    <span class="text-caption font-weight-semibold text-primary">
                      Pregunta #{{ idx + 1 }}
                    </span>
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeFaq(idx)"
                    />
                  </div>
                  <VTextField
                    v-model="faq.question"
                    label="Pregunta"
                    placeholder="Ej: ¿Realizan envíos nacionales?"
                    density="compact"
                    class="mb-3"
                  />
                  <VTextarea
                    v-model="faq.answer"
                    label="Respuesta"
                    rows="2"
                    density="compact"
                    hide-details
                  />
                </VCard>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Redes sociales y contacto -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2">
                Redes Sociales y Contacto
              </VCardTitle>
              <VCardText class="pa-5">
                <VRow>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.instagram"
                      label="Instagram (URL)"
                      placeholder="https://instagram.com/supertronick"
                      prepend-inner-icon="ri-instagram-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.facebook"
                      label="Facebook (URL)"
                      placeholder="https://facebook.com/supertronick"
                      prepend-inner-icon="ri-facebook-circle-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.tiktok"
                      label="TikTok (URL)"
                      placeholder="https://tiktok.com/@supertronick"
                      prepend-inner-icon="ri-tiktok-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="4"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.email"
                      label="Correo de contacto"
                      placeholder="ventas@supertronick.com"
                      prepend-inner-icon="ri-mail-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="6"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.address"
                      label="Dirección de tienda"
                      placeholder="Av. Principal, Local #..."
                      prepend-inner-icon="ri-map-pin-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="6"
                  >
                    <VTextField
                      v-model="tvSettings.social_links.schedule"
                      label="Horario de atención"
                      placeholder="Lun - Sáb: 8:30 AM - 6:00 PM"
                      prepend-inner-icon="ri-time-line"
                      density="compact"
                    />
                  </VCol>
                  <VCol cols="12">
                    <VTextField
                      v-model="tvSettings.maps_embed_url"
                      label="Google Maps Embed URL (iframe src)"
                      placeholder="https://www.google.com/maps/embed?pb=..."
                      prepend-inner-icon="ri-map-2-line"
                      density="compact"
                      hint="En Google Maps → Compartir → Insertar un mapa → copia la URL dentro de src='...'"
                      persistent-hint
                    />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Banners Promocionales -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Banners Promocionales (Slider)</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addBanner"
                >
                  Agregar banner
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VCard
                  v-for="(banner, idx) in tvSettings.banners"
                  :key="`banner-${idx}`"
                  variant="outlined"
                  class="mb-3 pa-4"
                >
                  <div class="d-flex justify-space-between align-center mb-2">
                    <span class="text-caption font-weight-semibold text-primary">Banner #{{ idx + 1 }}</span>
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeBanner(idx)"
                    />
                  </div>
                  <VRow>
                    <VCol
                      cols="12"
                      md="4"
                    >
                      <VTextField
                        v-model="banner.tag"
                        label="Etiqueta"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="8"
                    >
                      <VTextField
                        v-model="banner.title"
                        label="Título"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="banner.subtitle"
                        label="Subtítulo"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="banner.image_url"
                        label="Imagen de fondo URL (opcional)"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="banner.cta_text"
                        label="Texto del botón"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="banner.cta_link"
                        label="Enlace del botón"
                        density="compact"
                      />
                    </VCol>
                  </VRow>
                </VCard>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Beneficios -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Beneficios / Propuesta de valor</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addBenefit"
                >
                  Agregar beneficio
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VRow
                  v-for="(ben, idx) in tvSettings.benefits"
                  :key="`ben-${idx}`"
                  class="align-center mb-2"
                >
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="ben.icon"
                      label="Icono (RemixIcon)"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VTextField
                      v-model="ben.title"
                      label="Título"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="10"
                    md="5"
                  >
                    <VTextField
                      v-model="ben.description"
                      label="Descripción"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="2"
                    md="1"
                    class="text-right"
                  >
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeBenefit(idx)"
                    />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Métodos de pago -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Métodos de pago aceptados</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addPaymentMethod"
                >
                  Agregar método
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VRow
                  v-for="(pm, idx) in tvSettings.payment_methods"
                  :key="`pm-${idx}`"
                  class="align-center mb-2"
                >
                  <VCol
                    cols="12"
                    md="5"
                  >
                    <VTextField
                      v-model="pm.name"
                      label="Nombre"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="10"
                    md="6"
                  >
                    <VTextField
                      v-model="pm.icon"
                      label="Icono (RemixIcon)"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="2"
                    md="1"
                    class="text-right"
                  >
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removePaymentMethod(idx)"
                    />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Nosotros y Métricas -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Sección "Nosotros" y Métricas</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addAboutStat"
                >
                  Agregar métrica
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VTextField
                  v-model="tvSettings.about.title"
                  label="Título"
                  density="compact"
                  class="mb-3"
                />
                <VTextarea
                  v-model="tvSettings.about.description"
                  label="Descripción / Historia"
                  rows="3"
                  density="compact"
                  class="mb-4"
                />
                <VRow
                  v-for="(st, idx) in tvSettings.about.stats"
                  :key="`stat-${idx}`"
                  class="align-center mb-2"
                >
                  <VCol
                    cols="5"
                    md="4"
                  >
                    <VTextField
                      v-model="st.value"
                      label="Valor (ej: 10+)"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="5"
                    md="7"
                  >
                    <VTextField
                      v-model="st.label"
                      label="Etiqueta (ej: Años de experiencia)"
                      density="compact"
                      hide-details
                    />
                  </VCol>
                  <VCol
                    cols="2"
                    md="1"
                    class="text-right"
                  >
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeAboutStat(idx)"
                    />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Testimonios -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Testimonios / Reseñas de Clientes</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addTestimonial"
                >
                  Agregar testimonio
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VCard
                  v-for="(t, idx) in tvSettings.testimonials"
                  :key="`test-${idx}`"
                  variant="outlined"
                  class="mb-3 pa-4"
                >
                  <div class="d-flex justify-space-between align-center mb-2">
                    <span class="text-caption font-weight-semibold text-primary">Testimonio #{{ idx + 1 }}</span>
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeTestimonial(idx)"
                    />
                  </div>
                  <VRow>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="t.name"
                        label="Nombre del cliente"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model.number="t.rating"
                        label="Estrellas (1-5)"
                        type="number"
                        min="1"
                        max="5"
                        density="compact"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextarea
                        v-model="t.comment"
                        label="Comentario"
                        rows="2"
                        density="compact"
                        hide-details
                      />
                    </VCol>
                  </VRow>
                </VCard>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Combos / Kits de Sonido -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Combos / Kits de Sonido</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addCombo"
                >
                  Agregar combo
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VCard
                  v-for="(c, idx) in tvSettings.combos"
                  :key="`combo-${idx}`"
                  variant="outlined"
                  class="mb-3 pa-4"
                >
                  <div class="d-flex justify-space-between align-center mb-2">
                    <span class="text-caption font-weight-semibold text-primary">Combo #{{ idx + 1 }}</span>
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeCombo(idx)"
                    />
                  </div>
                  <VRow>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="c.name"
                        label="Nombre del combo"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="3"
                    >
                      <VTextField
                        v-model.number="c.price"
                        label="Precio combo"
                        type="number"
                        step="0.01"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="3"
                    >
                      <VTextField
                        v-model.number="c.old_price"
                        label="Precio normal"
                        type="number"
                        step="0.01"
                        density="compact"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextField
                        v-model="c.items"
                        label="¿Qué incluye?"
                        placeholder="Ej: Planta + Bajo + Cajón + Cableado"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="c.description"
                        label="Descripción corta"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="6"
                    >
                      <VTextField
                        v-model="c.image_url"
                        label="Imagen URL (opcional)"
                        density="compact"
                      />
                    </VCol>
                  </VRow>
                </VCard>
              </VCardText>
            </VCard>
          </VCol>

          <!-- Galería de Proyectos / Instalaciones -->
          <VCol cols="12">
            <VCard>
              <VCardTitle class="pa-5 pb-2 d-flex justify-space-between align-center flex-wrap gap-2">
                <span>Galería de Proyectos e Instalaciones</span>
                <VBtn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="ri-add-line"
                  @click="addGalleryItem"
                >
                  Agregar proyecto
                </VBtn>
              </VCardTitle>
              <VCardText class="pa-5">
                <VCard
                  v-for="(g, idx) in tvSettings.gallery"
                  :key="`gal-${idx}`"
                  variant="outlined"
                  class="mb-3 pa-4"
                >
                  <div class="d-flex justify-space-between align-center mb-2">
                    <span class="text-caption font-weight-semibold text-primary">Proyecto #{{ idx + 1 }}</span>
                    <VBtn
                      icon="ri-delete-bin-line"
                      color="error"
                      variant="text"
                      size="small"
                      @click="removeGalleryItem(idx)"
                    />
                  </div>
                  <VRow>
                    <VCol
                      cols="12"
                      md="5"
                    >
                      <VTextField
                        v-model="g.title"
                        label="Título"
                        placeholder="Ej: Instalación Corolla 2020"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <VTextField
                        v-model="g.category"
                        label="Categoría"
                        placeholder="Car Audio / Hogar"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="4"
                    >
                      <VTextField
                        v-model="g.image_url"
                        label="URL de la foto"
                        placeholder="https://..."
                        density="compact"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextField
                        v-model="g.description"
                        label="Descripción"
                        density="compact"
                        hide-details
                      />
                    </VCol>
                  </VRow>
                </VCard>

                <div class="d-flex justify-end mt-5">
                  <VBtn
                    color="primary"
                    :loading="savingTv"
                    prepend-icon="ri-save-line"
                    @click="saveTvSettings"
                  >
                    Guardar todo el contenido de la Landing Page
                  </VBtn>
                </div>
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
      </VWindowItem>
    </VWindow>

    <!-- Dialog Create/Editar Producto -->
    <VDialog
      v-model="dialog"
      max-width="720"
      persistent
    >
      <VCard>
        <VCardTitle class="pa-5 d-flex justify-space-between align-center">
          <span>{{ isEditing ? 'Editar producto' : 'Nuevo producto para Landing / TV' }}</span>
          <VBtn
            icon="ri-close-line"
            variant="text"
            @click="dialog = false"
          />
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-5">
          <VRow>
            <VCol
              cols="12"
              md="4"
              class="text-center"
            >
              <VCard
                variant="tonal"
                class="d-flex align-center justify-center mb-3 overflow-hidden"
                height="180"
              >
                <img
                  v-if="imagePreview"
                  :src="imagePreview"
                  alt="Vista previa"
                  style="max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; padding: 8px; display: block;"
                >
                <VIcon
                  v-else
                  icon="ri-image-add-line"
                  size="48"
                  class="text-medium-emphasis"
                />
              </VCard>
              <input
                ref="fileInput"
                type="file"
                accept="image/png, image/jpeg, image/webp"
                hidden
                @change="onFileChange"
              >
              <VBtn
                size="small"
                color="primary"
                variant="tonal"
                block
                prepend-icon="ri-upload-2-line"
                @click="fileInput?.click()"
              >
                Subir foto
              </VBtn>
            </VCol>

            <VCol
              cols="12"
              md="8"
            >
              <VRow>
                <VCol cols="12">
                  <VTextField
                    v-model="form.name"
                    label="Nombre del producto"
                    required
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.category"
                    label="Categoría"
                    placeholder="Ej: Sonido, Plantas, Accesorios..."
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="form.badge"
                    label="Etiqueta destacada"
                    clearable
                    :items="[
                      { title: 'Ninguna', value: '' },
                      { title: 'NUEVO', value: 'NUEVO' },
                      { title: 'MÁS VENDIDO', value: 'MAS_VENDIDO' },
                      { title: 'OFERTA', value: 'OFERTA' },
                    ]"
                  />
                </VCol>
                <VCol cols="12">
                  <VAutocomplete
                    label="Vincular con producto del inventario (opcional)"
                    :items="inventoryOptions"
                    item-title="title"
                    return-object
                    clearable
                    density="compact"
                    prepend-inner-icon="ri-link"
                    hint="Al vincular, podrás sincronizar stock y precio automáticamente."
                    persistent-hint
                    @update:model-value="onSelectInventoryProduct"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.brand"
                    label="Marca"
                    placeholder="Ej: JBL, Taramps, Pioneer..."
                    density="compact"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.model"
                    label="Modelo"
                    placeholder="Ej: MD 1200.1"
                    density="compact"
                  />
                </VCol>
                <VCol cols="12">
                  <VTextarea
                    v-model="form.description"
                    label="Características / Descripción"
                    rows="3"
                    placeholder="Ej: Bluetooth 5.3, 200W RMS, batería 12h, garantía 6 meses..."
                  />
                </VCol>
                <VCol cols="12">
                  <div class="text-caption font-weight-semibold text-primary mb-2">
                    Ficha técnica de audio (opcional)
                  </div>
                  <VRow density="compact">
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.rms_watts"
                        label="Potencia RMS"
                        placeholder="Ej: 1200W"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.peak_watts"
                        label="Potencia Pico"
                        placeholder="Ej: 2400W"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.impedance"
                        label="Impedancia (Ω)"
                        placeholder="Ej: 2 Ω"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.channels"
                        label="Canales"
                        placeholder="Ej: 4 Canales"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.inches"
                        label="Pulgadas"
                        placeholder="Ej: 12&quot;"
                        density="compact"
                      />
                    </VCol>
                    <VCol
                      cols="6"
                      md="4"
                    >
                      <VTextField
                        v-model="form.specs.connectivity"
                        label="Conectividad"
                        placeholder="Ej: BT / USB / RCA"
                        density="compact"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTextField
                        v-model="form.specs.frequency_response"
                        label="Respuesta de frecuencia"
                        placeholder="Ej: 20Hz - 20kHz"
                        density="compact"
                      />
                    </VCol>
                  </VRow>
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VTextField
                    v-model.number="form.price"
                    label="Precio"
                    type="number"
                    step="0.01"
                    min="0"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VTextField
                    v-model.number="form.old_price"
                    label="Precio anterior (opcional)"
                    type="number"
                    step="0.01"
                    min="0"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VSelect
                    v-model="form.currency"
                    label="Moneda"
                    :items="[
                      { title: 'Dólar (USD $)', value: 'USD' },
                      { title: 'Bolívares (VES Bs.)', value: 'VES' },
                    ]"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VTextField
                    v-model.number="form.stock"
                    label="Stock"
                    type="number"
                    min="0"
                  />
                </VCol>
                <VCol cols="12">
                  <VAlert
                    type="info"
                    variant="tonal"
                    density="compact"
                  >
                    <strong>{{ previewConversion.primary }}</strong>
                    <span class="mx-2">≈</span>
                    <strong>{{ previewConversion.secondary }}</strong>
                    <span class="text-caption ms-2">(Tasa BCV: {{ Number(currency.effective_rate || 0).toFixed(2) }})</span>
                  </VAlert>
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VSwitch
                    v-model="form.show_on_landing"
                    color="primary"
                    label="Mostrar en Landing"
                    hide-details
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VSwitch
                    v-model="form.show_on_tv"
                    color="info"
                    label="Mostrar en TV"
                    hide-details
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model.number="form.tv_order"
                    label="Orden TV"
                    type="number"
                    min="0"
                    density="compact"
                  />
                </VCol>
              </VRow>
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4 justify-end">
          <VBtn
            variant="text"
            @click="dialog = false"
          >
            Cancelar
          </VBtn>
          <VBtn
            color="primary"
            :loading="saving"
            prepend-icon="ri-save-line"
            @click="saveProduct"
          >
            Guardar producto
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      timeout="3500"
    >
      {{ snackbar.text }}
    </VSnackbar>
  </div>
</template>

<style scoped>
.st-catalog-row {
  cursor: pointer;
  transition: background-color 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.st-catalog-row:hover {
  background-color: rgba(131, 222, 95, 0.06);
}

.st-drag-handle {
  cursor: grab;
  flex-shrink: 0;
  opacity: 0.6;
}

.st-catalog-row:hover .st-drag-handle {
  opacity: 1;
  color: rgb(var(--v-theme-primary)) !important;
}

.st-row-dragging {
  opacity: 0.45;
  cursor: grabbing;
}

.st-row-dragover {
  box-shadow: inset 0 2px 0 0 rgb(var(--v-theme-primary));
  background-color: rgba(131, 222, 95, 0.12) !important;
}
</style>
