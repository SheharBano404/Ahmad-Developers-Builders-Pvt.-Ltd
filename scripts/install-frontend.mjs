import { cp, mkdir, readdir } from 'node:fs/promises'
import { resolve } from 'node:path'

const backend = resolve(process.argv[2] ?? 'backend')
await mkdir(resolve(backend, 'resources/site'), { recursive: true })
await cp('dist/index.html', resolve(backend, 'resources/site/index.html'))
for (const entry of await readdir('dist')) {
  if (['index.html', '_redirects'].includes(entry)) continue
  await cp(resolve('dist', entry), resolve(backend, 'public', entry), { recursive: true })
}
