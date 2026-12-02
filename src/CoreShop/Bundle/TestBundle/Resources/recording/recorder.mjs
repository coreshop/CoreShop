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
 * Screen recorder of the Behat browser scenarios (sidecar of CoreShop\Behat\Recording\RecorderProcess).
 *
 * php-webdriver can send DevTools commands through chromedriver but never receives DevTools events, and the
 * screencast is made of events. This process therefore attaches to the SAME browser as a second DevTools client
 * (the browser's debugger address, which chromedriver reports in the session capabilities) and writes the
 * screencast frames of one scenario into a directory, each with the browser's timestamp.
 *
 * Protocol: one JSON object per line on stdin; commands with an "id" are answered with one JSON line on stdout.
 *   {"id":1,"cmd":"start","dir":"...","debugger":"localhost:1234","handle":"<window handle>","t":<unix time>,"meta":{...}}
 *   {"cmd":"step","t":...,"index":0,"keyword":"When","text":"...","line":12,"debugger":"...","handle":"..."}
 *   {"cmd":"stepEnd","t":...,"index":0,"status":"passed|failed|skipped|pending|undefined","message":"..."}
 *   {"id":2,"cmd":"stop","t":...,"result":{"status":"passed|failed|...","message":"..."}}
 *   {"cmd":"quit"}
 * The window handles of chromedriver are the DevTools target ids, so the recorder follows the tab the test works
 * with; a tab that is opened during a step is followed right away. A new debugger address (the browser was
 * restarted) makes it reconnect.
 *
 * Requires Node.js >= 22 (built-in WebSocket client). Never fails the test: every problem is written to stderr.
 */

import fs from 'node:fs'
import path from 'node:path'
import readline from 'node:readline'

const QUALITY = Number(process.env.BEHAT_RECORD_JPEG_QUALITY || 80)
const EVERY_NTH_FRAME = Number(process.env.BEHAT_RECORD_EVERY_NTH_FRAME || 1)

const log = (...args) => process.stderr.write(`[behat-recorder] ${args.join(' ')}\n`)
const reply = (id, payload) => {
  if (undefined !== id) {
    process.stdout.write(JSON.stringify({ id, ...payload }) + '\n')
  }
}
const now = () => Date.now() / 1000

class Cdp {
  constructor (ws) {
    this.ws = ws
    this.nextId = 1
    this.pending = new Map()
    this.listeners = []
    this.closed = false
    ws.addEventListener('message', (event) => this.onMessage(event.data))
    ws.addEventListener('close', () => {
      this.closed = true
      for (const { reject } of this.pending.values()) {
        reject(new Error('DevTools connection closed'))
      }
      this.pending.clear()
    })
  }

  static async connect (address) {
    const response = await fetch(`http://${address}/json/version`)
    const { webSocketDebuggerUrl: url } = await response.json()
    const ws = new WebSocket(url)
    await new Promise((resolve, reject) => {
      ws.addEventListener('open', resolve, { once: true })
      ws.addEventListener('error', () => reject(new Error(`cannot connect to ${url}`)), { once: true })
    })

    return new Cdp(ws)
  }

  send (method, params = {}, sessionId = undefined) {
    if (this.closed) {
      return Promise.reject(new Error('DevTools connection closed'))
    }
    const id = this.nextId++
    const message = { id, method, params }
    if (sessionId) {
      message.sessionId = sessionId
    }
    this.ws.send(JSON.stringify(message))

    return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject, method }))
  }

  onMessage (data) {
    const message = JSON.parse(typeof data === 'string' ? data : Buffer.from(data).toString())
    if (message.id) {
      const pending = this.pending.get(message.id)
      this.pending.delete(message.id)
      if (pending) {
        message.error ? pending.reject(new Error(`${pending.method}: ${message.error.message}`)) : pending.resolve(message.result)
      }

      return
    }
    for (const listener of this.listeners) {
      listener(message)
    }
  }

  close () {
    try {
      this.ws.close()
    } catch {}
  }
}

