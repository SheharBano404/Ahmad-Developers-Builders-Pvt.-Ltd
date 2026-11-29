import { useContent } from '../content'
import { PhotoGallery } from '../components/Gallery'
import { Building2, Compass, DraftingCompass } from 'lucide-react'
import { useSEO } from '../utils/useSEO'
import { PageHero, Breadcrumbs, SectionHeading, Asset, ButtonLink } from '../components/ui'
export default function About() {
  const { team, ceo, settings } = useContent()
  useSEO('About Us', 'Company background, vision, mission, CEO message and team at Ahmad Developers & Builders.')
  return <>
    <PageHero image="/adb/page-banners/about.webp" label="The company" title="About ADB" text="Construction, real estate development and architectural design in Pakistan."><Breadcrumbs items={[['About Us']]} /></PageHero>
    <section className="wrap section split">
      <div className="editorial-photo"><Asset src={settings.images.office} fallback="/adb/page-banners/company-profile.webp" /></div>
      <div className="editorial-copy"><span className="eyebrow">Company profile</span><h2>Ahmad Developers & Builders</h2><p>{settings.intro}</p>
        <p>Licence No. {settings.company.licence}. {settings.companyHistory}</p>
        <dl className="statement-list" id="vision-mission"><div><dt>Our vision</dt><dd>{settings.vision}</dd></div><div><dt>Our mission</dt><dd>{settings.mission}</dd></div></dl></div>
    </section>
    <section className="paper-band" id="core-values"><div className="wrap section">
      <SectionHeading label="Philosophy & values" title="Core Values" text={settings.coreValuesIntro} />
      <div className="approach-grid">
        {settings.coreValues.map(({ title, text }, index) => {
          const Icon = [Compass, DraftingCompass, Building2][index]
          return <article key={title}>{Icon && <Icon />}<h3>{title}</h3><p>{text}</p></article>
        })}</div>
    </div></section>
    <section className="wrap section leadership-strip" id="leadership">
      <div className="founder-photo"><Asset src={ceo.photo} alt={`${ceo.name}, ${ceo.title}`} /></div>
      <div className="editorial-copy"><span className="eyebrow">CEO message</span><h2>{ceo.name}</h2><p><strong>{ceo.title}</strong></p>
        <div className="founder-message">{ceo.message.map((paragraph, index) => <p key={index}>{paragraph}</p>)}</div>
      </div>
    </section>
    {ceo.gallery?.length > 0 && <section className="wrap section compact"><PhotoGallery images={ceo.gallery.map((item) => item.path)} captions={Object.fromEntries(ceo.gallery.map((item) => [item.path, item.caption]))} name={ceo.name} /></section>}
    <section className="paper-band" id="team"><div className="wrap section">
      <SectionHeading label="Our people" title="Meet the Team" text={settings.teamIntro} />
      <div className="team-grid">{team.map((m) => <article className="team-card" key={m.slug}><div><Asset src={m.photo} alt={m.name} /></div><h2>{m.name}</h2><p>{m.role}</p>{m.caption && <p>{m.caption}</p>}</article>)}</div>
    </div></section>
  </>
}
