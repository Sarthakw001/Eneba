import { useSearchParams } from 'react-router-dom'
import { Breadcrumbs } from '../../components/Feedback'
import { Icon } from '../../components/Icon'
import { HomepageTab } from './HomepageTab'
import { OverviewTab, SellersTab } from './OverviewTab'
import { ProductsTab } from './ProductsTab'

const TABS = [
  { key: 'overview', label: 'Overview', icon: 'bolt' },
  { key: 'products', label: 'Products', icon: 'gamepad' },
  { key: 'homepage', label: 'Homepage', icon: 'window' },
  { key: 'sellers', label: 'Sellers', icon: 'coins' },
] as const

/** Admin panel. Every change here is live for buyers right away (no redeploy). */
export function AdminPage() {
  const [params, setParams] = useSearchParams()
  const tab = TABS.find((t) => t.key === params.get('tab'))?.key ?? 'overview'

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'Admin panel' }]} />
      <h1 className="page-title">Admin panel</h1>

      <div className="tabs" role="tablist">
        {TABS.map((t) => (
          <button key={t.key} type="button" role="tab" aria-selected={tab === t.key} className={'tabs__tab' + (tab === t.key ? ' is-active' : '')} onClick={() => setParams({ tab: t.key })}>
            <Icon name={t.icon} size={18} /> {t.label}
          </button>
        ))}
      </div>

      {tab === 'overview' && <OverviewTab />}
      {tab === 'products' && <ProductsTab />}
      {tab === 'homepage' && <HomepageTab />}
      {tab === 'sellers' && <SellersTab />}
    </div>
  )
}
