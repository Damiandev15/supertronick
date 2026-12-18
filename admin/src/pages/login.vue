<script setup>
import SupertronickLogo from '../components/SupertronickLogo.vue'
import { $api } from '../utils/api'

definePage({
  meta: {
    layout: 'blank',
    unauthenticatedOnly: true,
  },
})

const form = ref({
  email: '',
  password: '',
})

const errorMsg = ref(null)
const successMsg = ref(null)
const loading = ref(false)
const isPasswordVisible = ref(false)

const route = useRoute()
const router = useRouter()

const eqBars = [
  { delay: '0s', duration: '1.15s', height: 42 },
  { delay: '0.18s', duration: '0.92s', height: 74 },
  { delay: '0.08s', duration: '1.28s', height: 92 },
  { delay: '0.26s', duration: '0.86s', height: 58 },
  { delay: '0.14s', duration: '1.08s', height: 100 },
  { delay: '0.32s', duration: '0.96s', height: 68 },
  { delay: '0.04s', duration: '1.22s', height: 84 },
  { delay: '0.22s', duration: '0.88s', height: 48 },
  { delay: '0.12s', duration: '1.12s', height: 96 },
  { delay: '0.28s', duration: '0.94s', height: 62 },
  { delay: '0.16s', duration: '1.2s', height: 78 },
  { delay: '0.06s', duration: '1.02s', height: 38 },
]

const features = [
  { icon: 'ri-equalizer-line', label: 'Control de inventario y kardex' },
  { icon: 'ri-exchange-dollar-line', label: 'Conversión automática a tasa BCV' },
  { icon: 'ri-tv-2-line', label: 'Catálogo web y pantalla /televisor' },
]

const login = async () => {
  errorMsg.value = null
  successMsg.value = null
  loading.value = true

  try {
    const resp = await $api('auth/login', {
      method: 'POST',
      body: {
        email: form.value.email,
        password: form.value.password,
      },
      onResponseError({ response }) {
        errorMsg.value = response?._data?.error
          ? 'Credenciales incorrectas. Verifica tu correo y contraseña.'
          : 'No se pudo iniciar sesión. Intenta nuevamente.'
      },
    })

    localStorage.setItem('token', resp.access_token)
    localStorage.setItem('user', JSON.stringify(resp.user))
    successMsg.value = '¡Bienvenido! Ingresando al panel...'

    await nextTick(() => {
      const target = route.query.to && route.query.to !== '/' ? String(route.query.to) : '/dashboard'

      router.replace(target)
    })
  }
  catch {
    if (!errorMsg.value)
      errorMsg.value = 'Error de conexión con el servidor.'
  }
  finally {
    loading.value = false
  }
}
</script>

