#!/usr/bin/env node
/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

/*
 * Turns the screencast frames recorded by recorder.mjs into videos and writes the index of a run.
 *
 *   node render.mjs <run directory>
 *
 * For every scenario in <run>/raw/** (meta.json + JPEG frames with browser timestamps):
 * - <run>/<profile>/<feature path>/<line>-<scenario>.mp4: H.264, the frames with their real durations (variable
 *   frame rate, nothing is sped up or slowed down), a bar below the page with profile, feature, scenario and the
 *   current step, and a final card with a green (passed) or red (failed, with the failure) border;
 *   next to it a .json with the scenario data and a .jpg thumbnail. The frames are deleted afterwards
 *   (BEHAT_RECORD_KEEP_FRAMES=1 keeps them).
 * - <run>/<profile>/<feature path>/_feature.mp4: all scenarios of the feature in one video.
 * - <run>/index.html: every scenario with video, status, duration and steps; works opened from disk.
 * Running it again only encodes what is new and rewrites the index.
 *
 * Text is rendered by a headless Chrome (ffmpeg builds without freetype have no text filter). Environment:
 * BEHAT_RECORD_FFMPEG / BEHAT_RECORD_FFPROBE (default ffmpeg/ffprobe from PATH), BEHAT_RECORD_CHROME (Chrome binary,
 * default: Google Chrome / chromium found on the system), BEHAT_RECORD_JOBS (parallel encodes, default half of the
 * CPUs), BEHAT_RECORD_CRF (x264 quality, default 30), BEHAT_RECORD_PRESET (default veryfast),
 * BEHAT_RECORD_FINAL_CARD (seconds, default 3).
 */

import { spawn, execFileSync } from 'node:child_process'
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'

const env = process.env
const FFMPEG = env.BEHAT_RECORD_FFMPEG || 'ffmpeg'
const FFPROBE = env.BEHAT_RECORD_FFPROBE || (FFMPEG.endsWith('ffmpeg') ? FFMPEG.slice(0, -6) + 'ffprobe' : 'ffprobe')
const JOBS = Math.max(1, Number(env.BEHAT_RECORD_JOBS || Math.floor(os.cpus().length / 2)))
const CRF = String(env.BEHAT_RECORD_CRF || 30)
const PRESET = env.BEHAT_RECORD_PRESET || 'veryfast'
const FINAL_CARD = Number(env.BEHAT_RECORD_FINAL_CARD || 3)
const KEEP_FRAMES = ['1', 'true', 'yes', 'on'].includes(String(env.BEHAT_RECORD_KEEP_FRAMES || '').toLowerCase())
const BAR = 88
// Longest time one picture stays in the stream: keeps seeking and the step bar exact on static pages.
const MAX_FRAME = 1.0

const runDir = path.resolve(process.argv[2] || '')
if (!process.argv[2] || !fs.existsSync(runDir)) {
  console.error('Usage: node render.mjs <run directory>')
  process.exit(1)
}

// ---------------------------------------------------------------------------------------------------------- helpers

const run = (command, args) => new Promise((resolve, reject) => {
  const child = spawn(command, args, { stdio: ['ignore', 'pipe', 'pipe'] })
  let out = ''
  let err = ''
  child.stdout.on('data', (d) => { out += d })
  child.stderr.on('data', (d) => { err += d })
  child.on('error', reject)
  child.on('close', (code) => code === 0 ? resolve(out) : reject(new Error(`${path.basename(command)} exited with ${code}: ${err.slice(-2000)}`)))
})

const pool = async (items, size, worker) => {
  let next = 0
  await Promise.all(Array.from({ length: Math.min(size, items.length) }, async (_, slot) => {
    while (next < items.length) {
      const item = items[next++]
      await worker(item, slot)
    }
  }))
}

const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
const slug = (s) => String(s).normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-').toLowerCase().slice(0, 60).replace(/-+$/, '') || 'scenario'
const ms = (seconds) => Math.round(seconds * 1000) / 1000
const formatDuration = (s) => s >= 60 ? `${Math.floor(s / 60)}m${String(Math.round(s % 60)).padStart(2, '0')}s` : `${s.toFixed(1)}s`

