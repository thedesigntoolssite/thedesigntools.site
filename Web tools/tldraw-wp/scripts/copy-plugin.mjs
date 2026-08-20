/* Copies the built bundle + tldraw media into the WordPress plugin and the
 * local preview/dev folders. Media is self-hosted everywhere: no CDN requests.
 */
import { cpSync, existsSync, readdirSync, rmSync, statSync } from 'node:fs'
import { extname, join, resolve } from 'node:path'

const ROOT = resolve(import.meta.dirname, '..')
const DIST = join(ROOT, 'dist')
const PLUGIN = join(ROOT, 'wordpress', 'tdt-whiteboard', 'assets')
const SOURCE_MEDIA = join(ROOT, 'node_modules', '@tldraw/assets')
const MEDIA_DIRS = ['fonts', 'icons', 'translations', 'embed-icons']
const TARGETS = [PLUGIN, join(ROOT, 'dist'), join(ROOT, 'public')]

if (!existsSync(DIST)) {
  console.error('dist/ not found. Run `npm run build` first.')
  process.exit(1)
}

rmSync(PLUGIN, { recursive: true, force: true })
for (const target of [...new Set(TARGETS)]) {
  for (const dir of MEDIA_DIRS) {
    rmSync(join(target, dir), { recursive: true, force: true })
  }
}

for (const dir of MEDIA_DIRS) {
  const source = join(SOURCE_MEDIA, dir)
  for (const target of new Set(TARGETS)) {
    cpSync(source, join(target, dir), { recursive: true })
  }
}

cpSync(join(ROOT, 'src', 'loader.js'), join(PLUGIN, 'tdt-whiteboard-loader.js'))

let jsBytes = 0
let cssBytes = 0
for (const file of readdirSync(DIST)) {
  const ext = extname(file)
  if (ext !== '.js' && ext !== '.css') continue
  const bytes = statSync(join(DIST, file)).size
  cpSync(join(DIST, file), join(PLUGIN, file))
  if (ext === '.js') jsBytes += bytes
  else cssBytes += bytes
}

const kb = (b) => `${(b / 1024).toFixed(0)} KB`
const gz = (b) => `${(b / 1024).toFixed(0)} KB`
console.log(`Wrote WordPress plugin assets to ${PLUGIN}`)
console.log(`  JS:      ${kb(jsBytes)} (${gz(Math.round(jsBytes * 0.28))} est. gzip)`)
console.log(`  CSS:     ${kb(cssBytes)} (${gz(Math.round(cssBytes * 0.2))} est. gzip)`)
console.log(`  loader:  ${kb(statSync(join(PLUGIN, 'tdt-whiteboard-loader.js')).size)}`)
console.log('  media (fonts, icons, translations, embed-icons): self-hosted per target')