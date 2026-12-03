import { useState, useRef } from 'react'
import { ChevronLeft, ChevronRight, Expand, Play } from 'lucide-react'
import Modal from './Modal'
import { Asset, EmptyState } from './ui'
import { parseVideo } from '../utils/video'
export function PhotoGallery({ images, name, captions = {}, variant = 'circular' }) {
  const [{ index, previous }, setSelection] = useState({ index: 0, previous: null })
  const [open, setOpen] = useState(false)
  const touchStart = useRef(null)
  const n = images.length
  if (!n) return <EmptyState title="Photography pending" text="ADB will supply approved photographs for this gallery." />
  const i = Math.min(index, n - 1)
  const alt = (position) => `${name}, image ${position + 1}`
  const select = (positionFor) => setSelection((current) => {
    const from = Math.min(current.index, n - 1)
    const to = positionFor(from)
    return from === to ? current : { index: to, previous: variant === 'circular' ? from : null }
  })
  const move = (step) => select((from) => (from + step + n) % n)
  const arrow = (step) => n > 1 && <button type="button"
    className={`gallery-arrow ${step < 0 ? 'previous' : 'next'}`}
    onClick={() => move(step)} aria-label={step < 0 ? 'Previous image' : 'Next image'}>
    {step < 0 ? <ChevronLeft /> : <ChevronRight />}
  </button>
  const expand = <button type="button" className="gallery-expand" onClick={() => setOpen(true)} aria-label="Open full-screen image"><Expand size={18} /></button>
  const onKeyDown = (event) => {
    if (n < 2 || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return
    event.preventDefault()
    event.stopPropagation()
    if (event.target.closest('.perspective-slide')) event.currentTarget.focus()
    move(event.key === 'ArrowLeft' ? -1 : 1)
  }
  const swipe = {
    onTouchStart: (event) => { touchStart.current = event.touches[0].clientX },
    onTouchEnd: (event) => {
      const start = touchStart.current
      touchStart.current = null
      if (start === null) return
      const delta = event.changedTouches[0].clientX - start
      if (n > 1 && Math.abs(delta) > 48) move(delta < 0 ? 1 : -1)
    },
    onTouchCancel: () => { touchStart.current = null },
  }

  return (
    <div className={`photo-gallery gallery-${variant}`} role="region" aria-label={`${name} photo gallery`}
      tabIndex={variant === 'perspective' ? -1 : undefined} onKeyDown={onKeyDown}>
      {variant === 'perspective' ? <>
        <div className="perspective-stage" {...swipe}>
          {images.map((src, position) => {
            const offset = position - i
            const distance = Math.abs(offset) <= n / 2 ? offset : offset - Math.sign(offset) * n
            return <button key={src} type="button" className="perspective-slide" data-active={position === i}
              data-near={Math.abs(distance) <= 2} tabIndex={position === i ? 0 : -1}
              aria-label={`${position === i ? 'Open full-screen' : 'View'} ${alt(position)}`}
              style={{ '--distance': Math.max(-3, Math.min(distance, 3)), '--depth': Math.min(Math.abs(distance), 3) }}
              onClick={() => position === i ? setOpen(true) : select(() => position)}>
              <Asset src={src} alt="" fit="contain" eager={position === i} />
            </button>
          })}
          {expand}
        </div>
        <div className="perspective-controls">{arrow(-1)}<span className="gallery-count" aria-live="polite">{i + 1} / {n}</span>{arrow(1)}</div>
        {captions[images[i]] && <p className="perspective-caption">{captions[images[i]]}</p>}
      </> : (
        <div className="gallery-layout" data-single={n === 1}>
          <figure className="gallery-main">
            {arrow(-1)}
            <div className="gallery-stage" {...swipe} onAnimationEnd={(event) => {
              if (event.animationName === 'gallery-circle-in') {
                setSelection((current) => current.index === i ? { index: i, previous: null } : current)
              }
            }}>
              {images[previous] && <Asset src={images[previous]} className="gallery-previous-image" fit="contain" eager />}
              <Asset key={images[i]} src={images[i]} alt={alt(i)} fit="contain" eager className="gallery-current-image"
                onLoad={({ currentTarget }) => { currentTarget.dataset.ready = 'true' }} />
              {expand}
            </div>
            {arrow(1)}
            {n > 1 && <div className="thumbnail-rail">
              <div className="thumbnails" role="group" aria-label="Select gallery image" style={{ '--thumbnail-count': n }}>
                {images.map((src, position) => <button key={src} type="button" aria-pressed={i === position}
                  aria-label={`View image ${position + 1}`} onClick={() => select(() => position)}>
                  <Asset src={src} />
                </button>)}
              </div>
            </div>}
            <figcaption className="gallery-footer">
              <span className="gallery-count" aria-live="polite">{i + 1} / {n}</span>
              {captions[images[i]] && <span>{captions[images[i]]}</span>}
            </figcaption>
          </figure>
        </div>
      )}
      <Modal title={`Photo gallery · ${i + 1} / ${n}`} open={open} onClose={() => setOpen(false)} className="lightbox" onKeyDown={onKeyDown}>
        <div className="gallery-main">{arrow(-1)}<div className="lightbox-image"><Asset src={images[i]} alt={alt(i)} fit="contain" /></div>{arrow(1)}</div>
      </Modal>
    </div>)
}
function Player({ url, k }) {
  const v = parseVideo(url), [play, setPlay] = useState(false)
  if (!v) return <article className="video-item"><div className="video-frame"><span className="preview-image"><small>Video unavailable</small></span></div></article>
  const src = v.type === 'youtube' ? `https://www.youtube-nocookie.com/embed/${v.id}?autoplay=1` : `https://player.vimeo.com/video/${v.id}?autoplay=1`
  return <article className="video-item"><div className="video-frame">
    {!play ? <button type="button" className="video-poster" onClick={() => setPlay(true)} aria-label={`Play video ${k + 1}`}
        style={v.thumb ? { backgroundImage: `url(${v.thumb})`, backgroundSize: 'cover', backgroundPosition: 'center' } : undefined}>
        <span className="play-badge"><Play fill="currentColor" size={24} /></span></button>
      : v.type === 'mp4' ? <video src={v.src} controls autoPlay playsInline preload="none" />
      : <iframe title={`Property video ${k + 1}`} src={src} allow="autoplay; fullscreen; encrypted-media; picture-in-picture" allowFullScreen />}
  </div></article>
}
export const VideoGallery = ({ videos }) => !videos?.length ? null :
  <section className="detail-section"><h2>Video Tour</h2><div className="video-grid">{videos.map((u, k) => <Player key={u + k} url={u} k={k} />)}</div></section>