// The path of a feature below its feature root: features/ui/studio/sales/order.feature -> sales/order.
const featurePath = (file) => String(file).replace(/^features\/ui\/(studio|frontend)\//, '').replace(/^features\//, '').replace(/\.feature$/, '')

function findMetas (dir) {
  const found = []
  if (!fs.existsSync(dir)) {
    return found
  }
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory()) {
      found.push(...findMetas(full))
    } else if (entry.name === 'meta.json') {
      found.push(full)
    }
  }

  return found
}

function findChrome () {
  const candidates = [
    env.BEHAT_RECORD_CHROME,
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/Applications/Chromium.app/Contents/MacOS/Chromium',
    '/usr/bin/google-chrome',
    '/usr/bin/google-chrome-stable',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser'
  ]
  for (const candidate of candidates) {
    if (candidate && fs.existsSync(candidate)) {
      return candidate
    }
  }
  throw new Error('No Chrome found to render the text of the videos, set BEHAT_RECORD_CHROME')
}

// ------------------------------------------------------------------------------------------ text rendering (Chrome)

class Renderer {
  async start () {
    this.userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'behat-render-'))
    this.chrome = spawn(findChrome(), [
      '--headless', '--remote-debugging-port=0', `--user-data-dir=${this.userDataDir}`, '--no-first-run',
      '--no-default-browser-check', '--disable-gpu', '--hide-scrollbars', '--mute-audio', '--disable-extensions',
      'about:blank'
    ], { stdio: ['ignore', 'ignore', 'pipe'] })
    const url = await new Promise((resolve, reject) => {
      let err = ''
      this.chrome.stderr.on('data', (d) => {
        err += d
        const match = err.match(/DevTools listening on (ws:\/\/\S+)/)
        if (match) {
          resolve(match[1])
        }
      })
      this.chrome.on('close', () => reject(new Error(`Chrome exited: ${err.slice(-500)}`)))
    })
    this.ws = new WebSocket(url)
    await new Promise((resolve, reject) => {
      this.ws.addEventListener('open', resolve, { once: true })
      this.ws.addEventListener('error', reject, { once: true })
    })
    this.nextId = 1
    this.pending = new Map()
    this.ws.addEventListener('message', (event) => {
      const message = JSON.parse(event.data)
      const pending = message.id && this.pending.get(message.id)
      if (pending) {
        this.pending.delete(message.id)
        message.error ? pending.reject(new Error(message.error.message)) : pending.resolve(message.result)
      }
    })
    this.pages = []
  }

  send (method, params = {}, sessionId) {
    const id = this.nextId++
    this.ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }))

    return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }))
  }

  async page (slot) {
    if (!this.pages[slot]) {
      const { targetId } = await this.send('Target.createTarget', { url: 'about:blank' })
      const { sessionId } = await this.send('Target.attachToTarget', { targetId, flatten: true })
      this.pages[slot] = sessionId
    }

    return this.pages[slot]
  }

  // Renders an HTML document at width x height into a PNG or JPEG file.
  async render (slot, html, width, height, file) {
    const session = await this.page(slot)
    await this.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: false }, session)
    await this.send('Runtime.evaluate', {
      expression: `document.open(); document.write(${JSON.stringify(html)}); document.close();
        Promise.all([...document.images].map((i) => i.complete ? 1 : new Promise((r) => { i.onload = i.onerror = r })))
          .then(() => document.fonts.ready).then(() => 1)`,
      awaitPromise: true
    }, session)
    const jpeg = file.endsWith('.jpg')
    const { data } = await this.send('Page.captureScreenshot', {
      format: jpeg ? 'jpeg' : 'png',
      ...(jpeg ? { quality: 90 } : {}),
      clip: { x: 0, y: 0, width, height, scale: 1 },
      captureBeyondViewport: true
    }, session)
    fs.writeFileSync(file, Buffer.from(data, 'base64'))
  }

  async stop () {
    try {
      this.ws.close()
    } catch {}
    const exited = new Promise((resolve) => this.chrome.once('exit', resolve))
    this.chrome.kill()
    await Promise.race([exited, new Promise((resolve) => setTimeout(resolve, 5000))])
    try {
      fs.rmSync(this.userDataDir, { recursive: true, force: true, maxRetries: 5 })
    } catch {}
  }
}

