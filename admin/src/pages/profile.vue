<script setup>
import avatar1 from '@images/avatars/avatar-1.png'

definePage({
  meta: {
    permission: 'all',
  },
})

const route = useRoute()
const activeTab = ref(route.query.tab === 'security' ? 'security' : 'profile')

watch(() => route.query.tab, val => {
  if (val === 'security' || val === 'profile')
    activeTab.value = val
})

const loading = ref(false)
const saving = ref(false)
const message = ref(null)
const errorMsg = ref(null)

const form = ref({
  name: '',
  surname: '',
  email: '',
  phone: '',
  type_document: 'Cédula de identidad',
  n_document: '',
  gender: 'M',
  role_name: '',
  sucursale_name: '',
  avatar_url: '',
})

const passwordForm = ref({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
})

const showPasswords = ref(false)
const avatarFile = ref(null)
const avatarPreview = ref(null)
const fileInput = ref(null)

const loadProfile = async () => {
  loading.value = true
  try {
    const resp = await $api('profile', { method: 'GET' })
    const u = resp.user
    form.value = {
      name: u.name || '',
      surname: u.surname || '',
      email: u.email || '',
      phone: u.phone || '',
      type_document: u.type_document || 'Cédula de identidad',
      n_document: u.n_document || '',
      gender: u.gender || 'M',
      role_name: u.role?.name || '',
      sucursale_name: u.sucursale?.name || '',
      avatar_url: u.avatar || '',
    }
    avatarPreview.value = u.avatar || null
  }
  catch (err) {
    console.error(err)
    errorMsg.value = 'No se pudo cargar la información del perfil.'
  }
  finally {
    loading.value = false
  }
}

const onAvatarChange = event => {
  const file = event.target.files?.[0]
  if (!file)
    return
  avatarFile.value = file
  avatarPreview.value = URL.createObjectURL(file)
}

const saveProfile = async (isSecurityTab = false) => {
  saving.value = true
  message.value = null
  errorMsg.value = null

  try {
    const fd = new FormData()
    fd.append('name', form.value.name)
    fd.append('surname', form.value.surname || '')
    fd.append('phone', form.value.phone || '')
    fd.append('type_document', form.value.type_document || '')
    fd.append('n_document', form.value.n_document || '')
    fd.append('gender', form.value.gender || 'M')

    if (avatarFile.value)
      fd.append('avatar', avatarFile.value)

    if (isSecurityTab && passwordForm.value.new_password) {
      if (passwordForm.value.new_password !== passwordForm.value.new_password_confirmation) {
        errorMsg.value = 'Las contraseñas nuevas no coinciden.'
        saving.value = false
        return
      }
      fd.append('current_password', passwordForm.value.current_password)
      fd.append('new_password', passwordForm.value.new_password)
      fd.append('new_password_confirmation', passwordForm.value.new_password_confirmation)
    }

    const resp = await $api('profile', {
      method: 'POST',
      body: fd,
    })

    // Sync localStorage user so header updates immediately
    const stored = localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')) : {}
    const updatedUser = {
      ...stored,
      ...resp.user,
    }
    localStorage.setItem('user', JSON.stringify(updatedUser))
    window.dispatchEvent(new CustomEvent('supertronick-user-updated', { detail: updatedUser }))

    form.value.avatar_url = resp.user.avatar || ''
    avatarFile.value = null
    if (isSecurityTab) {
      passwordForm.value = {
        current_password: '',
        new_password: '',
        new_password_confirmation: '',
      }
    }

    message.value = resp.message || 'Perfil actualizado correctamente.'
  }
  catch (err) {
    console.error(err)
    errorMsg.value = err?.data?.message || 'Error al guardar los cambios del perfil.'
  }
  finally {
    saving.value = false
  }
}

onMounted(() => {
  loadProfile()
})
</script>

