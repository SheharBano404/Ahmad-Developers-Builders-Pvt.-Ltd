import { ContentBoundary, useContent } from '../content'
import { useCallback, useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowDown, ArrowRight, Building2, Compass, DraftingCompass, Hammer, PanelsTopLeft, UsersRound } from 'lucide-react'
import { useSEO } from '../utils/useSEO'
import { ButtonLink, SectionHeading, Asset } from '../components/ui'
import { PropertyCard, ProjectCard } from '../components/Cards'
import HeroStory from '../components/HeroStory'
import ApproachTour from '../components/ApproachTour'
import { ContactButton } from '../components/ContactTools'
import { ArrowUpRight } from 'lucide-react'
const icons = [Compass, Building2, UsersRound, Hammer, PanelsTopLeft, DraftingCompass]
const approachIcons = [Compass, DraftingCompass, Hammer]
let tourDismissed = false

export default function Home() {
  useSEO('', 'Ahmad Developers & Builders: construction, real estate development and architectural design in Pakistan.')
  return <>
    <HeroStory />
    <ContentBoundary><HomeContent /></ContentBoundary>
  </>
}

function HomeContent() {
  const { properties, projects, services, insights: guides, ceo, settings } = useContent()
  const [showTour, setShowTour] = useState(() => !tourDismissed)
  const dismissTour = useCallback(() => {
    tourDismissed = true
    setShowTour(false)
  }, [])
  return <>
    <section className="wrap section" id="properties">
      <SectionHeading label="The collection" title="Featured Properties" text="Explore ADB property listings." action={<ButtonLink to="/properties" variant="outline">View All Properties <ArrowRight size={16} /></ButtonLink>} />
      <div className="cards-grid">{properties.filter((p) => p.featured).slice(0, 3).map((p) => <PropertyCard key={p.id} p={p} />)}</div>
    </section>
    <section className="project-band"><div className="wrap section">
      <SectionHeading label="The portfolio" title="Featured Projects" text="Development and design work documented in the ADB company profile." action={<ButtonLink to="/projects" variant="outline">Explore All Projects <ArrowRight size={16} /></ButtonLink>} />
      <div className="cards-grid">{projects.slice(0, 3).map((p) => <ProjectCard key={p.id} p={p} />)}</div>
    </div></section>
    <section className="wrap section">
      <SectionHeading label="What we do" title="Our Services" text="From planning and design to construction, finishing and furnishing." action={<ButtonLink to="/services" variant="outline">View All Services <ArrowRight size={16} /></ButtonLink>} />
      <div className="service-grid">{services.slice(0, 6).map(([t, d], i) => { const I = icons[i]; return <article className="service-tile" key={t}><I size={25} strokeWidth={1.55} /><h3>{t}</h3><p>{d}</p></article> })}</div>
    </section>
    <section className="paper-band"><div className="wrap section split home-about">
      <div className="editorial-photo"><Asset src={settings.images.office} fallback="/adb/page-banners/company-profile.webp" /></div>
      <div className="editorial-copy"><span className="eyebrow">About ADB</span><h2>Ahmad Developers & Builders</h2><p>{settings.intro}</p>
        <dl className="statement-list"><div><dt>Our vision</dt><dd>{settings.vision}</dd></div><div><dt>Our mission</dt><dd>{settings.mission}</dd></div></dl>
        <ButtonLink to="/about" variant="outline">About the Company <ArrowRight size={16} /></ButtonLink></div>
    </div></section>
    <section className="wrap section" id="approach">
      <SectionHeading label="From planning to construction" title="The ADB Approach" />
      <div className="approach-grid">
        {settings.approach.filter(({ title, text }) => title.trim() !== '{t}' && text.trim() !== '{d}').map(({ title, text }, index) => {
          const Icon = approachIcons[index]
          return <article key={title}>{Icon && <Icon />}<h3>{title}</h3><p>{text}</p></article>
        })}</div>
      {showTour && <p className="approach-tour-lead">See how each plan becomes a finished space <ArrowDown size={20} aria-hidden="true" /></p>}
    </section>
    {showTour && <ApproachTour poster={settings.images.tourPoster} onDismiss={dismissTour} />}
    <section className="paper-band"><div className="wrap section leadership-strip">
      <div className="founder-photo"><Asset src={ceo.photo} alt={`${ceo.name}, ${ceo.title}`} /></div>
      <div className="editorial-copy"><span className="eyebrow">Leadership & team</span><h2>A message from our founder</h2>
        <p>{ceo.teaser.replaceAll('{name}', ceo.name)}</p>
        <div className="actions"><ButtonLink to="/about#leadership" variant="outline">CEO Message</ButtonLink><ButtonLink to="/about#team" variant="ghost">Meet the Team <ArrowRight size={16} /></ButtonLink></div></div>
    </div></section>
    <section className="wrap section">
      <SectionHeading label="Property & developments" title="Insights" action={<ButtonLink to="/insights" variant="outline">All Insights <ArrowRight size={16} /></ButtonLink>} />
      <div className="insight-grid">{guides.map((g) => <Link key={g.slug} to={`/insights/${g.slug}`} className="insight-card"><div className="insight-image"><Asset src={g.image} alt={g.title} /></div><div><small>{g.category}</small><h3>{g.title}</h3><ArrowUpRight size={18} /></div></Link>)}</div>
    </section>
    <section className="closing-cta">
      <div className="wrap">
        <div><span className="eyebrow">Contact ADB</span><h2>Discuss a project or property.</h2><p>Tell us what you have in mind and speak with our team.</p></div>
        <div className="actions"><ButtonLink to="/properties">Explore Properties <ArrowRight size={16} /></ButtonLink><ContactButton kind="advisor" variant="outline" /></div>
      </div>
    </section>
  </>
}
