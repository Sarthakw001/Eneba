import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../components/Feedback'
import { formatDateTime, formatPrice } from '../lib/format'
import { useAuth } from '../state/auth'
import { StatusBadge } from './OrderPage'

export function OrdersPage() {
  const { user } = useAuth()
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['orders'], queryFn: api.orders })

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'My orders' }]} />
      <h1 className="page-title">My orders</h1>
      <p className="muted">Signed in as {user?.email}</p>

      {isLoading ? <Spinner /> : error ? <ErrorState error={error} onRetry={() => refetch()} /> : data!.orders.length === 0 ? (
        <EmptyState icon="receipt" title="No orders yet" action={{ to: '/store', label: 'Start shopping' }}>Your bought keys will be kept here.</EmptyState>
      ) : (
        <div className="orders">
          {data!.orders.map((order) => (
            <Link key={order.reference} to={order.status === 'pending' ? `/checkout/${order.reference}` : `/orders/${order.reference}`} className="orders__row">
              {order.coverUrl && <img src={assetUrl(order.coverUrl)} alt="" width={45} height={60} />}
              <div className="orders__main">
                <strong>{order.titles[0]}{order.titles.length > 1 && <span className="muted"> + {order.titles.length - 1} more</span>}</strong>
                <span className="muted">{order.reference} · {formatDateTime(order.createdAt)} · {order.itemCount} {order.itemCount === 1 ? 'key' : 'keys'}</span>
              </div>
              <StatusBadge status={order.status} />
              <strong className="orders__total">
                {formatPrice(order.totalCents)}
                {order.refundedCents > 0 && order.status !== 'refunded' && <span className="orders__refunded">−{formatPrice(order.refundedCents)} refunded</span>}
              </strong>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}
