import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ApiError } from '../api/client'
import { api } from '../api/endpoints'
import { Breadcrumbs, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { formatDate, formatPrice } from '../lib/format'
import { useAuth } from '../state/auth'
import { useToast } from '../state/toast'

/** Profile, spending numbers and password change. */
export function AccountPage() {
  const { user } = useAuth()
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['account'], queryFn: api.account })

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'My account' }]} />
      <h1 className="page-title">My account</h1>

      {isLoading ? <Spinner /> : error || !data ? <ErrorState error={error} onRetry={() => refetch()} /> : (
        <>
          <div className="stat-cards">
            <Stat label="Orders" value={String(data.stats.orders)} />
            <Stat label="Keys owned" value={String(data.stats.keysOwned)} />
            <Stat label="Spent" value={formatPrice(data.stats.spentCents)} />
            <Stat label="Refunded" value={formatPrice(data.stats.refundedCents)} />
          </div>

          <div className="account-grid">
            <ProfileForm key={data.user.displayName} displayName={data.user.displayName} />
            <PasswordForm />

            <section className="panel">
              <h2 className="panel__title"><Icon name="user" size={20} /> Details</h2>
              <dl className="facts">
                <dt>Email</dt><dd>{user?.email}</dd>
                <dt>Member since</dt><dd>{formatDate(data.user.memberSince)}</dd>
                <dt>Role</dt><dd>{data.user.isAdmin ? 'Admin' : data.user.seller ? 'Buyer and seller' : 'Buyer'}</dd>
              </dl>
              <div className="panel__links">
                <Link to="/orders" className="btn btn--outline btn--small"><Icon name="receipt" size={16} /> My orders &amp; keys</Link>
                <Link to="/sell" className="btn btn--outline btn--small"><Icon name="coins" size={16} /> {data.user.seller ? 'Seller dashboard' : 'Start selling'}</Link>
                {data.user.isAdmin && <Link to="/admin" className="btn btn--outline btn--small"><Icon name="shield" size={16} /> Admin panel</Link>}
              </div>
            </section>
          </div>
        </>
      )}
    </div>
  )
}

export function Stat({ label, value, hint }: { label: string; value: string; hint?: string }) {
  return (
    <div className="stat">
      <span className="stat__label">{label}</span>
      <strong className="stat__value">{value}</strong>
      {hint && <span className="stat__hint">{hint}</span>}
    </div>
  )
}

function ProfileForm({ displayName }: { displayName: string }) {
  const { setUser } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()
  const [name, setName] = useState(displayName)

  const save = useMutation({
    mutationFn: () => api.updateAccount({ displayName: name }),
    onSuccess: ({ user }) => {
      setUser(user)
      queryClient.invalidateQueries({ queryKey: ['account'] })
      toast('Your name was saved.')
    },
  })
  const fieldError = save.error instanceof ApiError ? save.error.fieldErrors.displayName : undefined

  return (
    <form className="panel form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); save.mutate() }}>
      <h2 className="panel__title"><Icon name="user" size={20} /> Profile</h2>
      <label className={'field' + (fieldError ? ' has-error' : '')}>
        <span className="field__label">Display name</span>
        <input value={name} onChange={(e) => setName(e.target.value)} maxLength={40} required />
        {fieldError && <span className="field__error">{fieldError}</span>}
      </label>
      <button type="submit" className="btn btn--primary" disabled={save.isPending || name.trim() === displayName}>{save.isPending ? 'Saving…' : 'Save name'}</button>
    </form>
  )
}

function PasswordForm() {
  const toast = useToast()
  const [current, setCurrent] = useState('')
  const [next, setNext] = useState('')

  const change = useMutation({
    mutationFn: () => api.changePassword({ currentPassword: current, newPassword: next }),
    onSuccess: () => {
      setCurrent('')
      setNext('')
      toast('Password changed. Other devices were signed out.')
    },
  })
  const errors = change.error instanceof ApiError ? change.error.fieldErrors : {}

  return (
    <form className="panel form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); change.mutate() }}>
      <h2 className="panel__title"><Icon name="lock" size={20} /> Change password</h2>
      <label className={'field' + (errors.currentPassword ? ' has-error' : '')}>
        <span className="field__label">Current password</span>
        <input type="password" autoComplete="current-password" value={current} onChange={(e) => setCurrent(e.target.value)} required />
        {errors.currentPassword && <span className="field__error">{errors.currentPassword}</span>}
      </label>
      <label className={'field' + (errors.newPassword ? ' has-error' : '')}>
        <span className="field__label">New password</span>
        <input type="password" autoComplete="new-password" value={next} onChange={(e) => setNext(e.target.value)} minLength={8} required />
        {errors.newPassword ? <span className="field__error">{errors.newPassword}</span> : <span className="field__hint">At least 8 characters.</span>}
      </label>
      <button type="submit" className="btn btn--primary" disabled={change.isPending}>{change.isPending ? 'Changing…' : 'Change password'}</button>
    </form>
  )
}
