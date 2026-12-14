import { useEffect, useState, type FormEvent, type ReactElement } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, Navigate, useNavigate, useParams } from 'react-router-dom'
import { ApiError, assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { formatPrice } from '../lib/format'
import { useCart } from '../state/cart'
import { Steps } from './CheckoutPage'

/** Test cards of the simulated payment provider (same idea as Stripe test mode). */
const TEST_CARDS = [
  { number: '4242 4242 4242 4242', label: 'Payment succeeds' },
  { number: '4000 0000 0000 0002', label: 'Card declined' },
  { number: '4000 0000 0000 9995', label: 'Insufficient funds' },
]

/** Checkout step 2: pay for a pending order before the reservation runs out. */
export function PaymentPage() {
  const { reference = '' } = useParams()
  const navigate = useNavigate()
  const cart = useCart()
  const queryClient = useQueryClient()

  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['order', reference], queryFn: () => api.order(reference) })
  const order = data?.order

  const [form, setForm] = useState({ holder: '', number: '', expiry: '', cvc: '' })
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const secondsLeft = useCountdown(order?.status === 'pending' ? order.secondsLeft : 0, order?.reference)

  // When the timer hits zero, ask the server (it expires the order and frees the keys).
  useEffect(() => {
    if (order?.status === 'pending' && secondsLeft === 0) refetch()
  }, [secondsLeft, order?.status, refetch])

  const pay = useMutation({
    mutationFn: () => {
      const [mm, yy] = form.expiry.split('/').map((s) => s.trim())
      return api.payOrder(reference, {
        cardNumber: form.number.replace(/\s+/g, ''),
        expMonth: Number(mm),
        expYear: Number(yy),
        cvc: form.cvc,
        holder: form.holder,
      })
    },
    onSuccess: ({ order: paid }) => {
      cart.clear()
      queryClient.setQueryData(['order', reference], { order: paid })
      queryClient.invalidateQueries({ queryKey: ['orders'] })
      queryClient.invalidateQueries({ queryKey: ['homepage-block'] })
      navigate(`/orders/${reference}?new=1`, { replace: true })
    },
    onError: (e) => {
      setFieldErrors(e instanceof ApiError ? e.fieldErrors : {})
      if (e instanceof ApiError && ['reservation_expired', 'order_closed'].includes(e.code)) refetch()
    },
  })

  const cancel = useMutation({
    mutationFn: () => api.cancelOrder(reference),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['orders'] })
      navigate('/cart')
    },
  })

  if (isLoading) return <div className="container page"><Spinner /></div>
  if (error instanceof ApiError && error.status === 404) return <div className="container page"><EmptyState title="Order not found" action={{ to: '/orders', label: 'My orders' }} /></div>
  if (error || !order) return <div className="container page"><ErrorState error={error} onRetry={() => refetch()} /></div>
  // Paid (also right after onSuccess re-renders this page): go to the keys.
  if (order.status === 'paid') return <Navigate to={`/orders/${reference}?new=1`} replace />

  if (order.status !== 'pending') {
    return (
      <div className="container page">
        <EmptyState icon="clock" title={order.status === 'expired' ? 'Your reservation expired' : 'This order was cancelled'} action={{ to: '/cart', label: 'Back to cart' }}>
          The keys went back on sale. You can check out again from your cart.
        </EmptyState>
      </div>
    )
  }

  const onSubmit = (e: FormEvent) => {
    e.preventDefault()
    const errors: Record<string, string> = {}
    if (form.holder.trim().length < 2) errors.holder = 'Please enter the name on the card.'
    if (form.number.replace(/\s/g, '').length < 12) errors.cardNumber = 'Card number is too short.'
    if (!/^\d{2}\s*\/\s*\d{2,4}$/.test(form.expiry)) errors.expiry = 'Use MM/YY.'
    if (!/^\d{3,4}$/.test(form.cvc)) errors.cvc = 'CVC is 3 digits.'
    setFieldErrors(errors)
    if (Object.keys(errors).length === 0) pay.mutate()
  }

  const minutes = Math.floor(secondsLeft / 60)
  const seconds = String(secondsLeft % 60).padStart(2, '0')
  const payError = pay.error instanceof ApiError && Object.keys(pay.error.fieldErrors).length === 0 ? pay.error.message : null

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'Cart', to: '/cart' }, { label: 'Payment' }]} />
      <Steps current={2} />
      <h1 className="page-title">Payment</h1>

      <div className="cart">
        <form className="panel pay-form" onSubmit={onSubmit} noValidate>
          <div className={'timer' + (secondsLeft < 120 ? ' is-urgent' : '')}>
            <Icon name="clock" size={20} />
            Keys reserved for <strong>{minutes}:{seconds}</strong>
          </div>

          <h2 className="panel__title"><Icon name="lock" size={18} /> Card details</h2>

          <Field label="Name on card" error={fieldErrors.holder}>
            <input autoComplete="cc-name" value={form.holder} onChange={(e) => setForm({ ...form, holder: e.target.value })} placeholder="Jane Doe" />
          </Field>
          <Field label="Card number" error={fieldErrors.cardNumber}>
            <input inputMode="numeric" autoComplete="cc-number" value={form.number} onChange={(e) => setForm({ ...form, number: formatCardNumber(e.target.value) })} placeholder="1234 5678 9012 3456" />
          </Field>
          <div className="form-row">
            <Field label="Expiry (MM/YY)" error={fieldErrors.expiry}>
              <input inputMode="numeric" autoComplete="cc-exp" value={form.expiry} onChange={(e) => setForm({ ...form, expiry: formatExpiry(e.target.value) })} placeholder="12/29" />
            </Field>
            <Field label="CVC" error={fieldErrors.cvc}>
              <input inputMode="numeric" autoComplete="cc-csc" maxLength={4} value={form.cvc} onChange={(e) => setForm({ ...form, cvc: e.target.value.replace(/\D/g, '') })} placeholder="123" />
            </Field>
          </div>

          {(payError || order.lastPaymentError) && <div className="alert alert--error">{payError ?? order.lastPaymentError}</div>}

          <button type="submit" className="btn btn--primary btn--block btn--big" disabled={pay.isPending || secondsLeft === 0}>
            {pay.isPending ? 'Processing payment…' : `Pay ${formatPrice(order.totalCents)}`}
          </button>

          <div className="test-cards">
            <div className="test-cards__head"><Icon name="shield" size={18} /> Test mode: no real money. Use a test card:</div>
            {TEST_CARDS.map((card) => (
              <button key={card.number} type="button" className="test-card" onClick={() => setForm({ holder: form.holder || 'Test Buyer', number: card.number, expiry: '12/30', cvc: '123' })}>
                <code>{card.number}</code><span>{card.label}</span>
              </button>
            ))}
          </div>
        </form>

        <aside className="summary">
          <h2>Order {order.reference}</h2>
          {order.items.map((item) => (
            <div key={item.productSlug + item.sellerName} className="mini-row">
              <img src={assetUrl(item.coverUrl)} alt="" width={45} height={60} />
              <div>
                <div className="mini-row__title">{item.productTitle}</div>
                <div className="muted">{item.quantity} × {formatPrice(item.unitPriceCents)}</div>
              </div>
            </div>
          ))}
          <div className="summary__row summary__total"><span>Total</span><span>{formatPrice(order.totalCents)}</span></div>
          <button type="button" className="link-yellow" onClick={() => cancel.mutate()} disabled={cancel.isPending}>Cancel order</button>
          <p className="summary__small">You can also pay later from <Link to="/orders">My orders</Link> while the keys are reserved.</p>
        </aside>
      </div>
    </div>
  )
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactElement }) {
  return (
    <label className={'field' + (error ? ' has-error' : '')}>
      <span className="field__label">{label}</span>
      {children}
      {error && <span className="field__error">{error}</span>}
    </label>
  )
}

function formatCardNumber(value: string): string {
  return value.replace(/\D/g, '').slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 ')
}

function formatExpiry(value: string): string {
  const digits = value.replace(/\D/g, '').slice(0, 4)
  return digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits
}

/** Counts down from the server's secondsLeft. Resets when the order changes. */
function useCountdown(initial: number, key: unknown): number {
  const [left, setLeft] = useState(initial)
  useEffect(() => {
    setLeft(initial)
    if (initial <= 0) return
    const end = Date.now() + initial * 1000
    const t = window.setInterval(() => {
      const s = Math.max(0, Math.round((end - Date.now()) / 1000))
      setLeft(s)
      if (s === 0) window.clearInterval(t)
    }, 1000)
    return () => window.clearInterval(t)
  }, [initial, key])
  return left
}
