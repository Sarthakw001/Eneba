import { Link } from 'react-router-dom'
import type { SearchChip } from '../../api/types'
import { Icon } from '../../components/Icon'

export function SearchChips({ title, chips }: { title: string | null; chips?: SearchChip[] }) {
  if (!chips?.length) return null
  return (
    <section className="container chips-block">
      {title && <h2 className="section-title">{title}</h2>}
      <div className="chips">
        {chips.map((chip) => (
          <Link key={chip.label} to={chip.url} className="chip">
            <Icon name="search" size={16} /> {chip.label}
          </Link>
        ))}
      </div>
    </section>
  )
}
