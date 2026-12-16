import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../api/endpoints'
import { ErrorState, Spinner } from '../../components/Feedback'
import { Icon } from '../../components/Icon'
import { formatDateTime, formatPrice, initials, ratingText } from '../../lib/format'
import { useToast } from '../../state/toast'
import { Stat } from '../AccountPage'
import { StatusBadge } from '../OrderPage'

export function OverviewTab() {
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['admin', 'overview'], queryFn: api.admin.overview, refetchInterval: 15_000 })

  if (isLoading) return <Spinner />
  if (error || !data) return <ErrorState error={error} onRetry={() => refetch()} />

  const s = data.stats
  return (
    <>
      <div className="stat-cards">
        <Stat label="Revenue" value={formatPrice(s.revenue_cents)} hint={`${formatPrice(s.revenue_today_cents)} today`} />
        <Stat label="Paid orders" value={s.paid_orders.toLocaleString('en')} hint={`${s.pending_orders} waiting for payment`} />
        <Stat label="Keys sold" value={s.keys_sold.toLocaleString('en')} hint={`${formatPrice(s.refunded_cents)} refunded`} />
        <Stat label="Keys in stock" value={s.keys_in_stock.toLocaleString('en')} hint={`${s.active_products} products on sale`} />
        <Stat label="Users" value={s.users.toLocaleString('en')} hint={`${s.sellers} sellers`} />
      </div>

      <section className="panel">
        <h2 className="panel__title"><Icon name="receipt" size={20} /> Latest orders</h2>
        {data.recentOrders.length === 0 ? <p className="muted">No orders yet.</p> : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>Order</th><th>Buyer</th><th>Placed</th><th className="num">Lines</th><th>Status</th><th className="num">Total</th></tr></thead>
              <tbody>
                {data.recentOrders.map((o) => (
                  <tr key={o.reference}>
                    <td><code>{o.reference}</code></td>
                    <td>{o.buyer}</td>
                    <td className="muted">{formatDateTime(o.createdAt)}</td>
                    <td className="num">{o.lines}</td>
                    <td><StatusBadge status={o.status} /></td>
                    <td className="num">
                      <strong>{formatPrice(o.totalCents)}</strong>
                      {o.refundedCents > 0 && o.status !== 'refunded' && <div className="small text-yellow">−{formatPrice(o.refundedCents)}</div>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </>
  )
}

export function SellersTab() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['admin', 'sellers'], queryFn: api.admin.sellers })

  const verify = useMutation({
    mutationFn: ({ id, verified }: { id: number; verified: boolean }) => api.admin.verifySeller(id, verified),
    onSuccess: ({ seller }) => {
      queryClient.invalidateQueries({ queryKey: ['admin', 'sellers'] })
      queryClient.invalidateQueries({ queryKey: ['product'] })
      toast(seller.verified ? `${seller.name} is now a verified seller.` : `${seller.name} is no longer verified.`)
    },
  })

  if (isLoading) return <Spinner />
  if (error || !data) return <ErrorState error={error} onRetry={() => refetch()} />

  return (
    <section className="panel">
      <h2 className="panel__title"><Icon name="coins" size={20} /> Sellers <span className="muted">({data.sellers.length})</span></h2>
      <p className="muted panel__intro">Verified sellers get a green badge next to their offers.</p>
      <div className="table-wrap">
        <table className="table">
          <thead><tr><th>Shop</th><th>Owner account</th><th>Rating</th><th className="num">Offers</th><th className="num">Stock</th><th className="num">Sold</th><th>Badge</th></tr></thead>
          <tbody>
            {data.sellers.map((s) => (
              <tr key={s.id}>
                <td>
                  <div className="table__product">
                    <span className="offer__avatar offer__avatar--small" style={{ background: s.avatarColor }}>{initials(s.name)}</span>
                    <div><strong>{s.name}</strong><div className="muted small">since {s.joinedAt}</div></div>
                  </div>
                </td>
                <td className="muted">{s.owner ?? 'Demo seller (no login)'}</td>
                <td>{ratingText(s.rating)}</td>
                <td className="num">{s.offers}</td>
                <td className="num">{s.stock.toLocaleString('en')}</td>
                <td className="num">{s.sold}</td>
                <td>
                  <button type="button" className={'switch' + (s.verified ? ' is-on' : '')} aria-pressed={s.verified} disabled={verify.isPending} onClick={() => verify.mutate({ id: s.id, verified: !s.verified })}>
                    <span className="switch__knob" /> {s.verified ? 'Verified' : 'Not verified'}
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  )
}
