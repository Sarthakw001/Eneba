import type { ReactNode } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { useAuth } from '../state/auth'
import { EmptyState, Spinner } from './Feedback'

/**
 * Pages like checkout and order history need a signed-in user. Others are sent to the login page.
 * adminOnly: the admin panel. The API checks the role too; this only hides the page.
 */
export function ProtectedRoute({ children, adminOnly = false }: { children: ReactNode; adminOnly?: boolean }) {
  const { user, ready } = useAuth()
  const location = useLocation()

  if (!ready) return <div className="container page"><Spinner /></div>
  if (!user) {
    return <Navigate to={`/login?next=${encodeURIComponent(location.pathname + location.search)}`} replace />
  }
  if (adminOnly && !user.isAdmin) {
    return <div className="container page"><EmptyState icon="lock" title="Admins only" action={{ to: '/', label: 'Back to the shop' }}>Sign in with an admin account to open this page.</EmptyState></div>
  }
  return <>{children}</>
}
