import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'

const content = [
  '.page-hero > .wrap > *', '.section-head > div > *', '.section-head > .button',
  '.editorial-photo', '.editorial-copy > *', '.founder-photo', '.approach-tour-lead',
  '.closing-cta .wrap > div:first-child > *', '.closing-cta .actions', '.inline-cta > *',
  '.cards-grid > *', '.service-grid > *', '.approach-grid > *',
  '.insight-grid > *', '.team-grid > *', '.service-page-grid > *',
  '.catalogue-form', '.result-toolbar', '.empty-state', '.pagination',
  '.detail-gallery', '.detail-section > *', '.contact-main > *', '.contact-panel > *',
  '.article-copy > *', '.wrap > .notice',
].map((selector) => `#main ${selector}`).concat(
  '.footer-brand > *', '.footer-links > *', '.footer-contact > *', '.footer-bottom',
).join(', ')

const bottomInset = 36
const revealedByPage = new Map()
const revealedFooter = new Set()

function contentKey(element) {
  const section = element.closest('section[id], aside[id]')
  const link = element.matches('a[href]') ? element : element.querySelector('a[href]')
  return JSON.stringify([
    element.tagName, element.className, element.id, section?.id,
    link?.getAttribute('href'), element.textContent.trim(),
  ])
}

export default function ScrollReveal() {
  const { pathname } = useLocation()

  useEffect(() => {
    const scrollport = document.getElementById('public-scrollport')
    if (!scrollport || !window.IntersectionObserver || !Element.prototype.animate) return

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)')
    const animations = new Map()
    const observed = new Map()
    if (!revealedByPage.has(pathname)) revealedByPage.set(pathname, new Set())
    const revealed = revealedByPage.get(pathname)
    let observer
    let resultsObserver
    let scan = 0
    let lastScrollTop = scrollport.scrollTop
    let scrollingDown = false

    function cancelAnimations() {
      for (const animation of animations.values()) animation.cancel()
      animations.clear()
    }

    function stop() {
      observer?.disconnect()
      resultsObserver?.disconnect()
      cancelAnimationFrame(scan)
      scan = 0
      observed.clear()
      cancelAnimations()
    }

    function start() {
      stop()
      if (motion.matches) return

      const outside = new WeakSet()
      const headerHeight = scrollport.querySelector('.site-header')?.offsetHeight ?? 0

      observer = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
          if (!isIntersecting) {
            outside.add(target)
            continue
          }

          const record = observed.get(target)
          if (!record) continue
          observer.unobserve(target)
          observed.delete(target)
          if (record.seen.has(record.key)) continue
          record.seen.add(record.key)

          // Content already in view on entry or reached by keyboard is immediately readable.
          if (!outside.delete(target) || !scrollingDown || target.contains(document.activeElement)) continue

          const animation = target.animate([
            { clipPath: 'inset(-24px -24px 100% -24px)', opacity: 0.3 },
            { clipPath: 'inset(-24px -24px -32px -24px)', opacity: 1 },
          ], { duration: 620, easing: 'cubic-bezier(.22, .68, .36, 1)' })
          animations.set(target, animation)
          animation.onfinish = () => animations.delete(target)
        }
      }, { root: scrollport, rootMargin: `-${headerHeight}px 0px -${bottomInset}px 0px` })

      function observeContent() {
        scan = 0
        for (const element of observed.keys()) {
          if (element.isConnected) continue
          observer.unobserve(element)
          observed.delete(element)
          animations.get(element)?.cancel()
          animations.delete(element)
        }
        for (const element of scrollport.querySelectorAll(content)) {
          if (observed.has(element)) continue
          const key = contentKey(element)
          const seen = element.closest('.footer') ? revealedFooter : revealed
          if (seen.has(key)) continue
          observed.set(element, { key, seen })
          observer.observe(element)
        }
      }

      observeContent()
      resultsObserver = new MutationObserver(() => {
        if (!scan) scan = requestAnimationFrame(observeContent)
      })
      resultsObserver.observe(scrollport, { childList: true, subtree: true })
    }

    function showFocusedContent({ target }) {
      for (const [element, animation] of animations) {
        if (!element.contains(target)) continue
        animation.cancel()
        animations.delete(element)
      }
    }

    function trackDirection() {
      const top = scrollport.scrollTop
      if (top !== lastScrollTop) scrollingDown = top > lastScrollTop
      lastScrollTop = top
    }

    start()
    motion.addEventListener('change', start)
    scrollport.addEventListener('scroll', trackDirection, { passive: true })
    scrollport.addEventListener('focusin', showFocusedContent)
    return () => {
      stop()
      motion.removeEventListener('change', start)
      scrollport.removeEventListener('scroll', trackDirection)
      scrollport.removeEventListener('focusin', showFocusedContent)
    }
  }, [pathname])

  return null
}