const COLORS = { passed: '#1f9d55', failed: '#d64545', skipped: '#8a8f98', pending: '#c98a14', undefined: '#c98a14', unknown: '#8a8f98' }
const STYLE = `
  * { box-sizing: border-box; margin: 0; }
  html, body { background: #17181c; color: #f2f3f5; font: 15px/1.35 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
  .bar { height: ${BAR}px; padding: 8px 16px 0; overflow: hidden; border-top: 4px solid var(--result); background: #17181c; }
  .bar.failed-step { background: #3a1717; }
  .head { font-size: 13px; color: #a4a8b3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .head b { color: #d7dae0; font-weight: 600; }
  .step { font-size: 19px; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .step .n { display: inline-block; min-width: 54px; color: #a4a8b3; font-variant-numeric: tabular-nums; }
  .step .k { color: #8cb4ff; font-weight: 600; }
  .sub { font-size: 13px; margin-top: 3px; color: #a4a8b3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sub.err { color: #ff9b9b; }
  .card { position: relative; width: 100vw; height: 100vh; overflow: hidden; }
  .card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; object-position: top; filter: blur(2px) brightness(.35); }
  .card .frame { position: absolute; inset: 0; border: 14px solid var(--result); }
  .card .box { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); width: min(1100px, 86vw); background: rgba(23,24,28,.92); border-radius: 14px; padding: 36px 44px; box-shadow: 0 20px 60px rgba(0,0,0,.5); }
  .card .status { font-size: 52px; font-weight: 800; letter-spacing: .04em; color: var(--result); }
  .card h1 { font-size: 28px; margin-top: 10px; }
  .card .meta { color: #a4a8b3; margin-top: 8px; font-size: 16px; }
  .card pre { margin-top: 18px; white-space: pre-wrap; word-break: break-word; font: 15px/1.4 ui-monospace, Menlo, monospace; color: #ffb4b4; max-height: 40vh; overflow: hidden; }
  .card .failedstep { margin-top: 18px; font-size: 18px; }
`

function barsHtml (meta, width) {
  const s = meta.scenario
  const head = `<b>${escapeHtml(meta.profile)}</b> · ${escapeHtml(featurePath(meta.feature.file))}:${s.line} · <b>${escapeHtml(s.title)}</b>${s.example ? ' · ' + escapeHtml(s.example) : ''}`
  const result = meta.result.status
  const steps = meta.steps
  const bar = (inner, cls = '') => `<div class="bar ${cls}">${inner}</div>`
  const parts = [bar(`<div class="head">${head}</div><div class="step"><span class="n">0/${steps.length}</span>Starting the scenario…</div><div class="sub">${escapeHtml(meta.feature.title)}</div>`)]
  steps.forEach((step, i) => {
    const failed = step.status === 'failed'
    const sub = failed
      ? `<div class="sub err">✗ ${escapeHtml(String(step.message || '').split('\n')[0])}</div>`
      : `<div class="sub">${escapeHtml(String(step.arguments || '').split('\n').slice(0, 2).join('   '))}</div>`
    parts.push(bar(`<div class="head">${head}</div><div class="step"><span class="n">${i + 1}/${steps.length}</span><span class="k">${escapeHtml(step.keyword)}</span> ${escapeHtml(step.text)}</div>${sub}`, failed ? 'failed-step' : ''))
  })
  const failedStep = steps.find((step) => step.status === 'failed')
  const message = meta.result.message || (failedStep && failedStep.message) || ''
  parts.push(bar(`<div class="head">${head}</div><div class="step" style="color:${COLORS[result] || COLORS.unknown};font-weight:700">${result.toUpperCase()} after ${formatDuration(meta.end - meta.start)}</div><div class="sub ${result === 'failed' ? 'err' : ''}">${escapeHtml(message.split('\n')[0])}</div>`))

  return `<!doctype html><meta charset="utf-8"><style>${STYLE} body { width: ${width}px; --result: ${COLORS[result] || COLORS.unknown}; }</style><body>${parts.join('')}</body>`
}

