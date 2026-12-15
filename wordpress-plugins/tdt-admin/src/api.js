/**
 * REST client. Every GET is cache-busted: LiteSpeed on this host caches
 * authenticated REST GETs even with no-store (handoff gotcha 5/35).
 */
const cfg = window.TDTA || {};

export async function api(path, opts = {}) {
	const method = opts.method || 'GET';
	let url = cfg.rest + path;
	if (method === 'GET') {
		url += (path.includes('?') ? '&' : '?') + 'cb=' + Date.now();
	}
	const res = await fetch(url, {
		method,
		credentials: 'same-origin',
		headers: {
			'X-WP-Nonce': cfg.nonce,
			'Content-Type': 'application/json',
		},
		body: opts.body ? JSON.stringify(opts.body) : undefined,
	});
	if (!res.ok) {
		let detail = res.status + ' ' + res.statusText;
		try {
			const j = await res.json();
			if (j && j.message) detail = j.message;
		} catch (e) { /* not JSON */ }
		throw new Error(detail);
	}
	return res.json();
}

export function debounce(fn, ms) {
	let t;
	return (...args) => {
		clearTimeout(t);
		t = setTimeout(() => fn(...args), ms);
	};
}

/* Toast bus — tiny, no context needed. */
const listeners = new Set();
let nextId = 1;
export function toast(message, opts = {}) {
	const item = { id: nextId++, message, tone: opts.tone || 'info', action: opts.action || null };
	listeners.forEach((fn) => fn(item));
	return item.id;
}
export function onToast(fn) {
	listeners.add(fn);
	return () => listeners.delete(fn);
}

export const config = cfg;
