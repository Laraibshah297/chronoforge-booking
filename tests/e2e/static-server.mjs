/**
 * Tiny static file server for the Vercel demo page (index.html + assets) used by demo/*.spec.js.
 * Usage: node static-server.mjs <port>
 */
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(fileURLToPath(new URL('../..', import.meta.url)));
const port = Number(process.argv[2] || 4243);
const types = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.png': 'image/png', '.json': 'application/json' };

createServer(async (req, res) => {
	let path = decodeURIComponent(new URL(req.url, 'http://x').pathname);
	if (path === '/') path = '/index.html';
	const file = normalize(join(root, path));
	if (!file.startsWith(root) || file.includes('node_modules')) {
		res.writeHead(403).end();
		return;
	}
	try {
		const body = await readFile(file);
		res.writeHead(200, { 'Content-Type': types[extname(file)] || 'application/octet-stream' }).end(body);
	} catch (e) {
		res.writeHead(404).end('Not found');
	}
}).listen(port, '127.0.0.1', () => console.log(`demo server on http://127.0.0.1:${port}`));
