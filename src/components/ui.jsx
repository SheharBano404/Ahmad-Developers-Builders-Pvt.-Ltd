import { useContent } from '../content'
import { Link } from 'react-router-dom'
import { ChevronRight } from 'lucide-react'
export const ButtonLink = ({ to, children, variant = 'primary', className = '', ...r }) =>
  <Link to={to} className={`button button-${variant} ${className}`} {...r}>{children}</Link>
export function Brand() {
  const { settings } = useContent()
  return (
  <Link to="/" className="brand" aria-label="Ahmad Developers & Builders, home">
    <img src={settings.images.brand || '/adb/adb-mark.png'} alt="" width="62" height="40" />
    <span><strong>AHMAD DEVELOPERS</strong><small>& BUILDERS PVT. LTD.</small></span></Link>)
}
export const SectionHeading = ({ label, title, text, action }) => (
  <div className="section-head"><div>{label && <span className="eyebrow">{label}</span>}<h2>{title}</h2>{text && <p>{text}</p>}</div>{action}</div>)
// Image with the original "Image pending" placeholder when no file is set or the file fails to load.
import { useState } from 'react'
export function Asset({ src, fallback, alt = '', className = '', fit, eager, onLoad }) {
  const [failedSources, setFailedSources] = useState([])
  const image = [src, fallback].find((path) => path && !failedSources.includes(path))
  if (!image) return <span className={`preview-image ${className}`} role="img" aria-label="Image pending"><small>Image pending</small></span>
  return <img className={`asset-img ${fit === 'contain' ? 'contain' : 'cover'} ${className}`} src={image} alt={alt} loading={eager ? 'eager' : 'lazy'} onLoad={onLoad} onError={() => setFailedSources((sources) => [...sources, image])} />
}
export const Breadcrumbs = ({ items }) => (
  <nav className="breadcrumbs" aria-label="Breadcrumb"><Link to="/">Home</Link>
    {items.map(([label, to]) => <span key={label}><ChevronRight size={13} />{to ? <Link to={to}>{label}</Link> : <span aria-current="page">{label}</span>}</span>)}</nav>)
export const PageHero = ({ image, fallbackImage, label, title, text, children, wideImage }) => (
  <section className={wideImage ? 'page-hero page-hero--wide-image' : 'page-hero'}>
    <div className="page-hero-media" aria-hidden="true">
      <Asset src={image} fallback={fallbackImage} eager />
    </div>
    <div className="wrap">
      {children}
      {label && <p className="eyebrow">{label}</p>}
      <h1>{title}</h1>
      {text && <p className="page-hero-text">{text}</p>}
    </div>
  </section>)
export const EmptyState = ({ title, text }) => <div className="empty-state"><h3>{title}</h3><p>{text}</p></div>
