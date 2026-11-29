import { useEffect, useLayoutEffect, useRef, useState } from 'react'
import { flushSync } from 'react-dom'

const motionQuery = '(prefers-reduced-motion: reduce)'
let tourCompleted = false
const captions = [
  [0, 'Living room', 'Floor plan'],
  [1.4, 'Living room', 'Walls & ceilings'],
  [3.6, 'Living room', 'Flooring & glazing'],
  [5.15, 'Living room', 'Joinery & furnishings'],
  [7.32, 'Kitchen', 'Layout & floor plan'],
  [9.2, 'Kitchen', 'Walls & floor finishes'],
  [11.0, 'Kitchen', 'Cabinetry & appliances'],
  [13.1, 'Kitchen', 'Dining & lighting'],
  [14.65, 'Bedroom', 'Floor plan'],
  [16.2, 'Bedroom', 'Wall & ceiling finishes'],
  [18.4, 'Bedroom', 'Flooring & glazing'],
  [19.9, 'Bedroom', 'Joinery & furnishings'],
  [22.15, 'Bathroom', 'Layout & stone finishes'],
  [24.3, 'Bathroom', 'Flooring & fixtures'],
  [26.3, 'Bathroom', 'Vanity & lighting'],
  [28.15, 'Pool', 'Site plan & groundwork'],
  [30.25, 'Pool', 'Patio & pool finishes'],
  [33.15, 'Garden', 'Planting & landscaping'],
]

function captionAt(time) {
  let index = captions.length - 1
  while (index > 0 && time < captions[index][0]) index -= 1
  return index
}

function fitLine(line) {
  line.style.removeProperty('--tour-fit-size')
  const range = document.createRange()
  range.selectNodeContents(line)
  const textWidth = range.getBoundingClientRect().width
  const available = line.clientWidth - 0.5
  if (available <= 0 || textWidth <= available) return
  const fontSize = Number.parseFloat(getComputedStyle(line).fontSize)
  line.style.setProperty('--tour-fit-size', `${fontSize * available / textWidth}px`)
}

