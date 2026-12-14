import { useQuery } from '@tanstack/react-query'
import { api } from '../../api/endpoints'
import type { ChipsData, HeroData, HomepageLayoutBlock, RailData, TilesData } from '../../api/types'
import { ErrorState } from '../../components/Feedback'
import { ProductRail } from '../../components/ProductRail'
import { CategoryTiles } from './CategoryTiles'
import { Hero } from './Hero'
import { SearchChips } from './SearchChips'

/**
 * The homepage has no content of its own. It asks the API for the list of blocks,
 * then every block loads its own data from its own endpoint and is drawn by type.
 * If one block fails, only that block disappears.
 */
export function HomePage() {
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['homepage'], queryFn: api.homepageLayout })

  if (error) return <div className="container page"><ErrorState error={error} onRetry={() => refetch()} /></div>

  return (
    <div className="home">
      {isLoading ? (
        <>
          <Hero loading />
          <div className="container"><ProductRail loading /></div>
        </>
      ) : (
        data!.blocks.map((block) => <HomeBlock key={block.key} block={block} />)
      )}
    </div>
  )
}

function HomeBlock({ block }: { block: HomepageLayoutBlock }) {
  const { data, isLoading, error } = useQuery({
    queryKey: ['homepage-block', block.key],
    queryFn: () => api.homepageBlock<unknown>(block.key),
  })

  if (error) return null // a broken block should not break the page

  switch (block.display) {
    case 'hero':
      return <Hero loading={isLoading} data={data?.data as HeroData | undefined} />
    case 'category_tiles':
      return <CategoryTiles loading={isLoading} tiles={(data?.data as TilesData | undefined)?.tiles} />
    case 'product_rail':
      return (
        <div className="container">
          <ProductRail title={block.title} viewAllUrl={block.viewAllUrl} loading={isLoading} products={(data?.data as RailData | undefined)?.products} />
        </div>
      )
    case 'search_chips':
      return <SearchChips title={block.title} chips={(data?.data as ChipsData | undefined)?.chips} />
    default:
      return null // unknown block type from a newer backend: skip it
  }
}
