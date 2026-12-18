<script setup>
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import avatar1 from '@images/avatars/avatar-1.png'

const userProfileList = [
  { type: 'divider' },
  {
    type: 'navItem',
    icon: 'ri-user-line',
    title: 'Perfil',
    to: { path: '/profile', query: { tab: 'profile' } },
  },
  {
    type: 'navItem',
    icon: 'ri-settings-4-line',
    title: 'Configuración',
    to: { path: '/profile', query: { tab: 'security' } },
  },
  { type: 'divider' },
]

const user = ref(localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')) : null)
const router = useRouter()

const onUserUpdated = event => {
  user.value = event.detail || (localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')) : null)
}

onMounted(() => {
  window.addEventListener('supertronick-user-updated', onUserUpdated)
})

onBeforeUnmount(() => {
  window.removeEventListener('supertronick-user-updated', onUserUpdated)
})

const logout = async () => {
  localStorage.removeItem('user')
  localStorage.removeItem('token')
  await router.push('/login')
}
</script>

<template>
  <VBadge
    dot
    bordered
    location="bottom right"
    offset-x="2"
    offset-y="2"
    color="success"
    class="user-profile-badge"
  >
    <VAvatar
      class="cursor-pointer"
      size="38"
    >
      <VImg :src="user && user.avatar ? user.avatar : avatar1" />

      <!-- SECTION Menu -->
      <VMenu
        activator="parent"
        width="230"
        location="bottom end"
        offset="15px"
      >
        <VList>
          <VListItem class="px-4">
            <div
              v-if="user"
              class="d-flex gap-x-2 align-center"
            >
              <VAvatar>
                <VImg :src="user.avatar ? user.avatar : avatar1" />
              </VAvatar>

              <div>
                <div class="text-body-2 font-weight-medium text-high-emphasis">
                  {{ user.full_name || user.name }}
                </div>
                <div class="text-capitalize text-caption text-disabled">
                  {{ user.role?.name || '' }}
                </div>
              </div>
            </div>
          </VListItem>

          <PerfectScrollbar :options="{ wheelPropagation: false }">
            <template
              v-for="(item, idx) in userProfileList"
              :key="item.title || `div-${idx}`"
            >
              <VListItem
                v-if="item.type === 'navItem'"
                :to="item.to"
                class="px-4"
              >
                <template #prepend>
                  <VIcon
                    :icon="item.icon"
                    size="22"
                  />
                </template>

                <VListItemTitle>{{ item.title }}</VListItemTitle>
              </VListItem>

              <VDivider
                v-else
                class="my-1"
              />
            </template>

            <VListItem class="px-4">
              <VBtn
                block
                color="error"
                size="small"
                append-icon="ri-logout-box-r-line"
                @click="logout"
              >
                Cerrar sesión
              </VBtn>
            </VListItem>
          </PerfectScrollbar>
        </VList>
      </VMenu>
      <!-- !SECTION -->
    </VAvatar>
  </VBadge>
</template>

<style lang="scss">
.user-profile-badge {
  &.v-badge--bordered.v-badge--dot .v-badge__badge::after {
    color: rgb(var(--v-theme-background));
  }
}
</style>