export default function ApproachTour({ poster, onDismiss }) {
  const track = useRef(null)
  const stage = useRef(null)
  const video = useRef(null)
  const titleLine = useRef(null)
  const detailLine = useRef(null)
  const resumePlayback = useRef(null)
  const [completeOnMount] = useState(() => tourCompleted)
  const [finished, setFinished] = useState(completeOnMount)
  const [caption, setCaption] = useState(completeOnMount ? captions.length - 1 : 0)
  const [reducedMotion, setReducedMotion] = useState(() => window.matchMedia(motionQuery).matches)
  const [unavailable, setUnavailable] = useState(false)
  const [needsGesture, setNeedsGesture] = useState(false)
  const scrub = !completeOnMount && !reducedMotion && !unavailable
  const pending = scrub && !finished
  const [, room, detail] = captions[caption]

  useLayoutEffect(() => {
    const title = titleLine.current
    const detail = detailLine.current
    const fit = () => { fitLine(title); fitLine(detail) }
    let mounted = true
    const resize = new ResizeObserver(fit)
    resize.observe(title.parentElement)
    resize.observe(detail.parentElement)
    fit()
    document.fonts.ready.then(() => { if (mounted) fit() })
    return () => { mounted = false; resize.disconnect() }
  }, [])

  useLayoutEffect(() => { fitLine(detailLine.current) }, [detail])

  useEffect(() => {
    const preference = window.matchMedia(motionQuery)
    const update = () => setReducedMotion(preference.matches)
    preference.addEventListener('change', update)
    return () => preference.removeEventListener('change', update)
  }, [])

  useEffect(() => {
    if (!pending || !video.current) return
    const scrollport = document.getElementById('public-scrollport')
    if (!scrollport) return

    const section = track.current
    const panel = stage.current
    const media = video.current
    let videoFrame = 0
    let travel = 0
    let progress = 0
    let inView = false
    let blocked = false
    let playPending = false
    let mounted = true

    function followScroll() {
      if (tourCompleted || travel <= 0) return
      const offset = scrollport.getBoundingClientRect().top - section.getBoundingClientRect().top
      inView = offset >= -1
      section.toggleAttribute('data-presenting', inView)
      progress = Math.max(progress, offset >= travel - 2 ? 1 : offset / travel)
      syncPlayback()
    }

    function syncPlayback() {
      if (blocked || !Number.isFinite(media.duration) || media.ended || tourCompleted) return
      const remaining = progress * media.duration - media.currentTime
      if (!inView || (progress < 1 && remaining <= 1 / 30)) {
        media.pause()
        return
      }

      // Play forward with the native decoder so fast scrolls keep every scene in order.
      const rate = Math.min(2, Math.max(1, remaining / 4))
      if (Math.abs(media.playbackRate - rate) >= 0.12) media.playbackRate = rate
      if (!media.paused || playPending) return
      playPending = true
      media.muted = true
      media.play().then(() => {
        if (mounted) setNeedsGesture(false)
      }).catch((error) => {
        if (!mounted || error.name === 'AbortError') return
        if (error.name === 'NotAllowedError') {
          blocked = true
          setNeedsGesture(true)
        } else {
          setUnavailable(true)
        }
      }).finally(() => { playPending = false })
    }

    function trackFrame() {
      syncPlayback()
      if (!tourCompleted) videoFrame = media.requestVideoFrameCallback(trackFrame)
    }

    function measure() {
      travel = section.getBoundingClientRect().height - panel.getBoundingClientRect().height
      followScroll()
    }

    const resize = new ResizeObserver(measure)
    resize.observe(section)
    resize.observe(panel)
    const nearby = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) return
      media.preload = 'auto'
      nearby.disconnect()
    }, { root: scrollport, rootMargin: '1500px 0px' })
    nearby.observe(section)

    scrollport.addEventListener('scroll', followScroll, { passive: true })
    media.addEventListener('loadedmetadata', syncPlayback)
    resumePlayback.current = () => {
      blocked = false
      syncPlayback()
    }
    if (media.requestVideoFrameCallback) videoFrame = media.requestVideoFrameCallback(trackFrame)
    else media.addEventListener('timeupdate', syncPlayback)
    measure()

    return () => {
      mounted = false
      resumePlayback.current = null
      media.pause()
      if (videoFrame) media.cancelVideoFrameCallback(videoFrame)
      resize.disconnect()
      nearby.disconnect()
      section.removeAttribute('data-presenting')
      scrollport.removeEventListener('scroll', followScroll)
      media.removeEventListener('loadedmetadata', syncPlayback)
      media.removeEventListener('timeupdate', syncPlayback)
    }
  }, [pending])

  useEffect(() => {
    if (!finished) return
    const scrollport = document.getElementById('public-scrollport')
    const section = track.current
    if (!scrollport || !section) return

    function removeAfterExit() {
      if (section.getBoundingClientRect().bottom > scrollport.getBoundingClientRect().top) return
      const nextSection = section.nextElementSibling
      if (!nextSection) return
      const previousTop = nextSection.getBoundingClientRect().top
      // Remove the retired tour and preserve the next section's position in the same paint.
      flushSync(onDismiss)
      scrollport.scrollTop += nextSection.getBoundingClientRect().top - previousTop
    }

    scrollport.addEventListener('scroll', removeAfterExit, { passive: true })
    return () => scrollport.removeEventListener('scroll', removeAfterExit)
  }, [finished, onDismiss])

  function finish() {
    tourCompleted = true
    setCaption(captions.length - 1)
    setFinished(true)
  }

  function updateCaption(event) {
    const media = event.currentTarget
    if (!media.seeking) setCaption(captionAt(media.currentTime))
  }

  return <section ref={track} className="approach-tour" data-scrub={scrub || undefined} data-pending={pending || undefined} aria-labelledby="approach-tour-title">
    <div ref={stage} className="approach-tour-stage">
      <div className="approach-tour-frame">
        {completeOnMount ? <img className="approach-tour-media" src="/adb/approach-tour-final.webp" alt="Finished garden" /> : <video
          ref={video}
          className="approach-tour-media"
          poster={poster}
          width="1920"
          height="1086"
          preload="metadata"
          playsInline
          muted
          controls={!finished && (reducedMotion || unavailable)}
          aria-label="A blueprint-to-finish tour of the living room, kitchen, bedroom, bathroom, pool and garden"
          onError={() => setUnavailable(true)}
          onLoadedMetadata={updateCaption}
          onTimeUpdate={updateCaption}
          onEnded={finish}
        >
          <source src="/adb/approach-tour-enhanced.mp4" type="video/mp4" />
          <source src="/adb/approach-tour-scroll-hd.webm" type="video/webm" />
          <source src="/adb/approach-tour.mp4" type="video/mp4" onError={() => setUnavailable(true)} />
        </video>}
        {pending && needsGesture && <button type="button" className="button button-primary approach-tour-play" onClick={() => resumePlayback.current?.()}>Enable video</button>}
        <h2 id="approach-tour-title" className="approach-tour-title"><span ref={titleLine}>From Blueprint to Finish</span></h2>
        <div className="approach-tour-caption"><strong>{room}</strong><span ref={detailLine}>{detail}</span></div>
      </div>
    </div>
  </section>
}
