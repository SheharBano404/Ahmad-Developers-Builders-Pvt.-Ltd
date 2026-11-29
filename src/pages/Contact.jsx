import { useContent } from '../content'
import { useSearchParams } from 'react-router-dom'
import { Mail, MapPin, Phone } from 'lucide-react'
import { useSEO } from '../utils/useSEO'
import { PageHero, Breadcrumbs } from '../components/ui'
import Enquiry from '../components/Enquiry'
import { useWhatsApp, generalMessage } from '../utils/whatsapp'
export default function Contact() {
  const { settings } = useContent()
  const waLink = useWhatsApp()
  useSEO('Contact Us', 'Contact Ahmad Developers & Builders for property, project and construction enquiries.')
  const [q] = useSearchParams()
  return <>
    <PageHero image="/adb/page-banners/contact.webp" label="Get in touch" title="Contact ADB" text="Tell us what you are looking for and our team will get back to you."><Breadcrumbs items={[['Contact Us']]} /></PageHero>
    <section className="wrap section compact"><div className="contact-layout">
      <div className="contact-main"><h2>Send an enquiry</h2><Enquiry key={q.get('subject') || ''} subject={q.get('subject') || ''} propertyId={q.get('property')} projectId={q.get('project')} /></div>
      <aside className="contact-panel" id="office"><span className="eyebrow">Company details</span><h2>Ahmad Developers & Builders</h2>
        <div className="contact-details">
          <div><MapPin size={18} /><span>{settings.company.address}</span></div>
          <div><Mail size={18} /><a href={`mailto:${settings.company.email}`}>{settings.company.email}</a></div>
          {settings.company.phone && <div><Phone size={18} /><a href={`tel:${settings.company.phone.replaceAll(' ', '')}`}>{settings.company.phone}</a></div>}</div>
        <a className="button button-primary" href={waLink(generalMessage())} target="_blank" rel="noreferrer">Chat on WhatsApp</a></aside>
    </div></section></>
}