function cardHtml (meta, background, kind) {
  const s = meta.scenario
  const result = meta.result.status
  const img = background ? `<img src="data:image/jpeg;base64,${fs.readFileSync(background).toString('base64')}">` : ''
  const title = `<h1>${escapeHtml(s.title)}${s.example ? ' <span style="font-weight:400;color:#a4a8b3">' + escapeHtml(s.example) + '</span>' : ''}</h1>
    <div class="meta">${escapeHtml(meta.profile)} · ${escapeHtml(meta.feature.file)}:${s.line} · ${escapeHtml(meta.feature.title)}</div>`
  let body
  if (kind === 'title') {
    body = `<div class="box"><div class="status" style="color:#8cb4ff;font-size:30px">Scenario</div>${title}</div>`
  } else {
    const failedStep = meta.steps.find((step) => step.status === 'failed')
    const message = meta.result.message || (failedStep && failedStep.message) || ''
    body = `<div class="frame"></div><div class="box"><div class="status">${result.toUpperCase()}</div>${title}
      <div class="meta">${formatDuration(meta.end - meta.start)} · ${meta.steps.length} steps</div>
      ${failedStep ? `<div class="failedstep">✗ <b>${escapeHtml(failedStep.keyword)}</b> ${escapeHtml(failedStep.text)}</div>` : ''}
      ${message ? `<pre>${escapeHtml(message)}</pre>` : ''}</div>`
  }

  return `<!doctype html><meta charset="utf-8"><style>${STYLE} body { --result: ${COLORS[result] || COLORS.unknown}; }</style><body><div class="card">${img}${body}</div></body>`
}

// ------------------------------------------------------------------------------------------------- one scenario

function outputBase (meta) {
  const s = meta.scenario
  const name = `${String(s.line).padStart(4, '0')}-${slug(s.title + (s.example ? ' ' + s.example : ''))}`

  return path.join(meta.profile, featurePath(meta.feature.file), name)
}

