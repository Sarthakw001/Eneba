/** Brand name in one place, so it is easy to change. */
export const BRAND_NAME = 'keyverse'

/** Base URL of the Symfony API. Empty = same origin (dev proxy or single Docker image). */
export const API_BASE_URL: string = (import.meta.env.VITE_API_URL ?? '').replace(/\/$/, '')
