/** Local process host for the bundled native Gutenberg validator. */
import { createServer } from 'node:http';
import { realpathSync, existsSync } from 'node:fs';
import { dirname, join, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawn } from 'node:child_process';

if (!process.argv[2]) throw new Error('Pass the WordPress directory or its shared parent.');
const siteRoot = realpathSync(process.argv[2]);
const port = Number(process.argv[3] || 8766);
if (!Number.isInteger(port) || port < 1 || port > 65535) throw new Error('A valid local port is required.');
const runtime = dirname(fileURLToPath(import.meta.url));
let active = 0;

function worker(command, args, input, env, timeout) {
  return new Promise((resolve, reject) => {
    const child = spawn(command, args, { env, stdio: ['pipe', 'pipe', 'ignore'], timeout });
    const chunks = []; let size = 0, overflow = false;
    child.once('error', () => reject(new Error('Native validation worker could not start.')));
    child.stdin.on('error', () => {});
    child.stdout.on('data', chunk => {
      size += chunk.length;
      if (size > 32 * 1024 * 1024) { overflow = true; child.kill('SIGTERM'); }
      else chunks.push(chunk);
    });
    child.once('close', code => {
      if (overflow || code !== 0) return reject(new Error('Native validation worker did not complete.'));
      try { resolve(JSON.parse(Buffer.concat(chunks).toString('utf8'))); }
      catch { reject(new Error('Native validation worker returned an incomplete response.')); }
    });
    child.stdin.end(input);
  });
}

const server = createServer(async (request, response) => {
  const reply = (status, value) => {
    response.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
    response.end(JSON.stringify(value));
  };
  if (request.method !== 'POST' || request.url !== '/validate') return reply(404, { error: 'Unknown operation.' });
  const signature = request.headers['x-mcp-validation-signature'];
  if (typeof signature !== 'string' || !/^[a-f0-9]{64}$/.test(signature)) return reply(401, { error: 'A signed WordPress request is required.' });
  if (active >= 2) return reply(503, { error: 'Native validation is busy.' });
  active++;
  try {
    const chunks = []; let size = 0;
    for await (const chunk of request) {
      size += chunk.length;
      if (size > 16 * 1024 * 1024) throw new Error('Native validation request is too large.');
      chunks.push(chunk);
    }
    const body = Buffer.concat(chunks).toString('utf8');
    const input = JSON.parse(body);
    if (input.protocol !== 1 || typeof input.root !== 'string' || typeof input.content !== 'string' || !Number.isInteger(input.user_id) || input.user_id < 0 || !['page', 'post'].includes(input.post_type)) throw new Error('Native validation input is incomplete.');
    const root = realpathSync(input.root);
    if ((root !== siteRoot && !root.startsWith(siteRoot + sep)) || !existsSync(join(root, 'wp-load.php'))) throw new Error('WordPress is outside the configured site directory.');
    // WordPress verifies this exact body with its existing auth salt before
    // the worker establishes the writer. No separate credential store is used.
    const prepared = await worker(process.env.MCP_GUTENBERG_PHP_BINARY || 'php', [
      '-r', 'define("ABSPATH", getenv("MCP_NATIVE_WORDPRESS_ROOT") . "/"); require getenv("MCP_NATIVE_PREPARE");',
    ], JSON.stringify({ body, signature }), {
      ...process.env, MCP_NATIVE_WORDPRESS_ROOT: root, MCP_NATIVE_PREPARE: join(runtime, 'prepare.php'),
    }, 90000);
    if (prepared.success !== true || !prepared.input) throw new Error('WordPress could not prepare authenticated native editor validation.');
    const validation = await worker(process.execPath, [join(runtime, 'validate.mjs')], JSON.stringify(prepared.input), {
      PATH: process.env.PATH, LANG: 'C.UTF-8',
    }, 50000);
    if (typeof validation.valid !== 'boolean') throw new Error('Native validation did not return a result.');
    reply(200, { protocol: 1, validation });
  } catch {
    reply(503, { error: 'Native validation could not complete.' });
  } finally { active--; }
});
server.requestTimeout = 150000;
server.headersTimeout = 10000;
server.listen(port, '127.0.0.1', () => process.stdout.write('Native Gutenberg validator listening on local port ' + port + '.\n'));

for (const signal of ['SIGTERM', 'SIGINT']) process.once(signal, () => server.close());
