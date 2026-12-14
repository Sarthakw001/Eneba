import { EmptyState } from '../components/Feedback'

export function NotFoundPage() {
  return (
    <div className="container page">
      <EmptyState icon="search" title="Page not found" action={{ to: '/', label: 'Go to the homepage' }}>
        The page you are looking for does not exist.
      </EmptyState>
    </div>
  )
}
