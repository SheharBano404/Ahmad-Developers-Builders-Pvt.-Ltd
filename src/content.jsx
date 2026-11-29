import { createContext, useContext, useEffect, useState } from 'react'

const ContentContext = createContext(null)
const empty = {
  projects: [], properties: [], services: [], insights: [], team: [],
  ceo: {}, settings: { company: {}, images: {} },
}

export function ContentProvider({ children }) {
  const [content, setContent] = useState(empty)
  const [status, setStatus] = useState('loading')
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    fetch('/api/content', { signal: controller.signal, headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error('Content request failed')
        return response.json()
      })
      .then((data) => {
        if (controller.signal.aborted) return
        setContent(data)
        setStatus('ready')
      })
      .catch(() => {
        if (!controller.signal.aborted) setStatus('error')
      })
    return () => controller.abort()
  }, [attempt])

  function retry() {
    setStatus('loading')
    setAttempt((previous) => previous + 1)
  }

  return <ContentContext.Provider value={{ ...content, status, retry }}>{children}</ContentContext.Provider>
}

export function useContent() {
  return useContext(ContentContext)
}

export function ContentBoundary({ children }) {
  const { status, retry } = useContent()
  if (status === 'ready') return children
  return <section className="wrap section compact">
    {status === 'loading' ? <p role="status">Loading content…</p> : <>
      <p role="alert">We couldn’t load the site content.</p>
      <button className="button button-outline" type="button" onClick={retry}>Try again</button>
    </>}
  </section>
}