async function encodeScenario (metaFile, renderer, slot) {
  const rawDir = path.dirname(metaFile)
  const meta = JSON.parse(fs.readFileSync(metaFile, 'utf8'))
  const base = outputBase(meta)
  const video = path.join(runDir, base + '.mp4')
  fs.mkdirSync(path.dirname(video), { recursive: true })

  const t0 = meta.start
  const tEnd = Math.max(meta.end, t0 + 0.04)
  let frames = meta.frames.filter((f) => f.t < tEnd && fs.existsSync(path.join(rawDir, f.f))).sort((a, b) => a.t - b.t)

  // Video size: the most frequent frame size, even (yuv420p).
  const sizes = new Map()
  for (const f of frames) {
    if (f.w && f.h) {
      sizes.set(`${f.w}x${f.h}`, (sizes.get(`${f.w}x${f.h}`) || 0) + 1)
    }
  }
  const [w, h] = ([...sizes.entries()].sort((a, b) => b[1] - a[1])[0]?.[0] || (meta.profile === 'ui_studio' ? '1600x857' : '1200x857')).split('x').map(Number)
  const W = w + (w % 2)
  const H = h + (h % 2)

  const last = frames.length ? path.join(rawDir, frames[frames.length - 1].f) : null
  const titleCard = path.join(rawDir, '_title.jpg')
  const finalCard = path.join(rawDir, '_final.jpg')
  const bars = path.join(rawDir, '_bars.png')
  await renderer.render(slot, cardHtml(meta, null, 'title'), W, H, titleCard)
  await renderer.render(slot, cardHtml(meta, last, 'final'), W, H, finalCard)
  await renderer.render(slot, barsHtml(meta, W), W, BAR * (meta.steps.length + 2), bars)

  // Until the first page of this scenario loads, the browser still shows the last page of the previous one.
  const firstNavigation = (meta.navigations || []).find((n) => n.t >= t0)
  if (firstNavigation) {
    const after = frames.filter((f) => f.t >= firstNavigation.t)
    if (after.length) {
      frames = after
    }
  }

  // Pictures with their time span, relative to the start, cut at every step start and after MAX_FRAME.
  const rel = (t) => ms(Math.min(Math.max(t - t0, 0), tEnd - t0))
  const stepStarts = meta.steps.map((step) => rel(step.t))
  const cuts = [...new Set([...stepStarts, rel(tEnd)])].sort((a, b) => a - b)
  const segments = []
  const push = (file, from, to) => {
    let a = from
    while (a < to) {
      const cut = cuts.find((c) => c > a && c < to)
      const b = ms(Math.min(cut ?? to, a + MAX_FRAME))
      segments.push([file, a, b])
      a = b
    }
  }
  let cursor = 0
  let picture = titleCard
  for (const frame of frames) {
    const t = rel(frame.t)
    if (t > cursor) {
      push(picture, cursor, t)
      cursor = t
    }
    picture = path.join(rawDir, frame.f)
  }
  push(picture, cursor, rel(tEnd))
  const end = rel(tEnd)
  push(finalCard, end, ms(end + FINAL_CARD))

  // Every picture is an image2 input of its own; its frame rate is the time base of the concatenation (25 by
  // default, which would round every duration to 40 ms), 1000 keeps the millisecond timestamps exact.
  const quote = (file) => `'${file.replace(/'/g, "'\\''")}'`
  const list = ['ffconcat version 1.0']
  for (const [file, from, to] of segments) {
    list.push(`file ${quote(file)}`, 'option framerate 1000', `duration ${ms(to - from).toFixed(3)}`)
  }
  list.push(`file ${quote(segments[segments.length - 1][0])}`, 'option framerate 1000')
  const listFile = path.join(rawDir, '_list.ffconcat')
  fs.writeFileSync(listFile, list.join('\n') + '\n')

  // Bar of the current step: the sprite holds "starting", every step and the result, one below the other; it is
  // moved up by one bar at every step start and covered by the page again above the bar area.
  const index = [...stepStarts, end].map((s) => `gte(t,${Math.max(0, s - 0.0005).toFixed(4)})`).join('+')
  const graph = [
    `[0:v]scale=${W}:${H}:force_original_aspect_ratio=decrease,pad=${W}:${H}:(ow-iw)/2:0:color=0xf0f0f0,setsar=1,split=2[page][top]`,
    `[page]pad=${W}:${H + BAR}:0:0:color=0x17181c[canvas]`,
    `[canvas][1:v]overlay=x=0:y='${H}-${BAR}*(${index})':eval=frame:eof_action=repeat[withbar]`,
    `[withbar][top]overlay=x=0:y=0,format=yuv420p[out]`
  ].join(';')
  const tmp = video + '.part.mp4'
  await run(FFMPEG, [
    // The pictures differ in size now and then (cards, odd heights): scale copes with that, while the default
    // re-initialisation of the whole graph would drop the bar sprite, which is a single picture.
    '-y', '-v', 'error', '-reinit_filter', '0', '-f', 'concat', '-safe', '0', '-i', listFile, '-i', bars,
    '-filter_complex', graph, '-map', '[out]',
    // No B-frames: with variable frame durations they make MP4 players compute a wrong total duration.
    '-c:v', 'libx264', '-preset', PRESET, '-crf', CRF, '-tune', 'stillimage', '-bf', '0', '-pix_fmt', 'yuv420p',
    '-fps_mode', 'vfr', '-video_track_timescale', '1000', '-movflags', '+faststart', '-threads', '2', tmp
  ])
  fs.renameSync(tmp, video)

  const thumb = path.join(runDir, base + '.jpg')
  await run(FFMPEG, ['-y', '-v', 'error', '-i', last || titleCard, '-vf', 'scale=320:-2', '-q:v', '6', thumb])

  const probe = JSON.parse(await run(FFPROBE, ['-v', 'error', '-show_entries', 'format=duration:stream=nb_frames,width,height', '-of', 'json', video]))
  const data = {
    profile: meta.profile,
    suite: meta.suite,
    lane: meta.lane,
    feature: meta.feature,
    scenario: meta.scenario,
    result: meta.result,
    duration: ms(tEnd - t0),
    startedAt: new Date(t0 * 1000).toISOString(),
    steps: meta.steps.map((step) => ({
      keyword: step.keyword,
      text: step.text,
      line: step.line,
      arguments: step.arguments || '',
      status: step.status || 'unknown',
      message: step.message || null,
      at: rel(step.t),
      took: step.end ? ms(step.end - step.t) : null
    })),
    frames: frames.length,
    tabs: (meta.switches || []).length,
    errors: meta.errors || [],
    video: base + '.mp4',
    thumb: base + '.jpg',
    size: fs.statSync(video).size,
    videoDuration: Number(probe.format?.duration || 0),
    width: probe.streams?.[0]?.width,
    height: probe.streams?.[0]?.height
  }
  fs.writeFileSync(path.join(runDir, base + '.json'), JSON.stringify(data))

  if (!KEEP_FRAMES) {
    fs.rmSync(rawDir, { recursive: true, force: true })
  }

  return data
}

// ------------------------------------------------------------------------------------------------- features, index

function findScenarioData (dir) {
  const found = []
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory() && entry.name !== 'raw') {
      found.push(...findScenarioData(full))
    } else if (entry.isFile() && /^\d{4}-.*\.json$/.test(entry.name)) {
      found.push(JSON.parse(fs.readFileSync(full, 'utf8')))
    }
  }

  return found
}

