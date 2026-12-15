/**
 * Local build step (the server has none). Produces assets/app.js + assets/app.css.
 * Run: npm install && npm run build
 */
import { build, context } from 'esbuild';

const opts = {
	entryPoints: { app: 'src/app.jsx', 'app.css': 'src/app.css' },
	outdir: 'assets',
	bundle: true,
	minify: true,
	target: 'es2018',
	jsx: 'automatic',
	define: { 'process.env.NODE_ENV': '"production"' },
	logLevel: 'info',
};

/* esbuild appends .css to named entries; strip the double extension. */
import { renameSync, existsSync } from 'node:fs';

if (process.argv.includes('--watch')) {
	const ctx = await context(opts);
	await ctx.watch();
} else {
	await build(opts);
	if (existsSync('assets/app.css.css')) renameSync('assets/app.css.css', 'assets/app.css');
}
