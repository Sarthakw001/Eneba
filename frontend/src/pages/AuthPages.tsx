import { useState, type FormEvent } from 'react'
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router-dom'
import { ApiError } from '../api/client'
import { Icon } from '../components/Icon'
import { useAuth } from '../state/auth'

/**
 * Made by "php bin/console app:seed". On the public site the admin password is set with the
 * ADMIN_PASSWORD env variable on the server, so it is not shown here.
 */
const DEMO_ACCOUNTS = [
  { role: 'Buyer', email: 'demo@eneba.test', password: 'demo12345' },
  { role: 'Seller', email: 'seller@eneba.test', password: 'seller12345' },
  ...(import.meta.env.DEV ? [{ role: 'Admin', email: 'admin@eneba.test', password: 'admin12345' }] : []),
]

/** Only allow redirects inside the app (never to another site). */
function safeNext(value: string | null): string {
  return value && value.startsWith('/') && !value.startsWith('//') ? value : '/'
}

export function LoginPage() {
  const { login, user } = useAuth()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const next = safeNext(params.get('next'))
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to={next} replace />

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await login(email, password)
      navigate(next, { replace: true })
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Could not sign in.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="container page auth">
      <form className="auth__card" onSubmit={submit}>
        <h1>Log in</h1>
        <p className="muted">Sign in to check out and see your keys.</p>
        {error && <div className="alert alert--error">{error}</div>}
        <label className="field">
          <span className="field__label">Email</span>
          <input type="email" autoComplete="email" required value={email} onChange={(e) => setEmail(e.target.value)} />
        </label>
        <label className="field">
          <span className="field__label">Password</span>
          <input type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)} />
        </label>
        <button type="submit" className="btn btn--primary btn--block btn--big" disabled={busy}>{busy ? 'Signing in…' : 'Log in'}</button>
        <p className="auth__switch">New here? <Link to={`/register?next=${encodeURIComponent(next)}`}>Create an account</Link></p>
        <div className="auth__demo">
          <div className="auth__demo-title"><Icon name="key" size={16} /> Demo accounts (click to fill in)</div>
          {DEMO_ACCOUNTS.map((a) => (
            <button key={a.email} type="button" className="auth__demo-row" onClick={() => { setEmail(a.email); setPassword(a.password) }}>
              <strong>{a.role}</strong> <code>{a.email}</code> / <code>{a.password}</code>
            </button>
          ))}
        </div>
      </form>
    </div>
  )
}

export function RegisterPage() {
  const { register, user } = useAuth()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const next = safeNext(params.get('next'))
  const [form, setForm] = useState({ displayName: '', email: '', password: '' })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to={next} replace />

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setBusy(true)
    setError(null)
    setErrors({})
    try {
      await register(form.email, form.password, form.displayName)
      navigate(next, { replace: true })
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.fieldErrors).length > 0) setErrors(err.fieldErrors)
      else setError(err instanceof ApiError ? err.message : 'Could not create the account.')
    } finally {
      setBusy(false)
    }
  }

  const field = (name: keyof typeof form, label: string, type: string, autoComplete: string, hint?: string) => (
    <label className={'field' + (errors[name] ? ' has-error' : '')}>
      <span className="field__label">{label}</span>
      <input type={type} autoComplete={autoComplete} value={form[name]} onChange={(e) => setForm({ ...form, [name]: e.target.value })} />
      {errors[name] ? <span className="field__error">{errors[name]}</span> : hint && <span className="field__hint">{hint}</span>}
    </label>
  )

  return (
    <div className="container page auth">
      <form className="auth__card" onSubmit={submit} noValidate>
        <h1>Create account</h1>
        <p className="muted">It takes a few seconds. Your keys will be saved in your account.</p>
        {error && <div className="alert alert--error">{error}</div>}
        {field('displayName', 'Name', 'text', 'name')}
        {field('email', 'Email', 'email', 'email')}
        {field('password', 'Password', 'password', 'new-password', 'At least 8 characters, with a letter and a number.')}
        <button type="submit" className="btn btn--primary btn--block btn--big" disabled={busy}>{busy ? 'Creating account…' : 'Register'}</button>
        <p className="auth__switch">Already have an account? <Link to={`/login?next=${encodeURIComponent(next)}`}>Log in</Link></p>
      </form>
    </div>
  )
}
