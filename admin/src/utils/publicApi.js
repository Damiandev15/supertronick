import { ofetch } from 'ofetch'

export const $publicApi = ofetch.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
})
