import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { assetUrl } from '../../api/client'
import type { Banner, HeroData } from '../../api/types'
import { Icon } from '../../components/Icon'

const ROTATE_MS = 6000

export function Hero({ data, loading }: { data?: HeroData; loading?: boolean }) {
  const [index, setIndex] = useState(0)
  const [paused, setPaused] = useState(false)
  const main = data?.main ?? []

  useEffect(() => {
    if (paused || main.length < 2) return
    const t = window.setInterval(() => setIndex((i) => (i + 1) % main.length), ROTATE_MS)
    return () => window.clearInterval(t)
  }, [paused, main.length])

  if (loading) {
    return <section className="hero"><div className="hero__main skeleton" /><div className="hero__side"><div className="skeleton" /><div className="skeleton" /><div className="skeleton" /></div></section>
  }
  if (!data || (main.length === 0 && data.side.length === 0)) return null

  const go = (dir: number) => setIndex((i) => (i + dir + main.length) % main.length)

  return (
    <section className="hero" onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)} aria-roledescription="carousel">
      <div className="hero__main">
        {main.map((banner, i) => (
          <BannerSlide key={banner.id} banner={banner} active={i === index} />
        ))}
        {main.length > 1 && (
          <>
            <button type="button" className="hero__arrow hero__arrow--left" onClick={() => go(-1)} aria-label="Previous banner"><Icon name="chevronLeft" size={28} /></button>
            <button type="button" className="hero__arrow hero__arrow--right" onClick={() => go(1)} aria-label="Next banner"><Icon name="chevronRight" size={28} /></button>
            <div className="hero__dots">
              {main.map((b, i) => (
                <button key={b.id} type="button" className={i === index ? 'is-active' : ''} onClick={() => setIndex(i)} aria-label={`Show banner ${i + 1}`} />
              ))}
            </div>
          </>
        )}
      </div>
      <div className="hero__side">
        {data.side.map((banner) => (
          <Link key={banner.id} to={banner.ctaUrl} className="hero__tile" style={{ backgroundImage: `url(${assetUrl(banner.imageUrl)})` }}>
            <strong>{banner.title}</strong>
            <span>{banner.subtitle}</span>
            <em>{banner.ctaLabel} <Icon name="chevronRight" size={14} /></em>
          </Link>
        ))}
      </div>
    </section>
  )
}

function BannerSlide({ banner, active }: { banner: Banner; active: boolean }) {
  return (
    <div className={'hero__slide' + (active ? ' is-active' : '')} style={{ backgroundImage: `url(${assetUrl(banner.imageUrl)})` }} aria-hidden={!active}>
      <div className="hero__content">
        <h2>{banner.title}</h2>
        <p>{banner.subtitle}</p>
        <Link to={banner.ctaUrl} className="btn btn--cta" tabIndex={active ? 0 : -1}>{banner.ctaLabel}</Link>
      </div>
    </div>
  )
}
