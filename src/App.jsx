import { Routes, Route, useLocation } from 'react-router-dom'
import { useEffect } from 'react'
import { ContentBoundary, useContent } from './content'
import { sectionImages } from './utils/sectionImages'
import Header from './components/Header'
import Footer from './components/Footer'
import ContactTools from './components/ContactTools'
import ScrollReveal from './components/ScrollReveal'
import Home from './pages/Home'
import About from './pages/About'
import Projects from './pages/Projects'
import ProjectDetail from './pages/ProjectDetail'
import Services from './pages/Services'
import Properties from './pages/Properties'
import PropertyDetail from './pages/PropertyDetail'
import Insights from './pages/Insights'
import InsightDetail from './pages/InsightDetail'
import Contact from './pages/Contact'
import NotFound from './pages/NotFound'
function HashScroll() {
  const { status } = useContent()
  const { hash, pathname } = useLocation()
  useEffect(() => {
    if (!hash) return
    const timer = setTimeout(() => document.getElementById(hash.slice(1))?.scrollIntoView({ behavior: 'smooth' }), 60)
    return () => clearTimeout(timer)
  }, [hash, pathname, status])
  return null
}
export default function App() {
  const { settings } = useContent()
  useEffect(() => sectionImages(settings.images ?? {}), [settings.images])
  return (
    <ContactTools>
      <div className="public-scrollport" id="public-scrollport">
        <a href="#main" className="skip-link">Skip to content</a>
        <Header /><HashScroll /><ScrollReveal />
        <main id="main">
          <Routes>
            <Route path="/" element={<Home />} /><Route path="/about" element={<ContentBoundary><About /></ContentBoundary>} />
            <Route path="/projects" element={<ContentBoundary><Projects /></ContentBoundary>} /><Route path="/projects/:id" element={<ContentBoundary><ProjectDetail /></ContentBoundary>} />
            <Route path="/services" element={<ContentBoundary><Services /></ContentBoundary>} />
            <Route path="/properties" element={<ContentBoundary><Properties /></ContentBoundary>} /><Route path="/properties/:id" element={<ContentBoundary><PropertyDetail /></ContentBoundary>} />
            <Route path="/insights" element={<ContentBoundary><Insights /></ContentBoundary>} /><Route path="/insights/:slug" element={<ContentBoundary><InsightDetail /></ContentBoundary>} />
            <Route path="/contact" element={<ContentBoundary><Contact /></ContentBoundary>} /><Route path="*" element={<NotFound />} />
          </Routes>
        </main>
        <Footer />
      </div>
    </ContactTools>)
}