const state = {
  address: null,
  cdp: null,
  // targetId => { url, sessionId }
  pages: new Map(),
  current: null,
  // the tab whose screencast runs
  casting: null,
  handle: null,
  recording: null
}

async function connect (address) {
  if (state.cdp && !state.cdp.closed && state.address === address) {
    return
  }
  if (state.cdp) {
    state.cdp.close()
  }
  state.address = address
  state.pages.clear()
  state.current = null
  state.casting = null
  state.cdp = await Cdp.connect(address)
  state.cdp.listeners.push(onEvent)
  const { targetInfos } = await state.cdp.send('Target.getTargets')
  for (const info of targetInfos) {
    if (info.type === 'page') {
      state.pages.set(info.targetId, { url: info.url, sessionId: null })
    }
  }
  await state.cdp.send('Target.setDiscoverTargets', { discover: true })
}

function onEvent ({ method, params, sessionId }) {
  const recording = state.recording
  switch (method) {
    case 'Page.screencastFrame': {
      state.cdp.send('Page.screencastFrameAck', { sessionId: params.sessionId }, sessionId).catch(() => {})
      const page = state.pages.get(state.current)
      if (!recording || !page || page.sessionId !== sessionId) {
        return
      }
      const file = String(++recording.frameNo).padStart(6, '0') + '.jpg'
      const metadata = params.metadata || {}
      recording.frames.push({
        f: file,
        t: metadata.timestamp || now(),
        w: Math.round((metadata.deviceWidth || 0) * (metadata.pageScaleFactor || 1)),
        h: Math.round((metadata.deviceHeight || 0) * (metadata.pageScaleFactor || 1))
      })
      recording.writes.push(fs.promises.writeFile(path.join(recording.dir, file), Buffer.from(params.data, 'base64')))

      return
    }
    case 'Target.targetCreated':
      // Target.setDiscoverTargets reports the existing tabs as created, too.
      if (params.targetInfo.type === 'page' && !state.pages.has(params.targetInfo.targetId)) {
        state.pages.set(params.targetInfo.targetId, { url: params.targetInfo.url, sessionId: null })
        // A tab opened while the scenario runs is what the user would look at now.
        if (recording) {
          follow(params.targetInfo.targetId, 'opened').catch((e) => log('follow:', e.message))
        }
      }

      return
    case 'Target.targetInfoChanged': {
      const page = state.pages.get(params.targetInfo.targetId)
      if (page && page.url !== params.targetInfo.url) {
        page.url = params.targetInfo.url
        if (recording) {
          recording.navigations.push({ t: now(), target: params.targetInfo.targetId, url: params.targetInfo.url })
        }
      }

      return
    }
    case 'Target.targetDestroyed':
      state.pages.delete(params.targetId)
      if (state.casting === params.targetId) {
        state.casting = null
      }
      if (state.current === params.targetId) {
        state.current = null
        const next = state.pages.has(state.handle) ? state.handle : [...state.pages.keys()].pop()
        if (recording && next) {
          follow(next, 'closed').catch((e) => log('follow:', e.message))
        }
      }

      return
    case 'Target.detachedFromTarget':
      for (const page of state.pages.values()) {
        if (page.sessionId === params.sessionId) {
          page.sessionId = null
          if (state.pages.get(state.casting) === page) {
            state.casting = null
          }
        }
      }
  }
}

async function startScreencast (targetId) {
  if (state.casting === targetId) {
    return
  }
  const page = state.pages.get(targetId)
  if (!page) {
    throw new Error(`unknown page ${targetId}`)
  }
  if (!page.sessionId) {
    const { sessionId } = await state.cdp.send('Target.attachToTarget', { targetId, flatten: true })
    page.sessionId = sessionId
  }
  state.casting = targetId
  await state.cdp.send('Page.startScreencast', { format: 'jpeg', quality: QUALITY, everyNthFrame: EVERY_NTH_FRAME }, page.sessionId)
}

