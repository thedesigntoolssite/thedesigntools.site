/**
 * TDT Admin — React entry (Phase 2: Home, Advanced, navigation, command palette).
 * Screens 3–7 are registered placeholders; their Phase 3–5 content plugs in
 * at the same slots without changing the shell.
 */
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { api, config, debounce, toast } from './api.js';
import { Badge, Button, Card, Chip, EmptyState, Icon, Modal, Skeleton, Sparkline, StatusDot, Toasts } from './components.jsx';
import Pipeline from './pipeline.jsx';

const cfg = config;
const current = cfg.screen || 'tdt-admin';

/* ------------------------------------------------------------ shell ---- */

function TopBar({ onPalette, theme, onTheme }) {
	return (
		<div className="tdta-topbar">
			<div className="tdta-topbar__inside">
				<div className="tdta-topbar__brand"><span className="tdta-mark">T</span><span>The Design Tools</span></div>
				<button className="tdta-searchtrigger" onClick={onPalette} aria-label="Open search and command palette">
					<Icon name="search" size={17} /><span>Search tools or jump to a screen</span><kbd>⌘ K</kbd>
				</button>
				<button className="tdta-iconbtn" onClick={onTheme} aria-label={theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'} title="Toggle light / dark mode">
					<Icon name={theme === 'dark' ? 'sun' : 'moon'} />
				</button>
			</div>
		</div>
	);
}

function Title({ eyebrow, title, children }) {
	return (
		<header className="tdta-title">
			{eyebrow && <p className="tdta-eyebrow">{eyebrow}</p>}
			<div className="tdta-title__row"><h1>{title}</h1><div className="tdta-title__actions">{children}</div></div>
		</header>
	);
}

/* ----------------------------------------------- command palette ------- */

function CommandPalette({ onClose, theme, onTheme }) {
	const [q, setQ] = useState('');
	const [tools, setTools] = useState([]);
	const [screens, setScreens] = useState([]);
	const [busy, setBusy] = useState(false);
	const inputRef = useRef(null);

	useEffect(() => {
		inputRef.current?.focus();
		let alive = true;
		api('screens').then((r) => { if (alive) setScreens(r.groups.flatMap((g) => g.items)); }).catch(() => {});
		return () => { alive = false; };
	}, []);

	useEffect(() => {
		if (!q.trim()) { setTools([]); return; }
		setBusy(true);
		const run = debounce((value) => {
			api('search?s=' + encodeURIComponent(value)).then((r) => setTools(r.tools || [])).catch(() => setTools([])).finally(() => setBusy(false));
		}, 180);
		run(q.trim());
	}, [q]);

	const all = useMemo(() => {
		const t = tools.map((x) => ({ id: 't' + x.id, group: 'Tools', label: x.title, hint: x.status, url: x.edit || x.view, icon: 'edit' }));
		const s = screens.filter((x) => !q || (x.label + ' ' + x.keys + ' ' + x.hint).toLowerCase().includes(q.toLowerCase())).slice(0, 8)
			.map((x, i) => ({ id: 's' + i, group: 'Go to', label: x.label, hint: x.hint, url: x.url, icon: 'arrow' }));
		const actions = [
			{ id: 'a1', group: 'Actions', label: 'Add a tool', hint: 'New listing', url: cfg.newToolUrl, icon: 'plus' },
			{ id: 'a2', group: 'Actions', label: theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode', hint: 'Appearance', run: onTheme, icon: 'moon' },
			{ id: 'a3', group: 'Actions', label: 'Open classic WordPress menu', hint: 'Full wp-admin', url: cfg.modeUrl, icon: 'back' },
		].filter((x) => !q || x.label.toLowerCase().includes(q.toLowerCase()));
		return [...t, ...s, ...actions];
	}, [tools, screens, q, theme, onTheme]);

	const go = (item) => { if (item.run) item.run(); else if (item.url) window.location.href = item.url; onClose(); };

	return (
		<Modal title="Search or jump" onClose={onClose} labelledBy="tdta-palette-title">
			<div className="tdta-palette">
				<div className="tdta-palette__search"><Icon name="search" />
					<input ref={inputRef} value={q} onChange={(e) => setQ(e.target.value)} placeholder="Type a tool name, a screen, or an action…" aria-label="Search tools, screens and actions" />
					{busy && <span className="tdta-palette__busy">Searching…</span>}
				</div>
				<div className="tdta-palette__results">
					{!all.length && <EmptyState icon="search" title={q ? 'Nothing found' : 'Start typing'}>{q ? 'Try a shorter name or a screen like “Health”.' : 'Find a tool, jump to a screen, or run an action.'}</EmptyState>}
					{all.map((item, i) => (
						<button key={item.id} className={`tdta-palette__row ${i === 0 ? 'is-first' : ''}`} onClick={() => go(item)}>
							<Icon name={item.icon} size={16} />
							<span className="tdta-palette__label">{item.label}</span>
							<span className="tdta-palette__group">{item.group}</span>
							{item.hint && <span className="tdta-palette__hint">{item.hint}</span>}
						</button>
					))}
				</div>
			</div>
		</Modal>
	);
}

/* ------------------------------------------------------------- home ---- */

function Stat({ value, label, tone, onClick, footnote }) {
	const inner = <><strong>{value}</strong><span>{label}</span>{footnote && <small>{footnote}</small>}</>;
	return onClick
		? <button className={`tdta-stat tdta-stat--${tone || 'neutral'}`} onClick={onClick}>{inner}</button>
		: <div className={`tdta-stat tdta-stat--${tone || 'neutral'}`}>{inner}</div>;
}

function Home({ data, loading, error, reload }) {
	if (error) {
		return <><Title eyebrow="Command center" title="Home" /><Card><EmptyState icon="alert" title="Could not load your dashboard" action={<Button variant="primary" onClick={reload}>Try again</Button>}>{error}</EmptyState></Card></>;
	}
	if (loading || !data) return <><Title eyebrow="Command center" title="Home" /><Skeleton rows={7} /></>;

	const c = data.counts;
	const broken = data.links && data.links.available ? data.links.broken + data.links.parked : null;
	const hour = new Date().getHours();
	const greet = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';

	return (
		<>
			<Title eyebrow="Command center" title={`${greet}, ${cfg.user.name.split(' ')[0]}`}>
				<Button icon="wrench" onClick={() => window.location.href = cfg.modeUrl} title="Switch to the classic WordPress menu">Classic menu</Button>
			</Title>

			<div className="tdta-stats">
				<Stat value={c.total} label="Tools in the directory" tone="accent" onClick={() => { window.location.href = cfg.screens['tdt-tools']?.url || cfg.adminUrl; }} />
				<Stat value={c.published} label="Published" tone="live" />
				<Stat value={c.drafts} label="Drafts" tone="draft" onClick={() => { window.location.href = cfg.screens['tdt-tools']?.url || cfg.adminUrl; }} />
				<Stat value={data.submissions_pending} label="Pending submissions" tone="pending" onClick={() => { window.location.href = cfg.screens['tdt-submissions']?.url || cfg.adminUrl; }} />
				<Stat value={broken === null ? '—' : broken} label="Broken / parked links" tone="broken" footnote={broken === null ? 'Link Health is off' : undefined} onClick={() => { window.location.href = cfg.screens['tdt-health']?.url || cfg.adminUrl; }} />
				<Stat value={c.added_week} label="Added this week" tone="accent" />
			</div>

			<div className="tdta-home__primary">
				<Button variant="primary" icon="plus" size="lg" onClick={() => { window.location.href = cfg.newToolUrl; }} shortcut="N">Add a tool</Button>
				<p>Paste a URL and the form fills itself in. About 30 seconds.</p>
			</div>

			<div className="tdta-home__cols">
				<Card className="tdta-home__attention">
					<div className="tdta-card__head"><h2>Needs attention</h2>{data.attention.length > 0 && <Badge tone="pending">{data.attention.length} things</Badge>}</div>
					{!data.attention.length ? (
						<EmptyState icon="check" title="All clear">Nothing needs your attention right now. Nice work.</EmptyState>
					) : data.attention.map((a) => (
						<div className="tdta-attention__row" key={a.key}>
							<div className="tdta-attention__count">{a.count}</div>
							<div className="tdta-attention__text">{a.label}</div>
							<Button size="sm" onClick={() => { window.location.href = a.url; }}>{a.cta}<Icon name="arrow" size={14} /></Button>
						</div>
					))}
				</Card>

				<Card className="tdta-home__recent">
					<div className="tdta-card__head"><h2>Recently edited</h2><button className="tdta-link" onClick={() => { window.location.href = cfg.screens['tdt-tools']?.url || cfg.adminUrl; }}>All tools <Icon name="arrow" size={14} /></button></div>
					{!data.recent.length ? <EmptyState icon="edit" title="No tools yet">Add your first tool with the button above.</EmptyState> : data.recent.map((t) => (
						<div className="tdta-recent__row" key={t.id}>
							<div className="tdta-recent__main">
								<button className="tdta-link tdta-link--title" onClick={() => { window.location.href = t.edit; }}>{t.title}</button>
								<div className="tdta-recent__meta"><StatusDot status={t.status} />{t.category && <Chip>{t.category}</Chip>}<span>{t.edited}</span></div>
							</div>
							<div className="tdta-recent__actions">
								<a href={t.edit} className="tdta-iconbtn" aria-label={'Edit ' + t.title} title="Edit"><Icon name="edit" size={16} /></a>
								{t.view && <a href={t.view} className="tdta-iconbtn" target="_blank" rel="noopener noreferrer" aria-label={'Open ' + t.title + ' live'} title="Open live page"><Icon name="external" size={16} /></a>}
							</div>
						</div>
					))}
				</Card>
			</div>

			<Card className="tdta-home__growth">
				<div className="tdta-card__head"><h2>Growth · last 30 days</h2><Badge tone="live">+{data.growth.added} tools</Badge></div>
				<Sparkline series={data.growth.series} />
			</Card>
		</>
	);
}

/* --------------------------------------------------------- advanced ---- */

function Advanced({ groups, loading, error }) {
	return (
		<>
			<Title eyebrow="Everything else" title="Advanced">
				<Button icon="back" onClick={() => { window.location.href = cfg.modeUrl; }}>Show every WordPress menu</Button>
			</Title>
			<p className="tdta-intro">Your six main screens stay out of the way. Everything you already use — customers, email, growth, settings — is here, and ⌘K jumps to any of it.</p>
			{error && <Card><EmptyState icon="alert" title="Could not load the screen list">{error}</EmptyState></Card>}
			{loading && <Skeleton rows={6} />}
			{groups && groups.map((g) => (
				<Card key={g.label} className="tdta-advanced__group">
					<div className="tdta-card__head"><h2>{g.label}</h2><Badge>{g.items.length}</Badge></div>
					<div className="tdta-advanced__grid">
						{g.items.map((it, i) => (
							<a href={it.url} key={i} className="tdta-advanced__item">
								<span className="tdta-advanced__label">{it.label}</span>
								{it.hint && <span className="tdta-advanced__hint">{it.hint}</span>}
								<Icon name="arrow" size={15} />
							</a>
						))}
					</div>
				</Card>
			))}
		</>
	);
}

/* ------------------------------------------------------ suggestions ---- */

/* Lead-gen queue from /suggest-tool/ (separate from paid Submissions).
   Approve sends the paid-listing email only — nothing is published here. */
function Suggestions() {
	const [tab, setTab] = useState('pending');
	const [data, setData] = useState(null);
	const [loading, setLoading] = useState(true);
	const [error, setError] = useState('');
	const [busyId, setBusyId] = useState(0);
	const [busyRun, setBusyRun] = useState(false);

	const load = useCallback(() => {
		setLoading(true); setError('');
		api('suggestions?state=' + encodeURIComponent(tab))
			.then(setData)
			.catch((e) => setError(e.message))
			.finally(() => setLoading(false));
	}, [tab]);

	useEffect(() => { load(); }, [load]);

	const act = async (item, kind) => {
		if (kind === 'approve' && !window.confirm(`Approve “${item.name}”? They get the paid-listing email (${'instant publish'}). No listing is created.`)) return;
		if (kind === 'reject' && !window.confirm(`Reject “${item.name}”? They get the polite reason email. This cannot be undone.`)) return;
		setBusyId(item.id);
		try {
			if (kind === 'ai-check') {
				const r = await api('suggestions/ai-check', { method: 'POST', body: { id: item.id } });
				if (r.action === 'error') toast(r.reason || 'AI check failed', { tone: 'error' });
				else toast(`AI: ${r.score}/100 · fit ${r.fit} · recommends ${r.advice}`);
			} else {
				const r = await api('suggestions/decide', { method: 'POST', body: { id: item.id, decision: kind } });
				if (!r.ok) toast(r.message || 'Could not decide', { tone: 'error' });
				else toast(r.message || 'Done');
			}
			load();
		} catch (e) {
			toast(e.message, { tone: 'error' });
		} finally {
			setBusyId(0);
		}
	};

	const runAll = async (dry) => {
		if (!window.confirm(dry
			? 'Dry-run: score pending suggestions and email the would-be decisions to the test address only. Nothing is decided.'
			: 'AI-review pending suggestions now and DECIDE them? Approvals get the paid-form email, rejections the reason email.')) return;
		setBusyRun(true);
		try {
			const r = await api('suggestions/run', { method: 'POST', body: { dry_run: dry } });
			toast(`${r.reviewed} reviewed · ${r.approved} approved · ${r.rejected} rejected${r.error ? ` · ${r.error} errors` : ''}${dry ? ' (dry run)' : ''}`, { tone: r.error ? 'error' : 'info' });
			load();
		} catch (e) {
			toast(e.message, { tone: 'error' });
		} finally {
			setBusyRun(false);
		}
	};

	const counts = data?.counts || {};
	const st = data?.status || {};
	const tabs = [
		{ key: 'pending', label: 'Pending' },
		{ key: 'approved', label: 'Approved' },
		{ key: 'rejected', label: 'Rejected' },
		{ key: '', label: 'All' },
	];

	return (
		<>
			<Title eyebrow="Lead queue" title="Tool suggestions">
				<Button icon="spark" onClick={() => runAll(true)} disabled={busyRun}>Dry-run test</Button>
				<Button variant="primary" icon="check" onClick={() => runAll(false)} disabled={busyRun}>AI review pending now</Button>
				{st.classic_url && <Button icon="external" onClick={() => { window.location.href = st.classic_url; }}>Classic queue</Button>}
			</Title>
			<p className="tdta-intro">
				Free suggestions from <code>/suggest-tool/</code> and agents. Approve ⇒ the maker gets the paid instant-listing email (never auto-published). Reject ⇒ polite reason email.
				{st.test_email ? <> <strong>Test routing is ON</strong> — decision mail goes to {st.test_email}.</> : null}
				{st.cron_next ? <> Next 5-day auto-review: {st.cron_next} (approve at {st.approve_score}+ with fit).</> : null}
				{st.ai_on === false ? <> <strong>AI connection is off</strong> — manual buttons still work.</> : null}
			</p>

			<div className="tdta-sg__tabs" role="tablist" aria-label="Suggestion status">
				{tabs.map((t) => (
					<button key={t.key || 'all'} role="tab" aria-selected={tab === t.key} className={`tdta-sg__tab ${tab === t.key ? 'is-active' : ''}`} onClick={() => setTab(t.key)}>
						{t.label}{t.key && counts[t.key] !== undefined ? ` (${counts[t.key]})` : ''}
					</button>
				))}
			</div>

			{error && <Card><EmptyState icon="alert" title="Suggestions are not available">{error}</EmptyState></Card>}
			{loading && <Skeleton rows={5} />}
			{!loading && data && !error && (
				<Card>
					{!data.items.length ? (
						<EmptyState icon="megaphone" title={tab === 'pending' ? 'No pending suggestions' : 'Nothing here'}>{tab === 'pending' ? 'New suggestions from /suggest-tool/ land here — or get swept by the 5-day AI review.' : 'Try another tab.'}</EmptyState>
					) : data.items.map((item) => {
						const host = (() => { try { return new URL(item.url).host; } catch { return item.url || ''; } })();
						const busy = busyId === item.id;
						return (
							<div className="tdta-sg__row" key={item.id}>
								<div className="tdta-sg__main">
									<button className="tdta-link tdta-link--title" onClick={() => { window.location.href = item.edit; }}>{item.name}</button>
									<p className="tdta-sg__desc">{item.desc}</p>
									<div className="tdta-recent__meta">
										{host && <a href={item.url} target="_blank" rel="noopener noreferrer">{host}</a>}
										<span>{item.email}</span>
										{item.category && <Chip>{item.category}</Chip>}
										{item.source && <Chip>{item.source === 'agent-rest' ? 'agent' : 'form'}</Chip>}
										{item.ai?.score > 0 && <Badge tone={item.ai.fit === 'no' || item.ai.score < 40 ? 'broken' : (item.ai.score >= 60 ? 'live' : 'draft')}>{item.ai.score}/100 · fit {item.ai.fit} · {item.ai.advice}</Badge>}
										{item.dupes && <Badge tone="draft">possible duplicate</Badge>}
										<span>{item.date}</span>
									</div>
									{item.ai?.reason && <p className="tdta-sg__reason">{item.ai.reason}</p>}
								</div>
								{item.state === 'pending' && (
									<div className="tdta-sg__actions">
										<Button size="sm" icon="spark" disabled={busy} onClick={() => act(item, 'ai-check')}>AI check</Button>
										<Button size="sm" variant="primary" icon="check" disabled={busy} onClick={() => act(item, 'approve')}>Approve</Button>
										<Button size="sm" icon="close" disabled={busy} onClick={() => act(item, 'reject')}>Reject</Button>
									</div>
								)}
								{item.state !== 'pending' && <Badge tone={item.state === 'approved' ? 'live' : 'broken'}>{item.state}</Badge>}
							</div>
						);
					})}
				</Card>
			)}
		</>
	);
}

/* ------------------------------------------------------ placeholders --- */

const phaseCopy = {
	'tdt-tools': { phase: 3, title: 'Tools library', desc: 'Visual grid, instant search, filters, inline edit and bulk actions.', icon: 'search' },
	'tdt-categories': { phase: 4, title: 'Categories & tags', desc: 'Drag to reorder, rename inline, merge duplicates.', icon: 'category' },
	'tdt-submissions': { phase: 4, title: 'Submissions inbox', desc: 'A board of new, reviewing, approved and rejected submissions.', icon: 'inbox' },
	'tdt-health': { phase: 5, title: 'Health & quality', desc: 'Broken links, duplicates, missing info and SEO completeness.', icon: 'wrench' },
	'tdt-settings': { phase: 5, title: 'Settings', desc: 'Plain-language switches, tabs, and a CSV export.', icon: 'wrench' },
};

function Placeholder({ slug }) {
	const info = phaseCopy[slug] || { phase: 9, title: 'Coming soon', desc: '', icon: 'spark' };
	const classic = cfg.classic[slug];
	return (
		<>
			<Title eyebrow="TDT Admin" title={info.title} />
			<Card>
				<EmptyState icon={info.icon} title={`Arriving in Phase ${info.phase}`}>
					{info.desc}
				</EmptyState>
				<div className="tdta-placeholder__foot">
					<Button onClick={() => { window.location.href = classic; }} icon="external">Open the classic screen for now</Button>
				</div>
			</Card>
		</>
	);
}

/* ------------------------------------------------------------ entry ---- */

function App() {
	const [theme, setTheme] = useState(cfg.theme === 'dark' ? 'dark' : 'light');
	const [palette, setPalette] = useState(false);
	const [data, setData] = useState(null);
	const [homeLoading, setHomeLoading] = useState(current === 'tdt-admin');
	const [homeError, setHomeError] = useState('');
	const [groups, setGroups] = useState(null);
	const [advLoading, setAdvLoading] = useState(current === 'tdt-advanced');
	const [advError, setAdvError] = useState('');

	const loadHome = useCallback(() => {
		setHomeLoading(true); setHomeError('');
		api('home').then(setData).catch((e) => setHomeError(e.message)).finally(() => setHomeLoading(false));
	}, []);
	const loadAdvanced = useCallback(() => {
		setAdvLoading(true); setAdvError('');
		api('screens').then((r) => setGroups(r.groups)).catch((e) => setAdvError(e.message)).finally(() => setAdvLoading(false));
	}, []);

	useEffect(() => { if (current === 'tdt-admin') loadHome(); }, [loadHome]);
	useEffect(() => { if (current === 'tdt-advanced') loadAdvanced(); }, [loadAdvanced]);

	const toggleTheme = useCallback(() => {
		setTheme((t) => {
			const next = t === 'dark' ? 'light' : 'dark';
			document.documentElement.classList.toggle('tdta-dark', next === 'dark');
			api('prefs', { method: 'POST', body: { theme: next } }).catch(() => {});
			toast(next === 'dark' ? 'Dark mode on' : 'Light mode on');
			return next;
		});
	}, []);

	useEffect(() => {
		document.documentElement.classList.toggle('tdta-dark', theme === 'dark');
	}, [theme]);

	useEffect(() => {
		const key = (e) => {
			const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);
			if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); setPalette((v) => !v); }
			if (!typing && !palette && e.key === '/') { e.preventDefault(); setPalette(true); }
			if (!typing && !palette && e.key.toLowerCase() === 'n' && current === 'tdt-admin') { e.preventDefault(); window.location.href = cfg.newToolUrl; }
		};
		document.addEventListener('keydown', key);
		return () => document.removeEventListener('keydown', key);
	}, [palette]);

	let content;
	if (current === 'tdt-admin') content = <Home data={data} loading={homeLoading} error={homeError} reload={loadHome} />;
	else if (current === 'tdt-suggestions') content = <Suggestions />;
	else if (current === 'tdt-pipeline') content = <Pipeline />;
	else if (current === 'tdt-advanced') content = <Advanced groups={groups} loading={advLoading} error={advError} />;
	else content = <Placeholder slug={current} />;

	return (
		<>
			<TopBar onPalette={() => setPalette(true)} theme={theme} onTheme={toggleTheme} />
			<main className="tdta-main" id="tdta-main">{content}</main>
			{palette && <CommandPalette onClose={() => setPalette(false)} theme={theme} onTheme={toggleTheme} />}
			<Toasts />
		</>
	);
}

const root = document.getElementById('tdta-root');
if (root) {
	root.classList.add('tdta-app');
	root.innerHTML = '';
	createRoot(root).render(<App />);
}
