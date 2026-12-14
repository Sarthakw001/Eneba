import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { ApiError, assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import { Breadcrumbs, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { formatPrice } from '../lib/format'
import { useAuth } from '../state/auth'
import { useCart } from '../state/cart'

/** Checkout step 1: check the order, then reserve the keys (creates a pending order). */
export function CheckoutPage() {
  const cart = useCart()
  const { user } = useAuth()
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const { data: quote, error, isLoading } = useQuery({
    queryKey: ['quote', cart.lines],
    queryFn: () => api.quote(cart.lines),
    enabled: cart.lines.length > 0,
  })

  const placeOrder = useMutation({
    mutationFn: () => api.createOrder(cart.lines),
    onSuccess: ({ order }) => {
      queryClient.setQueryData(['order', order.reference], { order })
      navigate(`/checkout/${order.reference}`, { replace: true })
    },
    onError: () => queryClient.invalidateQueries({ queryKey: ['quote'] }),
  })

  if (cart.lines.length === 0) return <Navigate to="/cart" replace />

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'Cart', to: '/cart' }, { label: 'Checkout' }]} />
      <Steps current={1} />
      <h1 className="page-title">Checkout</h1>

      {error ? <ErrorState error={error} /> : isLoading || !quote ? <Spinner /> : (
        <div className="cart">
          <div className="panel">
            <h2 className="panel__title">Your items</h2>
            {quote.items.filter((i) => i.product).map((item) => (
              <div key={item.offerId} className="mini-row">
                <img src={assetUrl(item.product!.coverUrl)} alt="" width={45} height={60} />
                <div>
                  <div className="mini-row__title">{item.product!.title}</div>
                  <div className="muted">{item.quantity} × {formatPrice(item.unitPriceCents)} · {item.seller?.name}</div>
                </div>
                <strong>{formatPrice(item.lineTotalCents)}</strong>
              </div>
            ))}
            <div className="panel__note">
              <Icon name="user" size={18} /> Keys will be delivered to your account <strong>{user?.email}</strong>.
            </div>
          </div>

          <aside className="summary">
            <h2>Order summary</h2>
            <div className="summary__row summary__total"><span>Total</span><span>{formatPrice(quote.totalCents)}</span></div>
            {placeOrder.error && (
              <div className="alert alert--error">
                {placeOrder.error instanceof ApiError ? placeOrder.error.message : 'Could not create the order.'}
                {placeOrder.error instanceof ApiError && placeOrder.error.code === 'cart_changed' && <> <Link to="/cart">Review cart</Link></>}
              </div>
            )}
            <button type="button" className="btn btn--primary btn--block" onClick={() => placeOrder.mutate()} disabled={placeOrder.isPending || quote.items.some((i) => !i.available)}>
              {placeOrder.isPending ? 'Reserving your keys…' : 'Continue to payment'}
            </button>
            <p className="summary__note"><Icon name="clock" size={16} /> Your keys are reserved for 15 minutes while you pay.</p>
          </aside>
        </div>
      )}
    </div>
  )
}

export function Steps({ current }: { current: 1 | 2 | 3 }) {
  const steps = ['Checkout', 'Payment', 'Order and keys']
  return (
    <ol className="steps">
      {steps.map((label, i) => (
        <li key={label} className={i + 1 < current ? 'is-done' : i + 1 === current ? 'is-current' : ''}>
          <span>{i + 1 < current ? <Icon name="check" size={14} /> : i + 1}</span>{label}
        </li>
      ))}
    </ol>
  )
}
