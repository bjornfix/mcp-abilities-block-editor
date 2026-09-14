/** Validate with installed Gutenberg scripts in an isolated local Chrome. Node 22+. */
import { readFileSync, realpathSync, mkdtempSync, mkdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, sep } from 'node:path';
import { spawn } from 'node:child_process';
import { once } from 'node:events';

const input = JSON.parse(readFileSync(0, 'utf8'));
const roots = input.roots.map(root => realpathSync(root) + sep);
const directory = mkdtempSync(join(tmpdir(), 'mcp-native-validation-'));
for (const part of ['config', 'cache', 'profile']) mkdirSync(join(directory, part), { mode: 0o700 });
const errors = [], requests = [], pending = new Map();
const documentUrl = input.document_url;
const registered = new Map(input.assets.filter(asset=>asset.path).map(asset=>[asset.url.split('?')[0],asset.path]));
let socket, browser, nextId = 0, sessionId, pageLoaded, current = 'browser-start';
let timedOut = false;

function localAsset(url) {
  const target = new URL(url); target.search = '';
  let path = registered.get(target.href);
  if (!path) {
    for (const location of input.locations) {
      if (!target.href.startsWith(location.url)) continue;
      const relative = decodeURIComponent(target.href.slice(location.url.length));
      if (!/\.(?:js|json|css|wasm|gif|png|jpe?g|svg|webp|ico|woff2?)$/.test(relative)) continue;
      try { path = realpathSync(join(location.path,relative)); } catch { continue; }
      if (!path.startsWith(realpathSync(location.path)+sep)) throw new Error('Native asset escaped its installed directory.');
      break;
    }
  }
  if (!path) return null;
  path = realpathSync(path);
  if (!roots.some(root=>path.startsWith(root))) throw new Error('Native asset is outside the installed WordPress directories.');
  const extension=path.split('.').at(-1);
  const types={js:'text/javascript',css:'text/css',json:'application/json',wasm:'application/wasm',gif:'image/gif',png:'image/png',jpg:'image/jpeg',jpeg:'image/jpeg',svg:'image/svg+xml',webp:'image/webp',ico:'image/x-icon',woff:'font/woff',woff2:'font/woff2'};
  return {body:readFileSync(path).toString('base64'),type:types[extension]};
}

function send(method, params = {}, session = sessionId) {
  return new Promise((resolve, reject) => {
    if (socket?.readyState !== WebSocket.OPEN) return reject(new Error('Native editor connection is unavailable.'));
    const id = ++nextId;
    pending.set(id, { resolve, reject });
    socket.send(JSON.stringify({ id, method, params, ...(session ? { sessionId: session } : {}) }));
  });
}
async function evaluate(expression) {
  const value = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
  if (value.exceptionDetails) throw new Error(value.exceptionDetails.exception?.description || value.exceptionDetails.text);
  return value.result?.value;
}
const controller = new AbortController();
function stopValidation() {
  controller.abort();
  timedOut = true;
  for (const job of pending.values()) job.reject(new Error('Native validation exceeded 40 seconds.'));
  pending.clear();
  if (socket?.readyState === WebSocket.OPEN) void send('Browser.close', {}, null).catch(() => {});
}
const deadline = setTimeout(stopValidation, 40000);
process.once('SIGTERM', stopValidation);

