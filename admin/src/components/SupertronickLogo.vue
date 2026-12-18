<script setup>
import { useTheme } from 'vuetify'
import logoDark from '@images/logo/supertronick-dark.png'
import logoLight from '@images/logo/supertronick-light.png'

const props = defineProps({
  height: {
    type: [Number, String],
    default: 32,
  },
  forceLight: {
    type: Boolean,
    default: false,
  },
  forceDark: {
    type: Boolean,
    default: false,
  },
})

const theme = useTheme()

const src = computed(() => {
  if (props.forceLight)
    return logoLight
  if (props.forceDark)
    return logoDark

  return theme.global.current.value.dark ? logoLight : logoDark
})

const computedStyle = computed(() => ({
  height: typeof props.height === 'number' ? `${props.height}px` : props.height,
  width: 'auto',
  maxWidth: '100%',
  objectFit: 'contain',
  display: 'block',
}))
</script>

<template>
  <img
    :src="src"
    alt="Supertronick - Elite Sound"
    :style="computedStyle"
  >
</template>