async function encodeFeature (scenarios) {
  const dir = path.join(runDir, path.dirname(scenarios[0].video))
  const target = path.join(dir, '_feature.mp4')
  const videos = scenarios.map((s) => path.join(runDir, s.video)).filter((v) => fs.existsSync(v))
  if (!videos.length) {
    return null
  }
  const newest = Math.max(...videos.map((v) => fs.statSync(v).mtimeMs))
  if (!fs.existsSync(target) || fs.statSync(target).mtimeMs < newest) {
    const list = path.join(dir, '_feature.ffconcat')
    fs.writeFileSync(list, 'ffconcat version 1.0\n' + videos.map((v) => `file '${v.replace(/'/g, "'\\''")}'`).join('\n') + '\n')
    const tmp = target + '.part.mp4'
    try {
      await run(FFMPEG, ['-y', '-v', 'error', '-f', 'concat', '-safe', '0', '-i', list, '-c', 'copy', '-movflags', '+faststart', tmp])
    } catch {
      // Different frame sizes in one feature: encode instead of copying.
      await run(FFMPEG, ['-y', '-v', 'error', '-f', 'concat', '-safe', '0', '-i', list, '-c:v', 'libx264', '-preset', PRESET, '-crf', CRF, '-bf', '0', '-pix_fmt', 'yuv420p', '-fps_mode', 'vfr', '-video_track_timescale', '1000', '-movflags', '+faststart', tmp])
    }
    fs.renameSync(tmp, target)
    fs.rmSync(list)
  }

  return { video: path.relative(runDir, target), size: fs.statSync(target).size }
}

function writeIndex (scenarios, features) {
  const data = {
    run: path.basename(runDir),
    generatedAt: new Date().toISOString(),
    scenarios,
    features
  }
  const json = JSON.stringify(data).replace(/</g, '\\u003c')
  const template = fs.readFileSync(new URL('./index.template.html', import.meta.url), 'utf8')
  fs.writeFileSync(path.join(runDir, 'index.html'), template.replace('/*DATA*/null', () => json))
}

// -------------------------------------------------------------------------------------------------------- main

const started = Date.now()
const metas = findMetas(path.join(runDir, 'raw'))
let failures = 0
if (metas.length) {
  try {
    execFileSync(FFMPEG, ['-version'], { stdio: 'ignore' })
  } catch {
    console.error(`ffmpeg not found (${FFMPEG}), set BEHAT_RECORD_FFMPEG`)
    process.exit(1)
  }
  const renderer = new Renderer()
  await renderer.start()
  let done = 0
  await pool(metas, JOBS, async (metaFile, slot) => {
    try {
      await encodeScenario(metaFile, renderer, slot)
    } catch (e) {
      failures++
      console.error(`[behat-render] ${path.relative(runDir, metaFile)}: ${e.message}`)
    }
    if (++done % 50 === 0) {
      console.error(`[behat-render] ${done}/${metas.length} scenarios encoded`)
    }
  })
  await renderer.stop()
}

const scenarios = findScenarioData(runDir)
  .sort((a, b) => a.profile.localeCompare(b.profile) || a.feature.file.localeCompare(b.feature.file) || a.scenario.line - b.scenario.line)
const byFeature = new Map()
for (const s of scenarios) {
  const key = `${s.profile}:${s.feature.file}`
  byFeature.has(key) || byFeature.set(key, [])
  byFeature.get(key).push(s)
}
const features = {}
await pool([...byFeature.entries()], JOBS, async ([key, list]) => {
  try {
    features[key] = await encodeFeature(list)
  } catch (e) {
    failures++
    console.error(`[behat-render] feature ${key}: ${e.message}`)
  }
})
writeIndex(scenarios, features)

// Remove empty directories of the raw frames.
const prune = (dir) => {
  if (!fs.existsSync(dir)) {
    return
  }
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      prune(path.join(dir, entry.name))
    }
  }
  if (!fs.readdirSync(dir).length) {
    fs.rmdirSync(dir)
  }
}
prune(path.join(runDir, 'raw'))

const size = scenarios.reduce((sum, s) => sum + s.size, 0) + Object.values(features).reduce((sum, f) => sum + (f ? f.size : 0), 0)
console.log(`[behat-render] ${metas.length} new, ${scenarios.length} scenarios, ${byFeature.size} features, ${(size / 1048576).toFixed(1)} MB, ${((Date.now() - started) / 1000).toFixed(1)} s: ${path.join(runDir, 'index.html')}`)
process.exit(failures ? 1 : 0)
