import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import { ApiError, assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import type { DigitalKey, Order } from '../api/types'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { formatDateTime, formatPrice } from '../lib/format'
import { useToast } from '../state/toast'
import { Steps } from './CheckoutPage'

/** Checkout step 3 and order details: the bought keys, hidden until the buyer reveals them. */
export function OrderPage() {
  const { reference = '' } = useParams()
  const [params] = useSearchParams()
  const isNew = params.get('new') === '1'
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['order', reference], queryFn: () => api.order(reference) })

  if (isLoading) return <div className="container page"><Spinner /></div>
  if (error instanceof ApiError && error.status === 404) return <div className="container page"><EmptyState title="Order not found" action={{ to: '/orders', label: 'My orders' }} /></div>
  if (error || !data) return <div className="container page"><ErrorState error={error} onRetry={() => refetch()} /></div>

  const order = data.order
  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'My orders', to: '/orders' }, { label: order.reference }]} />
      {isNew && <Steps current={3} />}

      {isNew && order.status === 'paid' && (
        <div className="success-banner">
          <Icon name="checkCircle" size={40} />
          <div>
            <h1>Thank you! Your payment went through.</h1>
            <p>Your keys are ready below. Reveal a key when you are ready to activate it.</p>
          </div>
        </div>
      )}

      <div className="order-head">
        <div>
          <h1 className="page-title">Order {order.reference}</h1>
          <div className="muted">Placed {formatDateTime(order.createdAt)}{order.payment && <> · Paid with {order.payment.brand} •••• {order.payment.last4}</>}</div>
        </div>
        <div className="order-head__right">
          <StatusBadge status={order.status} />
          <strong className="order-head__total">{formatPrice(order.totalCents)}</strong>
          {order.refundedCents > 0 && <span className="order-head__refunded">Refunded {formatPrice(order.refundedCents)}</span>}
        </div>
      </div>

      {(order.status === 'paid' || order.status === 'refunded') && (
        <p className="muted order-refund-note">
          <Icon name="refund" size={16} /> Changed your mind? You can refund a key for 30 days, as long as you have not revealed it. The money goes back to your card and the key goes back on sale.
        </p>
      )}

      {order.status === 'pending' && (
        <div className="alert alert--info">
          This order is waiting for payment. <Link to={`/checkout/${order.reference}`}>Complete payment</Link>
        </div>
      )}

      <div className="order-items">
        {order.items.map((item, i) => (
          <div key={i} className="order-item">
            <Link to={`/product/${item.productSlug}`} className="order-item__cover"><img src={assetUrl(item.coverUrl)} alt="" width={90} height={120} /></Link>
            <div className="order-item__body">
              <Link to={`/product/${item.productSlug}`} className="order-item__title">{item.productTitle}</Link>
              <div className="muted">{item.platform} · {item.region} · Seller: {item.sellerName} · {item.quantity} × {formatPrice(item.unitPriceCents)}</div>
              {item.keys.length > 0 && (
                <>
                  <div className="keys">
                    {item.keys.map((key) => <KeyRow key={key.id} order={order} digitalKey={key} />)}
                  </div>
                  <div className="order-item__hint"><Icon name="key" size={16} /> {item.activationHint}</div>
                </>
              )}
              {item.refunds.length > 0 && (
                <ul className="refunds">
                  {item.refunds.map((r, j) => (
                    <li key={j}><Icon name="refund" size={16} /> Key <code>{r.maskedCode}</code> refunded: {formatPrice(r.amountCents)} on {formatDateTime(r.createdAt)}</li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}

function KeyRow({ order, digitalKey }: { order: Order; digitalKey: DigitalKey }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [copied, setCopied] = useState(false)
  // Refund needs a second click, so it does not happen by mistake.
  const [confirmRefund, setConfirmRefund] = useState(false)

  const refund = useMutation({
    mutationFn: () => api.refundKey(order.reference, digitalKey.id),
    onSuccess: (data) => {
      queryClient.setQueryData(['order', order.reference], data)
      // Stock and money changed: refresh the lists that show them.
      for (const key of ['orders', 'account', 'product', 'products', 'quote', 'seller']) queryClient.invalidateQueries({ queryKey: [key] })
      toast('Refund done. The money is on its way back to your card.')
    },
    onError: () => setConfirmRefund(false),
  })

  const reveal = useMutation({
    mutationFn: () => api.revealKey(order.reference, digitalKey.id),
    onSuccess: ({ key }) => {
      queryClient.setQueryData<{ order: Order }>(['order', order.reference], (old) => old && {
        order: { ...old.order, items: old.order.items.map((it) => ({ ...it, keys: it.keys.map((k) => (k.id === key.id ? key : k)) })) },
      })
    },
  })

  const copy = async () => {
    if (!digitalKey.code) return
    try {
      await navigator.clipboard.writeText(digitalKey.code)
      setCopied(true)
      window.setTimeout(() => setCopied(false), 1500)
    } catch {
      // clipboard not allowed: the code is visible anyway
    }
  }

  return (
    <div className={'key' + (digitalKey.revealed ? ' is-revealed' : '')}>
      <code>{digitalKey.revealed ? digitalKey.code : digitalKey.masked}</code>
      {digitalKey.revealed ? (
        <button type="button" className="btn btn--outline btn--small" onClick={copy}><Icon name={copied ? 'check' : 'copy'} size={16} /> {copied ? 'Copied' : 'Copy'}</button>
      ) : (
        <div className="key__actions">
          {digitalKey.refundable && (confirmRefund ? (
            <span className="key__confirm">
              Refund this key?
              <button type="button" className="btn btn--outline btn--small" onClick={() => refund.mutate()} disabled={refund.isPending}>{refund.isPending ? 'Refunding…' : 'Yes, refund'}</button>
              <button type="button" className="link-muted" onClick={() => setConfirmRefund(false)} disabled={refund.isPending}>Keep it</button>
            </span>
          ) : (
            <button type="button" className="btn btn--outline btn--small" onClick={() => setConfirmRefund(true)}><Icon name="refund" size={16} /> Refund</button>
          ))}
          <button type="button" className="btn btn--primary btn--small" onClick={() => reveal.mutate()} disabled={reveal.isPending || refund.isPending}><Icon name="eye" size={16} /> Reveal key</button>
        </div>
      )}
      {refund.error && <div className="field__error key__error">{refund.error instanceof ApiError ? refund.error.message : 'Refund failed.'}</div>}
    </div>
  )
}

export function StatusBadge({ status }: { status: Order['status'] }) {
  const labels = { paid: 'Completed', pending: 'Waiting for payment', refunded: 'Refunded', expired: 'Expired', cancelled: 'Cancelled' }
  return <span className={`status status--${status}`}>{labels[status]}</span>
}
