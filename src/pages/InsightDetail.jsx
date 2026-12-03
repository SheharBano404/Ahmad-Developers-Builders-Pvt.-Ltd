import { useContent } from '../content'
import { useParams } from 'react-router-dom'
import { useSEO } from '../utils/useSEO'
import { PageHero, Breadcrumbs, Asset, ButtonLink } from '../components/ui'
import { PhotoGallery } from '../components/Gallery'
import NotFound from './NotFound'

const bannerHeadings = new Map([
  ['exploring-the-adb-portfolio', 'ADB Portfolio'],
  ['reading-a-property-gallery', 'Photo Guide'],
])

export default function InsightDetail() {
  const { insights: guides } = useContent()
  const { slug } = useParams()
  const g = guides.find((x) => x.slug === slug)
  useSEO(g?.title, g?.text)
  if (!g) return <NotFound />
  return <>
    <PageHero image={g.image} fallbackImage="/adb/page-banners/insights.webp" label={g.category}
      title={bannerHeadings.get(slug) || 'Insights'} text={g.title} wideImage>
      <Breadcrumbs items={[['Insights', '/insights'], [g.title]]} />
    </PageHero>
    <article className="wrap section compact article-copy">
      <div className="article-image"><Asset src={g.image} alt={g.title} /></div>
      <p>{g.text}</p>
      {g.gallery?.length > 0 && <section className="insight-photos">
        <h2>Project photography</h2>
        <PhotoGallery key={slug} name={g.title} variant="perspective" images={g.gallery.map(({ path }) => path)}
          captions={Object.fromEntries(g.gallery.map(({ path, caption }) => [path, caption]))} />
      </section>}
      <ButtonLink to="/insights" variant="outline">Back to Insights</ButtonLink>
    </article>
  </>
}