<template>
  <div>
    <VRow class="mb-4">
      <VCol cols="12">
        <div class="d-flex align-center justify-space-between flex-wrap gap-3">
          <div>
            <h4 class="text-h4 font-weight-bold mb-1">
              Mi Perfil y Configuración
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Administra tus datos personales, foto de perfil y contraseña de acceso
            </p>
          </div>
        </div>
      </VCol>
    </VRow>

    <VAlert
      v-if="message"
      type="success"
      variant="tonal"
      closable
      class="mb-4"
      @click:close="message = null"
    >
      {{ message }}
    </VAlert>

    <VAlert
      v-if="errorMsg"
      type="error"
      variant="tonal"
      closable
      class="mb-4"
      @click:close="errorMsg = null"
    >
      {{ errorMsg }}
    </VAlert>

    <VTabs
      v-model="activeTab"
      class="mb-5"
    >
      <VTab value="profile">
        <VIcon
          icon="ri-user-line"
          start
        />
        Perfil
      </VTab>
      <VTab value="security">
        <VIcon
          icon="ri-lock-password-line"
          start
        />
        Configuración y Seguridad
      </VTab>
    </VTabs>

    <VCard :loading="loading">
      <VWindow v-model="activeTab">
        <VWindowItem value="profile">
          <VCardText class="pa-6">
            <div class="d-flex align-center gap-6 mb-6 flex-wrap">
              <VAvatar
                size="96"
                rounded="lg"
                class="elevation-2"
              >
                <VImg :src="avatarPreview || avatar1" />
              </VAvatar>

              <div>
                <div class="d-flex gap-3 flex-wrap mb-2">
                  <input
                    ref="fileInput"
                    type="file"
                    accept="image/png, image/jpeg, image/webp"
                    hidden
                    @change="onAvatarChange"
                  >
                  <VBtn
                    color="primary"
                    prepend-icon="ri-upload-2-line"
                    @click="fileInput?.click()"
                  >
                    Cambiar foto
                  </VBtn>
                </div>
                <p class="text-caption text-medium-emphasis mb-0">
                  JPG, PNG o WEBP. Tamaño máximo 3MB.
                </p>
                <div class="d-flex gap-2 mt-2">
                  <VChip
                    v-if="form.role_name"
                    size="small"
                    color="primary"
                    variant="tonal"
                  >
                    {{ form.role_name }}
                  </VChip>
                  <VChip
                    v-if="form.sucursale_name"
                    size="small"
                    color="secondary"
                    variant="tonal"
                  >
                    {{ form.sucursale_name }}
                  </VChip>
                </div>
              </div>
            </div>

            <VDivider class="mb-6" />

            <VForm @submit.prevent="saveProfile(false)">
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.name"
                    label="Nombre"
                    required
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.surname"
                    label="Apellido"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.email"
                    label="Correo electrónico"
                    disabled
                    hint="El correo no se puede cambiar desde el perfil."
                    persistent-hint
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.phone"
                    label="Teléfono"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VSelect
                    v-model="form.type_document"
                    label="Tipo de documento"
                    :items="['Cédula de identidad']"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.n_document"
                    label="Número de documento"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VSelect
                    v-model="form.gender"
                    label="Género"
                    :items="[
                      { title: 'Masculino', value: 'M' },
                      { title: 'Femenino', value: 'F' },
                    ]"
                  />
                </VCol>

                <VCol
                  cols="12"
                  class="d-flex justify-end gap-3 mt-2"
                >
                  <VBtn
                    type="submit"
                    color="primary"
                    :loading="saving"
                    prepend-icon="ri-save-line"
                  >
                    Guardar cambios
                  </VBtn>
                </VCol>
              </VRow>
            </VForm>
          </VCardText>
        </VWindowItem>

        <VWindowItem value="security">
          <VCardText class="pa-6">
            <h6 class="text-h6 mb-1">
              Cambiar contraseña
            </h6>
            <p class="text-body-2 text-medium-emphasis mb-6">
              Usa una contraseña segura de al menos 6 caracteres.
            </p>

            <VForm @submit.prevent="saveProfile(true)">
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="passwordForm.current_password"
                    label="Contraseña actual"
                    :type="showPasswords ? 'text' : 'password'"
                    :append-inner-icon="showPasswords ? 'ri-eye-off-line' : 'ri-eye-line'"
                    @click:append-inner="showPasswords = !showPasswords"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                  class="d-none d-md-block"
                />
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="passwordForm.new_password"
                    label="Nueva contraseña"
                    :type="showPasswords ? 'text' : 'password'"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="passwordForm.new_password_confirmation"
                    label="Confirmar nueva contraseña"
                    :type="showPasswords ? 'text' : 'password'"
                  />
                </VCol>

                <VCol
                  cols="12"
                  class="d-flex justify-end mt-2"
                >
                  <VBtn
                    type="submit"
                    color="primary"
                    :loading="saving"
                    prepend-icon="ri-shield-check-line"
                  >
                    Actualizar contraseña
                  </VBtn>
                </VCol>
              </VRow>
            </VForm>
          </VCardText>
        </VWindowItem>
      </VWindow>
    </VCard>
  </div>
</template>
