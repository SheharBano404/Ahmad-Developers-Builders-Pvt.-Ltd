import { useContent } from '../content'
import { useParams } from 'react-router-dom'
import { useSEO } from '../utils/useSEO'
import { PageHero, Breadcrumbs, Asset, ButtonLink } from '../components/ui'
import NotFound from './NotFound'
export default function InsightDetail() {
  const { insights: guides } = useContent()
  const { slug } = useParams()
  const g = guides.find((x) => x.slug === slug)
  useSEO(g?.title, g?.text)
  if (!g) return <NotFound />
  return <>
    <PageHero image={g.image} fallbackImage="/adb/page-banners/insights.webp" label={g.category} title={g.title}><Breadcrumbs items={[['Insights', '/insights'], [g.title]]} /></PageHero>
    <article className="wrap section compact article-copy"><div className="article-image"><Asset src={g.image} alt={g.title} /></div><p>{g.text}</p><ButtonLink to="/insights" variant="outline">Back to Insights</ButtonLink></article></>
}
