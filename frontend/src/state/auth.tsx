import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { AUTH_EXPIRED_EVENT, getToken, setToken } from '../api/client'
import { api } from '../api/endpoints'
import type { User } from '../api/types'

interface AuthState {
  user: User | null
  /** false while we check a saved token on page load */
  ready: boolean
  login: (email: string, password: string) => Promise<void>
  register: (email: string, password: string, displayName: string) => Promise<void>
  logout: () => Promise<void>
  /** Replace the signed-in user after the API returned a new copy (new name, new shop). */
  setUser: (user: User) => void
}

const AuthContext = createContext<AuthState | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const [user, setUser] = useState<User | null>(null)
  const [ready, setReady] = useState(() => getToken() === null)

  // A token from the last visit: ask the API who we are.
  useEffect(() => {
    if (!getToken()) return
    api.me()
      .then((r) => setUser(r.user))
      .catch(() => setToken(null))
      .finally(() => setReady(true))
  }, [])

  // The API said the token is dead (expired or logged out elsewhere).
  useEffect(() => {
    const onExpired = () => {
      setToken(null)
      setUser(null)
    }
    window.addEventListener(AUTH_EXPIRED_EVENT, onExpired)
    return () => window.removeEventListener(AUTH_EXPIRED_EVENT, onExpired)
  }, [])

  const login = useCallback(async (email: string, password: string) => {
    const r = await api.login({ email, password })
    setToken(r.token)
    setUser(r.user)
  }, [])

  const register = useCallback(async (email: string, password: string, displayName: string) => {
    const r = await api.register({ email, password, displayName })
    setToken(r.token)
    setUser(r.user)
  }, [])

  const logout = useCallback(async () => {
    try {
      await api.logout()
    } catch {
      // the token is removed locally anyway
    }
    setToken(null)
    setUser(null)
    // Forget everything that belonged to this user.
    for (const key of ['orders', 'order', 'account', 'seller', 'admin']) queryClient.removeQueries({ queryKey: [key] })
  }, [queryClient])

  const value = useMemo(() => ({ user, ready, login, register, logout, setUser }), [user, ready, login, register, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider')
  return ctx
}