<template>
  <VRow
    no-gutters
    class="st-auth-wrapper"
  >
    <!-- Panel visual temático de sonido (Desktop) -->
    <VCol
      md="7"
      lg="8"
      class="d-none d-md-flex flex-column justify-space-between st-auth-hero"
    >
      <div class="st-auth-grid-overlay" />
      <div class="st-sound-rings" />

      <div class="position-relative pa-10">
        <RouterLink
          to="/"
          class="d-inline-flex text-decoration-none"
        >
          <SupertronickLogo
            :height="42"
            force-light
          />
        </RouterLink>
      </div>

      <div class="position-relative px-10 pb-8 st-hero-center">
        <div class="st-audio-badge mb-6">
          <VIcon
            icon="ri-speaker-3-line"
            size="18"
            color="primary"
          />
          <span>ELITE SOUND • PANEL ADMINISTRATIVO</span>
        </div>

        <h1 class="st-hero-title mb-4">
          Potencia tu negocio de
          <span class="st-accent">sonido profesional</span>
        </h1>

        <p class="st-hero-subtitle mb-8">
          Gestiona stock, ventas, compras, garantías, taller técnico, catálogo digital y pantalla de televisor desde un solo lugar.
        </p>

        <!-- Ecualizador animado -->
        <div
          class="st-eq-container mb-8"
          aria-hidden="true"
        >
          <div
            v-for="(bar, idx) in eqBars"
            :key="idx"
            class="st-eq-bar"
            :style="{
              '--bar-h': `${bar.height}%`,
              'animationDelay': bar.delay,
              'animationDuration': bar.duration,
            }"
          />
        </div>

        <div class="st-features-row">
          <div
            v-for="feat in features"
            :key="feat.label"
            class="st-feature-pill"
          >
            <VIcon
              :icon="feat.icon"
              size="18"
              color="primary"
            />
            <span>{{ feat.label }}</span>
          </div>
        </div>
      </div>

      <div class="position-relative px-10 pb-8 d-flex justify-space-between align-center st-hero-footer">
        <span>Supertronick — Elite Sound</span>
        <span class="d-inline-flex align-center gap-2">
          <span class="st-live-dot" />
          Sistema operativo en tiempo real
        </span>
      </div>
    </VCol>

    <!-- Panel de formulario -->
    <VCol
      cols="12"
      md="5"
      lg="4"
      class="st-auth-form-col d-flex align-center justify-center pa-6"
    >
      <div class="st-auth-card w-100">
        <div class="d-flex d-md-none justify-center mb-6">
          <RouterLink
            to="/"
            class="text-decoration-none"
          >
            <SupertronickLogo
              :height="38"
              force-light
            />
          </RouterLink>
        </div>

        <div class="st-form-icon mb-5">
          <VIcon
            icon="ri-headphone-line"
            size="28"
            color="primary"
          />
        </div>

        <h2 class="text-h4 font-weight-bold text-white mb-2">
          Iniciar sesión
        </h2>
        <p class="st-form-subtitle mb-6">
          Ingresa tus credenciales autorizadas para acceder al sistema.
        </p>

        <VForm @submit.prevent="login">
          <VRow>
            <VCol cols="12">
              <VTextField
                v-model="form.email"
                autofocus
                label="Correo electrónico"
                type="email"
                placeholder="usuario@supertronick.com"
                prepend-inner-icon="ri-mail-line"
                autocomplete="email"
                required
              />
            </VCol>

            <VCol cols="12">
              <VTextField
                v-model="form.password"
                label="Contraseña"
                placeholder="············"
                prepend-inner-icon="ri-lock-password-line"
                :type="isPasswordVisible ? 'text' : 'password'"
                :append-inner-icon="isPasswordVisible ? 'ri-eye-off-line' : 'ri-eye-line'"
                autocomplete="current-password"
                required
                @click:append-inner="isPasswordVisible = !isPasswordVisible"
              />
            </VCol>

            <VCol
              v-if="errorMsg"
              cols="12"
              class="py-1"
            >
              <VAlert
                type="error"
                variant="tonal"
                density="compact"
                closable
                @click:close="errorMsg = null"
              >
                {{ errorMsg }}
              </VAlert>
            </VCol>

            <VCol
              v-if="successMsg"
              cols="12"
              class="py-1"
            >
              <VAlert
                type="success"
                variant="tonal"
                density="compact"
              >
                {{ successMsg }}
              </VAlert>
            </VCol>

            <VCol
              cols="12"
              class="pt-4"
            >
              <VBtn
                block
                size="large"
                color="primary"
                type="submit"
                :loading="loading"
                class="st-submit-btn font-weight-bold"
              >
                Ingresar al sistema
              </VBtn>
            </VCol>

            <VCol
              cols="12"
              class="text-center pt-4"
            >
              <RouterLink
                to="/"
                class="st-back-link d-inline-flex align-center gap-1"
              >
                <VIcon
                  icon="ri-arrow-left-line"
                  size="16"
                />
                Volver al catálogo público
              </RouterLink>
            </VCol>
          </VRow>
        </VForm>
      </div>
    </VCol>
  </VRow>
</template>

<style scoped>
.st-auth-wrapper {
  min-height: 100vh;
  background: #0a0e14;
}

.st-auth-hero {
  position: relative;
  overflow: hidden;
  background:
    radial-gradient(circle at 20% 28%, rgba(131, 222, 95, 0.2), transparent 46%),
    radial-gradient(circle at 82% 76%, rgba(131, 222, 95, 0.14), transparent 44%),
    linear-gradient(155deg, #0b1016 0%, #0e141d 52%, #090d12 100%);
  border-right: 1px solid rgba(131, 222, 95, 0.16);
}

.st-auth-grid-overlay {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(131, 222, 95, 0.045) 1px, transparent 1px),
    linear-gradient(90deg, rgba(131, 222, 95, 0.045) 1px, transparent 1px);
  background-size: 48px 48px;
  mask-image: radial-gradient(circle at 42% 52%, black 20%, transparent 78%);
  pointer-events: none;
}

