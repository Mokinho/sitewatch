import { createDemoApi } from './demo'
import { createHttpApi } from './http'

export const api = import.meta.env.VITE_DEMO === 'true'
  ? createDemoApi()
  : createHttpApi(import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api')

export { tokenStore } from './http'
export * from './types'
