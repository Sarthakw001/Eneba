import { useRef } from 'react'
import { Link } from 'react-router-dom'
import type { CategoryTile } from '../../api/types'
import { Icon } from '../../components/Icon'

/** Row of shortcut icons under the banner (types and platforms), like on Eneba. */
export function CategoryTiles({ tiles, loading }: { tiles?: CategoryTile[]; loading?: boolean }) {
  const track = useRef<HTMLDivElement>(null)
  const scroll = (dir: number) => track.current?.scrollBy({ left: dir * 400, behavior: 'smooth' })

  if (loading) return <div className="container tiles"><div className="tiles__track"><div className="skeleton tiles__skeleton" /></div></div>
  if (!tiles?.length) return null

  return (
    <div className="container tiles">
      <button type="button" className="tiles__arrow" onClick={() => scroll(-1)} aria-label="Scroll left"><Icon name="chevronLeft" /></button>
      <div className="tiles__track" ref={track}>
        {tiles.map((tile) => (
          <Link key={tile.url} to={tile.url} className="tile" title={`${tile.count} products`}>
            <Icon name={tile.icon} size={34} />
            <span>{tile.label}</span>
          </Link>
        ))}
      </div>
      <button type="button" className="tiles__arrow" onClick={() => scroll(1)} aria-label="Scroll right"><Icon name="chevronRight" /></button>
    </div>
  )
}