.st-sound-rings {
  position: absolute;
  top: 50%;
  left: 52%;
  width: 560px;
  height: 560px;
  transform: translate(-50%, -50%);
  border-radius: 50%;
  border: 1px solid rgba(131, 222, 95, 0.16);
  box-shadow:
    0 0 0 70px rgba(131, 222, 95, 0.03),
    0 0 0 140px rgba(131, 222, 95, 0.02);
  pointer-events: none;
}

.st-hero-center {
  max-width: 720px;
}

.st-audio-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: #83de5f;
  background: rgba(131, 222, 95, 0.12);
  border: 1px solid rgba(131, 222, 95, 0.35);
}

.st-hero-title {
  font-size: clamp(2.2rem, 3.6vw, 3.4rem);
  font-weight: 900;
  line-height: 1.08;
  color: #f4f7fb;
}

.st-accent {
  color: #83de5f;
  text-shadow: 0 0 28px rgba(131, 222, 95, 0.35);
}

.st-hero-subtitle {
  font-size: 1.08rem;
  line-height: 1.6;
  color: #b4c0cf;
  max-width: 580px;
}

.st-eq-container {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  height: 92px;
  max-width: 440px;
  padding: 16px 20px;
  border-radius: 18px;
  background: rgba(18, 25, 35, 0.75);
  border: 1px solid rgba(131, 222, 95, 0.25);
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.4), inset 0 0 24px rgba(131, 222, 95, 0.05);
}

.st-eq-bar {
  flex: 1;
  height: var(--bar-h);
  border-radius: 999px;
  background: linear-gradient(180deg, #a7f487 0%, #83de5f 55%, #3a8b24 100%);
  box-shadow: 0 0 12px rgba(131, 222, 95, 0.35);
  transform-origin: bottom center;
  animation: eqPulse ease-in-out infinite alternate;
}

@keyframes eqPulse {
  0% {
    transform: scaleY(0.28);
    opacity: 0.65;
  }
  100% {
    transform: scaleY(1);
    opacity: 1;
  }
}

.st-features-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.st-feature-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 12px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #dce4ef;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.st-hero-footer {
  font-size: 0.85rem;
  color: #8f9cad;
}

.st-live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #83de5f;
  box-shadow: 0 0 10px #83de5f;
}

.st-auth-form-col {
  background:
    radial-gradient(circle at 80% 10%, rgba(131, 222, 95, 0.1), transparent 40%),
    #11161f;
}

.st-auth-card {
  max-width: 420px;
  padding: 36px 32px;
  border-radius: 22px;
  background: rgba(22, 27, 36, 0.92);
  border: 1px solid rgba(131, 222, 95, 0.22);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
}

.st-form-icon {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(131, 222, 95, 0.14);
  border: 1px solid rgba(131, 222, 95, 0.35);
}

.st-form-subtitle {
  font-size: 0.95rem;
  color: #9eabc0;
  line-height: 1.5;
}

.st-submit-btn {
  color: #0e1a0a !important;
  box-shadow: 0 8px 24px rgba(131, 222, 95, 0.3);
}

.st-back-link {
  font-size: 0.9rem;
  font-weight: 600;
  color: #83de5f;
  text-decoration: none;
}

.st-back-link:hover {
  text-decoration: underline;
}

/* Asegura contraste limpio incluso si el tema global está en modo claro */
.st-auth-form-col :deep(.v-field) {
  background: rgba(12, 16, 23, 0.72);
  color: #f4f7fb;
}

.st-auth-form-col :deep(.v-label),
.st-auth-form-col :deep(.v-field__prepend-inner .v-icon),
.st-auth-form-col :deep(.v-field__append-inner .v-icon) {
  color: #9eabc0;
}

.st-auth-form-col :deep(input) {
  color: #f4f7fb !important;
}
</style>
