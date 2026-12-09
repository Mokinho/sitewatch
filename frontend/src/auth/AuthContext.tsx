import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react'
import { api, apiMode, tokenStore, type User } from '../api'

interface AuthState {
  user: User | null
  ready: boolean
  login: (email: string, password: string) => Promise<void>
  loginDemo: () => Promise<void>
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthState | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [ready, setReady] = useState(false)

  useEffect(() => {
    if (!tokenStore.get()) {
      setReady(true)
      return
    }
    api.me()
      .then(setUser)
      .catch(() => tokenStore.set(null))
      .finally(() => setReady(true))
  }, [])

  const login = useCallback(async (email: string, password: string) => {
    apiMode.set('live')
    const result = await api.login(email, password)
    tokenStore.set(result.token)
    setUser(result.user)
  }, [])

  const loginDemo = useCallback(async () => {
    apiMode.set('demo')
    const result = await api.login('demo@sitewatch.test', 'password')
    tokenStore.set(result.token)
    setUser(result.user)
  }, [])

  const logout = useCallback(async () => {
    await api.logout().catch(() => undefined)
    tokenStore.set(null)
    apiMode.set('live')
    setUser(null)
  }, [])

  const value = useMemo(() => ({ user, ready, login, loginDemo, logout }), [user, ready, login, loginDemo, logout])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside <AuthProvider>')
  return ctx
}
