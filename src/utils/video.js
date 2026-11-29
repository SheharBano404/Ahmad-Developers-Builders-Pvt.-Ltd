// Returns {type:'youtube'|'vimeo'|'mp4', id|src, thumb} or null.
export function parseVideo(value = '') {
  let url
  try { url = new URL(value) } catch { return null }
  if (url.protocol !== 'https:' || url.username || url.password) return null

  const host = url.hostname
  const path = url.pathname
  let id
  if (['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(host)) {
    id = path === '/watch' ? url.searchParams.get('v') : path.match(/^\/(?:embed|shorts)\/([\w-]+)\/?$/)?.[1]
  } else if (host === 'youtu.be') {
    id = path.match(/^\/([\w-]+)\/?$/)?.[1]
  }
  if (id && /^[\w-]{11}$/.test(id)) {
    return { type: 'youtube', id, thumb: 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg' }
  }
  if (['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(host)) {
    id = path.match(/^\/(?:video\/)?(\d+)\/?$/)?.[1]
    if (id) return { type: 'vimeo', id, thumb: '' }
  }
  if (/\.(mp4|webm)$/i.test(path)) return { type: 'mp4', src: url.href, thumb: '' }
  return null
}