try {
  browser = spawn(input.chrome, [
    '--headless', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1',
    '--no-first-run', '--no-default-browser-check', '--disable-background-networking',
    '--disable-component-update', '--disable-sync', '--disable-extensions',
    '--disable-breakpad', '--disable-crash-reporter',
    '--user-data-dir=' + join(directory, 'profile'), 'about:blank',
  ], {
    stdio: ['ignore', 'ignore', 'pipe'],
    env: { PATH: process.env.PATH, LANG: 'C.UTF-8', XDG_CONFIG_HOME: join(directory, 'config'), XDG_CACHE_HOME: join(directory, 'cache') },
  });
  const endpoint = await new Promise((resolve, reject) => {
    let stderr = '';
    browser.once('error', reject);
    browser.once('exit', code => reject(new Error('Isolated Chrome exited before validation: ' + code)));
    browser.stderr.on('data', chunk => {
      stderr = (stderr + chunk.toString()).slice(-4000);
      const match = stderr.match(/DevTools listening on (ws:\/\/127\.0\.0\.1:\d+\/devtools\/browser\/[^\s]+)/);
      if (match) resolve(match[1]);
    });
    const timeout = setTimeout(() => reject(new Error('Isolated Chrome did not start within 10 seconds.')), 10000);
    timeout.unref();
  });
  socket = new WebSocket(endpoint);
  await once(socket, 'open', { signal: controller.signal });
  socket.addEventListener('close', () => {
    for (const job of pending.values()) job.reject(new Error('Native editor connection closed.'));
    pending.clear();
  });
  socket.addEventListener('message', event => {
    const message = JSON.parse(event.data);
    if (message.id) {
      const job = pending.get(message.id);
      pending.delete(message.id);
      if (message.error) job?.reject(new Error(message.error.message)); else job?.resolve(message.result);
    } else if (message.method === 'Page.loadEventFired') {
      pageLoaded?.();
    } else if (message.method === 'Runtime.exceptionThrown') {
      const detail = message.params.exceptionDetails;
      errors.push({ script: current, message: (detail.exception?.description || detail.text).slice(0,1500) });
    } else if (message.method === 'Fetch.requestPaused') {
      const { requestId, request } = message.params;
      if (request.url === documentUrl) {
        void send('Fetch.fulfillRequest', { requestId, responseCode: 200,
          responseHeaders: [{ name: 'Content-Type', value: 'text/html' }],
          body: Buffer.from('<!doctype html><html><head><link rel="icon" href="data:,"></head><body></body></html>').toString('base64') }).catch(error => errors.push({message:error.message}));
      } else {
        try {
          const asset = request.method==='GET' ? localAsset(request.url) : null;
          if (asset) {
            void send('Fetch.fulfillRequest',{requestId,responseCode:200,responseHeaders:[{name:'Content-Type',value:asset.type}],body:asset.body}).catch(error=>errors.push({message:error.message}));
            return;
          }
        } catch (error) { errors.push({message:error.message}); }
        const url = new URL(request.url);
        requests.push({ method: request.method, path: url.pathname });
        void send('Fetch.failRequest', { requestId, errorReason: 'BlockedByClient' }).catch(error => errors.push({message:error.message}));
      }
    }
  });
  const target = await send('Target.createTarget', { url: 'about:blank' }, null);
  const attached = await send('Target.attachToTarget', { targetId: target.targetId, flatten: true }, null);
  sessionId = attached.sessionId;
  await send('Runtime.enable');
  await send('Page.enable');
  await send('Fetch.enable', { patterns: [{ urlPattern: '*' }] });
  const loaded = new Promise(resolve => { pageLoaded = resolve; });
  await send('Page.navigate', { url: documentUrl });
  await Promise.race([loaded,new Promise((_,reject)=>{const t=setTimeout(()=>reject(new Error('Native editor document did not load.')),10000);t.unref();})]);
  for (const asset of input.assets) {
    if (timedOut) throw new Error('Native validation timed out.');
    current = asset.handle;
    const codes = [asset.data, asset.translations || '', ...(asset.before || [])];
    for (const code of codes) {
      if (code) await evaluate(`(()=>{const script=document.createElement('script');script.textContent=${JSON.stringify(code + '\n//# sourceURL=' + asset.handle + '-before.js')};document.head.appendChild(script);script.remove();})()`);
    }
    if (asset.path) {
      const path = realpathSync(asset.path);
      if (!roots.some(root => path.startsWith(root))) throw new Error('Editor script is outside the installed WordPress directories.');
      await evaluate(`new Promise((resolve,reject)=>{const script=document.createElement('script');script.src=${JSON.stringify(asset.url)};script.onload=resolve;script.onerror=()=>reject(new Error('Installed script could not be loaded.'));document.head.appendChild(script);})`);
    }
    for (const code of asset.after || []) {
      if (code) await evaluate(`(()=>{const script=document.createElement('script');script.textContent=${JSON.stringify(code + '\n//# sourceURL=' + asset.handle + '-after.js')};document.head.appendChild(script);script.remove();})()`);
    }
    if (asset.handle === 'wp-blocks') await evaluate(`wp.blocks.unstable__bootstrapServerSideBlockDefinitions(${JSON.stringify(input.blocks)})`);
    if (errors.length) throw new Error('Installed editor script initialization failed.');
  }
  current = 'native-parse';
  const result = await evaluate(`(${function(content) {
    if (!wp.blocks.getBlockType('core/paragraph')) wp.blockLibrary.registerCoreBlocks();
    const issues = [], unknown = [];
    function inspectRaw(blocks, path = []) {
      blocks.forEach((block, i) => {
        const here = [...path,i];
        if (block.blockName && !wp.blocks.getBlockType(block.blockName)) unknown.push({path:here,name:block.blockName});
        inspectRaw(block.innerBlocks || [], here);
      });
    }
    inspectRaw(wp.blockSerializationDefaultParser.parse(content));
    let count = 0;
    function walk(blocks, path = []) {
      blocks.forEach((block, i) => {
        const here = [...path,i]; count++;
        if (!block.isValid) issues.push({path:here,name:block.name,
          errors:(block.validationIssues || []).slice(0,1).map(issue => ({args:issue.args.filter(value => typeof value==='string').map(value=>value.slice(0,1500))}))});
        walk(block.innerBlocks || [], here);
      });
    }
    walk(wp.blocks.parse(content));
    return {count,issues:issues.slice(0,100),issue_count:issues.length,unknown:unknown.slice(0,100),unknown_count:unknown.length,registered_count:wp.blocks.getBlockTypes().length};
  }} )(${JSON.stringify(input.content)})`);
  console.log(JSON.stringify({...result,errors,requests,valid:!timedOut&&result.issue_count===0&&result.unknown_count===0&&errors.length===0&&requests.length===0}));
} catch (error) {
  console.log(JSON.stringify({valid:false,script:current,error:String(error.message),errors,requests}));
  process.exitCode = 1;
} finally {
  clearTimeout(deadline);
  if (socket?.readyState === WebSocket.OPEN) {
    await Promise.race([send('Browser.close',{},null).catch(()=>{}),new Promise(resolve=>setTimeout(resolve,2000))]);
    socket.close();
  }
  if (browser && browser.exitCode === null) await Promise.race([once(browser,'exit'),new Promise(resolve=>setTimeout(resolve,2000))]);
  if (!browser || browser.exitCode !== null) rmSync(directory,{recursive:true,force:true});
  else { browser.stderr.destroy();browser.unref(); }
}
