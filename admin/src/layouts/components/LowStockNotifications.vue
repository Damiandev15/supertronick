<script setup>
const alerts = ref([])
const readIds = ref([])
const dismissedIds = ref([])
const isOpen = ref(false)
const isLoading = ref(false)

const READ_KEY = 'supertronick_stock_alerts_read'
const DISMISSED_KEY = 'supertronick_stock_alerts_dismissed'

const loadLocalState = () => {
  try {
    readIds.value = JSON.parse(localStorage.getItem(READ_KEY) || '[]')
    dismissedIds.value = JSON.parse(localStorage.getItem(DISMISSED_KEY) || '[]')
  }
  catch {
    readIds.value = []
    dismissedIds.value = []
  }
}

const saveLocalState = () => {
  localStorage.setItem(READ_KEY, JSON.stringify(readIds.value))
  localStorage.setItem(DISMISSED_KEY, JSON.stringify(dismissedIds.value))
}

const fetchAlerts = async () => {
  isLoading.value = true
  try {
    const resp = await $api('products/index?page=1', {
      method: 'POST',
      body: {},
    })

    const rows = resp?.products?.data || []

    alerts.value = rows
      .map(item => {
        const totalStock = (item.warehouses || []).reduce((sum, w) => sum + Number(w.stock || 0), 0)

        return {
          id: item.id,
          sku: item.sku || '—',
          title: item.title,
          totalStock,
          price: item.price_general,
        }
      })
      .filter(item => item.totalStock <= 5)
  }
  catch {
    alerts.value = []
  }
  finally {
    isLoading.value = false
  }
}

const visibleAlerts = computed(() =>
  alerts.value.filter(a => !dismissedIds.value.includes(a.id)),
)

const unreadCount = computed(() =>
  visibleAlerts.value.filter(a => !readIds.value.includes(a.id)).length,
)

const isRead = id => readIds.value.includes(id)

const markAsRead = id => {
  if (!readIds.value.includes(id)) {
    readIds.value.push(id)
    saveLocalState()
  }
}

const markAllAsRead = () => {
  visibleAlerts.value.forEach(a => {
    if (!readIds.value.includes(a.id))
      readIds.value.push(a.id)
  })
  saveLocalState()
}

const removeAlert = id => {
  if (!dismissedIds.value.includes(id)) {
    dismissedIds.value.push(id)
    saveLocalState()
  }
}

const removeAllAlerts = () => {
  visibleAlerts.value.forEach(a => {
    if (!dismissedIds.value.includes(a.id))
      dismissedIds.value.push(a.id)
  })
  saveLocalState()
}

onMounted(() => {
  loadLocalState()
  fetchAlerts()
})
</script>

<template>
  <VMenu
    v-model="isOpen"
    :close-on-content-click="false"
    location="bottom end"
    offset="12"
    max-width="380"
    width="380"
  >
    <template #activator="{ props }">
      <IconBtn
        v-bind="props"
        class="me-3"
        title="Notificaciones de stock bajo"
      >
        <VBadge
          :model-value="unreadCount > 0"
          :content="unreadCount > 99 ? '99+' : unreadCount"
          color="error"
          offset-x="2"
          offset-y="2"
        >
          <VIcon icon="ri-notification-3-line" />
        </VBadge>
      </IconBtn>
    </template>

    <VCard>
      <VCardItem class="py-3">
        <VCardTitle class="text-subtitle-1 d-flex align-center gap-2">
          <VIcon
            icon="ri-error-warning-line"
            color="warning"
            size="20"
          />
          <span>Alertas de Stock Bajo</span>
          <VChip
            size="x-small"
            color="warning"
            variant="tonal"
          >
            {{ visibleAlerts.length }}
          </VChip>
        </VCardTitle>
        <template #append>
          <div class="d-flex align-center gap-1">
            <IconBtn
              v-if="unreadCount > 0"
              size="small"
              title="Marcar todas como leídas"
              @click="markAllAsRead"
            >
              <VIcon
                icon="ri-check-double-line"
                size="18"
              />
            </IconBtn>
            <IconBtn
              v-if="visibleAlerts.length > 0"
              size="small"
              color="error"
              title="Eliminar todas"
              @click="removeAllAlerts"
            >
              <VIcon
                icon="ri-delete-bin-6-line"
                size="18"
              />
            </IconBtn>
          </div>
        </template>
      </VCardItem>

      <VDivider />

      <div
        v-if="isLoading"
        class="d-flex justify-center py-6"
      >
        <VProgressCircular
          indeterminate
          size="24"
          color="primary"
        />
      </div>

      <div
        v-else-if="visibleAlerts.length === 0"
        class="text-center py-6 text-body-2 text-medium-emphasis"
      >
        No hay notificaciones de stock bajo.
      </div>

      <VList
        v-else
        density="compact"
        max-height="340"
        class="overflow-y-auto py-0"
      >
        <template
          v-for="(item, index) in visibleAlerts"
          :key="item.id"
        >
          <VListItem
            :class="{ 'bg-var-theme-background': !isRead(item.id) }"
            class="py-2"
          >
            <VListItemTitle
              class="text-body-2 text-wrap"
              :class="{ 'font-weight-bold': !isRead(item.id) }"
            >
              {{ item.title }}
            </VListItemTitle>
            <VListItemSubtitle class="text-caption d-flex align-center gap-2 mt-1">
              <span>SKU: {{ item.sku }}</span>
              <VChip
                size="x-small"
                :color="Number(item.totalStock) <= 0 ? 'error' : 'warning'"
                variant="tonal"
              >
                {{ item.totalStock }} uds
              </VChip>
            </VListItemSubtitle>
            <template #append>
              <div class="d-flex align-center gap-1">
                <IconBtn
                  v-if="!isRead(item.id)"
                  size="x-small"
                  color="success"
                  title="Marcar como leída"
                  @click="markAsRead(item.id)"
                >
                  <VIcon
                    icon="ri-check-line"
                    size="16"
                  />
                </IconBtn>
                <IconBtn
                  size="x-small"
                  color="error"
                  title="Eliminar notificación"
                  @click="removeAlert(item.id)"
                >
                  <VIcon
                    icon="ri-close-line"
                    size="16"
                  />
                </IconBtn>
              </div>
            </template>
          </VListItem>
          <VDivider v-if="index < visibleAlerts.length - 1" />
        </template>
      </VList>
    </VCard>
  </VMenu>
</template>
