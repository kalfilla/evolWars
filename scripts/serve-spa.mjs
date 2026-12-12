import { createReadStream, statSync } from 'node:fs';
import { createServer, request as httpRequest } from 'node:http';
import { request as httpsRequest } from 'node:https';
import { extname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(fileURLToPath(new URL('../dist/evolwars/browser', import.meta.url)));
const upstream = new URL(process.env.EVOLWARS_API_ORIGIN || 'http://127.0.0.1:8083');
if (!['http:', 'https:'].includes(upstream.protocol)) throw new Error('Origen API no válido.');
const index = resolve(root, 'index.html');
const contentRoot = resolve(process.env.EVOLWARS_CONTENT_DIR || fileURLToPath(new URL('../var/content', import.meta.url)));
if (!statSync(index).isFile()) throw new Error('Compila la SPA antes de servirla.');
const mime = {
  '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8', '.json': 'application/json; charset=utf-8',
  '.woff': 'font/woff', '.woff2': 'font/woff2',
  '.svg': 'image/svg+xml', '.gif': 'image/gif', '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.webp': 'image/webp',
};

createServer((req, res) => {
  let pathname;
  try {
    pathname = decodeURIComponent(new URL(req.url, 'http://localhost').pathname);
  } catch {
    res.writeHead(400).end();
    return;
  }
  if (pathname === '/api' || pathname.startsWith('/api/')) {
    const request = upstream.protocol === 'https:' ? httpsRequest : httpRequest;
    const proxy = request(upstream, {
      method: req.method, path: req.url, headers: { ...req.headers, host: upstream.host },
      timeout: 30000,
    }, response => {
      res.writeHead(response.statusCode, response.headers);
      response.pipe(res);
    });
    proxy.on('timeout', () => proxy.destroy());
    proxy.on('error', () => {
      if (res.headersSent) { res.destroy(); return; }
      res.writeHead(502, { 'Content-Type': 'application/json; charset=utf-8' })
        .end(JSON.stringify({ detail: 'La API de evolWars no está disponible.' }));
    });
    res.on('close', () => proxy.destroy());
    req.pipe(proxy);
    return;
  }

  if (pathname.startsWith('/content/')) {
    const file = resolve(contentRoot, '.' + pathname.slice('/content'.length));
    if (!file.startsWith(contentRoot + sep) || !statSync(file, { throwIfNoEntry: false })?.isFile()) {
      res.writeHead(404).end();
      return;
    }
    res.writeHead(200, { 'Content-Type': mime[extname(file)] ?? 'application/octet-stream',
      'Cache-Control': 'public, max-age=3600', 'X-Content-Type-Options': 'nosniff' });
    if (req.method === 'HEAD') res.end();
    else createReadStream(file).on('error', () => res.destroy()).pipe(res);
    return;
  }

  if (req.method !== 'GET' && req.method !== 'HEAD') {
    res.writeHead(405, { Allow: 'GET, HEAD' }).end();
    return;
  }
  let path = resolve(root, '.' + pathname);
  if (!path.startsWith(root + sep) && path !== root) {
    res.writeHead(404).end();
    return;
  }
  if (!statSync(path, { throwIfNoEntry: false })?.isFile()) {
    if (extname(pathname) || !req.headers.accept?.includes('text/html')) {
      res.writeHead(404).end();
      return;
    }
    path = index;
  }
  res.writeHead(200, {
    'Content-Type': mime[extname(path)] ?? 'application/octet-stream',
    'Cache-Control': 'no-cache',
    'X-Content-Type-Options': 'nosniff',
  });
  if (req.method === 'HEAD') res.end();
  else createReadStream(path).on('error', () => res.destroy()).pipe(res);
}).listen(Number(process.env.EVOLWARS_PORT || 8080), process.env.EVOLWARS_HOST || '0.0.0.0');
