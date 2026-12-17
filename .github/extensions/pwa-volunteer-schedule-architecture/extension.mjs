import http from 'node:http';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createCanvas, joinSession } from '@github/copilot-sdk/extension';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const servers = new Map();
const declaration = JSON.parse(
  await fs.readFile(path.join(__dirname, 'extension.json'), 'utf8'),
);

async function serveIndex() {
  return fs.readFile(path.join(__dirname, 'index.html'), 'utf8');
}

const canvas = createCanvas({
  ...declaration.canvases[0],
  open: async ({ instanceId }) => {
    const existing = servers.get(instanceId);
    if (existing?.url) {
      return existing.url;
    }

    const html = await serveIndex();
    const server = http.createServer((request, response) => {
      if (request.url === '/' || request.url === '/index.html') {
        response.writeHead(200, {
          'content-type': 'text/html; charset=utf-8',
          'cache-control': 'no-store',
        });
        response.end(html);
        return;
      }
      response.writeHead(404, { 'content-type': 'text/plain; charset=utf-8' });
      response.end('Not found');
    });

    await new Promise((resolve, reject) => {
      server.once('error', reject);
      server.listen(0, '127.0.0.1', resolve);
    });

    const address = server.address();
    if (!address || typeof address === 'string') {
      server.close();
      throw new Error('Could not determine canvas server address');
    }

    const url = `http://127.0.0.1:${address.port}/`;
    servers.set(instanceId, { server, url });
    return url;
  },
  onClose: async ({ instanceId }) => {
    const live = servers.get(instanceId);
    if (!live) return;
    servers.delete(instanceId);
    await new Promise((resolve) => live.server.close(resolve));
  },
});

await joinSession({ canvases: [canvas] });
