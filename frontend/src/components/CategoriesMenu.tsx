import { Link } from 'react-router-dom'
import type { CategoryGroup } from '../api/types'
import { Icon } from './Icon'

interface Props {
  id: string
  groups: CategoryGroup[] | undefined
  onNavigate: () => void
}

/**
 * The panel that opens from the "Categories" button, like Eneba's category menu.
 * Groups and counts come from /api/navigation.
 */
export function CategoriesMenu({ id, groups, onNavigate }: Props) {
  return (
    <div id={id} className="megamenu">
      <div className="container megamenu__inner">
        {!groups ? (
          <div className="megamenu__loading">Loading categories…</div>
        ) : (
          groups.map((group) => (
            <section key={group.title} className={'megamenu__group' + (group.items.length > 12 ? ' is-wide' : '')}>
              <h3 className="megamenu__title">{group.title}</h3>
              <ul className="megamenu__list">
                {group.items.map((item) => (
                  <li key={item.url}>
                    <Link to={item.url} className="megamenu__link" onClick={onNavigate}>
                      <Icon name={item.icon} size={18} />
                      <span className="megamenu__label">{item.label}</span>
                      <span className="megamenu__count">{item.count}</span>
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          ))
        )}
        <Link to="/store" className="megamenu__all" onClick={onNavigate}>
          Browse all products <Icon name="chevronRight" size={16} />
        </Link>
      </div>
    </div>
  )
}