async function stopScreencast () {
  state.casting = null
  const page = state.pages.get(state.current)
  if (page && page.sessionId) {
    await state.cdp.send('Page.stopScreencast', {}, page.sessionId).catch(() => {})
  }
}

// Moves the screencast to another tab.
async function follow (targetId, reason) {
  if (!targetId || targetId === state.current || !state.pages.has(targetId)) {
    return
  }
  await stopScreencast()
  state.current = targetId
  if (state.recording) {
    state.recording.switches.push({ t: now(), target: targetId, reason })
    await startScreencast(targetId)
  }
}

// Brings the connection and the followed tab in line with what the test reports (debugger address, window handle).
async function sync (address, handle) {
  if (address && (address !== state.address || !state.cdp || state.cdp.closed)) {
    await connect(address)
  }
  if (handle) {
    state.handle = handle
  }
  if (!state.cdp || state.cdp.closed) {
    return
  }
  const wanted = state.pages.has(state.handle) ? state.handle : (state.pages.has(state.current) ? state.current : [...state.pages.keys()][0])
  if (wanted && wanted !== state.current) {
    await follow(wanted, 'window')
  }
}

async function start (command) {
  await stop()
  fs.mkdirSync(command.dir, { recursive: true })
  state.recording = {
    dir: command.dir,
    meta: command.meta || {},
    start: command.t || now(),
    frameNo: 0,
    frames: [],
    writes: [],
    steps: [],
    navigations: [],
    switches: [],
    errors: []
  }
  try {
    await sync(command.debugger, command.handle)
    if (!state.current) {
      throw new Error('the browser has no page')
    }
    await startScreencast(state.current)
  } catch (e) {
    state.recording.errors.push(e.message)
    throw e
  }
}

async function stop (command = {}) {
  const recording = state.recording
  if (!recording) {
    return null
  }
  state.recording = null
  await stopScreencast()
  await Promise.allSettled(recording.writes)
  const meta = {
    ...recording.meta,
    start: recording.start,
    end: command.t || now(),
    result: command.result || { status: 'unknown' },
    steps: recording.steps,
    frames: recording.frames,
    navigations: recording.navigations,
    switches: recording.switches,
    errors: recording.errors
  }
  fs.writeFileSync(path.join(recording.dir, 'meta.json'), JSON.stringify(meta))

  return meta
}

const handlers = {
  async start (command) {
    await start(command)

    return { current: state.current }
  },
  async step (command) {
    const recording = state.recording
    if (recording) {
      recording.steps.push({ t: command.t, index: command.index, keyword: command.keyword, text: command.text, line: command.line, arguments: command.arguments })
    }
    await sync(command.debugger, command.handle)
  },
  async stepEnd (command) {
    const step = state.recording && state.recording.steps.find((s) => s.index === command.index)
    if (step) {
      Object.assign(step, { end: command.t, status: command.status, message: command.message })
    }
  },
  async stop (command) {
    const meta = await stop(command)

    return { frames: meta ? meta.frames.length : 0 }
  },
  async quit () {
    await stop()
    if (state.cdp) {
      state.cdp.close()
    }
    process.exit(0)
  }
}

// Commands run one after the other, in the order the test sent them.
let queue = Promise.resolve()
readline.createInterface({ input: process.stdin }).on('line', (line) => {
  if (!line.trim()) {
    return
  }
  let command
  try {
    command = JSON.parse(line)
  } catch (e) {
    log('invalid command:', line.slice(0, 200))

    return
  }
  queue = queue.then(async () => {
    const handler = handlers[command.cmd]
    if (!handler) {
      reply(command.id, { ok: false, error: `unknown command ${command.cmd}` })

      return
    }
    try {
      reply(command.id, { ok: true, ...(await handler(command)) })
    } catch (e) {
      if (state.recording) {
        state.recording.errors.push(`${command.cmd}: ${e.message}`)
      }
      log(`${command.cmd}:`, e.message)
      reply(command.id, { ok: false, error: e.message })
    }
  })
}).on('close', () => {
  queue.then(() => stop()).finally(() => process.exit(0))
})
