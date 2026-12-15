/**
 * Journey v2 Phase 4 — Pipeline screen.
 * One list, a per-row drawer, a funnel widget and a settings tab.
 * Every mutation carries its own server-issued nonce (TDTA.pipeline.nonces).
 */
import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { api, config, toast } from './api.js';
import { Badge, Button, Card, Chip, EmptyState, Icon, Modal, Skeleton } from './components.jsx';

const cfg = config;
const pipe = cfg.pipeline || { enabled: false, nonces: {} };
const nonces = pipe.nonces || {};
const STAGES = ['suggested', 'approved', 'converted', 'awaiting_payment', 'abandoned', 'checkout_failed', 'paid', 'draft_pending', 'live', 'changes_pending', 'rejected', 'expired'];

function queryString(obj) {
	return Object.keys(obj)
		.filter((k) => obj[k] !== '' && obj[k] !== undefined && obj[k] !== null)
		.map((k) => encodeURIComponent(k) + '=' + encodeURIComponent(obj[k]))
		.join('&');
}

async function mutation(path, action, body) {
	return api(path, { method: 'POST', body: Object.assign({}, body || {}, { _wpnonce: nonces[action] || '' }) });
}

const stageTone = (stage) => ({
	live: 'live', paid: 'live', approved: 'draft', converted: 'draft', suggested: 'pending',
	awaiting_payment: 'pending', draft_pending: 'draft', changes_pending: 'pending',
	rejected: 'broken', abandoned: 'broken', checkout_failed: 'broken', expired: 'broken',
}[stage] || 'neutral');

/* ---------------------------------------------------------------- funnel */

function Funnel({ days, setDays, data, loading, error }) {
	const steps = data ? [
		['suggested', 'Suggested'], ['approved', 'Approved'], ['form_opened', 'Form opened'],
		['checkout_started', 'Checkout started'], ['paid', 'Paid'], ['live', 'Live'],
	] : [];
	const max = Math.max(1, ...steps.map(([k]) => (data && data.steps[k]) || 0));
	return (
		<Card className="tdta-pipe__funnel">
			<div className="tdta-card__head">
				<h2>Journey funnel</h2>
				<div className="tdta-pipe__days" role="group" aria-label="Funnel period">
					{[7, 30, 90].map((d) => (
						<button key={d} type="button" aria-pressed={days === d}
							className={'tdta-pipe__day' + (days === d ? ' is-active' : '')} onClick={() => setDays(d)}>{d}d</button>
					))}
				</div>
			</div>
			{error && <p className="tdta-pipe__muted" role="alert">Funnel unavailable: {error}</p>}
			{loading && <Skeleton rows={4} />}
			{data && !loading && (
				<>
					<div className="tdta-pipe__steps">
						{steps.map(([key, label], i) => {
							const value = data.steps[key] || 0;
							return (
								<div className="tdta-pipe__step" key={key}>
									<div className="tdta-pipe__step-top"><span>{i + 1}. {label}</span><strong>{value}</strong></div>
									<div className="tdta-pipe__bar"><span style={{ width: Math.max(2, (value / max) * 100) + '%' }} /></div>
								</div>
							);
						})}
					</div>
					<div className="tdta-pipe__medians">
						<span>Median to decision: <strong>{data.median_decision_hours === null ? '—' : data.median_decision_hours + ' h'}</strong></span>
						<span>Median paid → live: <strong>{data.median_payment_to_live_minutes === null ? '—' : data.median_payment_to_live_minutes + ' min'}</strong></span>
					</div>
					<div className="tdta-pipe__rejects">
						<strong>Rejections by reason</strong>
						{Object.keys(data.rejections || {}).length === 0
							? <span className="tdta-pipe__muted">None in this window.</span>
							: Object.keys(data.rejections).map((k) => <Chip key={k}>{k}: {data.rejections[k]}</Chip>)}
					</div>
					<p className="tdta-pipe__muted">Derived from live meta — nothing is denormalized.</p>
				</>
			)}
		</Card>
	);
}

/* ---------------------------------------------------------------- drawer */

function Drawer({ detail, loading, error, onClose, act, busy }) {
	const [preview, setPreview] = useState('approve');
	const [reason, setReason] = useState('duplicate');
	const [note, setNote] = useState('');
	if (!detail && !loading) {
		return <Modal title="Pipeline record" onClose={onClose}><EmptyState icon="alert" title="Could not open record">{error || 'Unknown record.'}</EmptyState></Modal>;
	}
	const row = detail && detail.row;
	const mail = detail && detail.email_preview ? detail.email_preview[preview] : null;
	const decision = preview === 'approve' ? 'approve' : 'reject';
	return (
		<Modal title={row ? row.title : 'Pipeline record'} onClose={onClose}>
			<div className="tdta-pipe__drawer">
				{loading && <Skeleton rows={8} />}
				{detail && !loading && (
					<>
						<div className="tdta-pipe__chips">
							<Badge tone={stageTone(row.stage)}>{row.stage.replace(/_/g, ' ')}</Badge>
							<Chip>{row.ref}</Chip><Chip>{row.source}</Chip><Chip>{row.relationship}</Chip><Chip>{row.language}</Chip>
							<span className="tdta-pipe__muted">{row.date}</span>
						</div>

						<section className="tdta-pipe__section">
							<h3>Submitted data</h3>
							{detail.submitted.length === 0
								? <p className="tdta-pipe__muted">No maker-supplied fields on this record.</p>
								: <dl className="tdta-pipe__fields">{detail.submitted.map((f, i) => (
									<div key={i}><dt>{f.label}</dt><dd>{f.value}</dd></div>
								))}</dl>}
							{detail.duplicates && <p className="tdta-pipe__note"><strong>Possible duplicate:</strong> {detail.duplicates}</p>}
							{detail.ai.score > 0 && <p className="tdta-pipe__note"><strong>AI:</strong> {detail.ai.score}/100 · fit {detail.ai.fit || '—'} · {detail.ai.advice || '—'} {detail.ai.reason && '· ' + detail.ai.reason}</p>}
						</section>

						<section className="tdta-pipe__section">
							<h3>Card preview</h3>
							{detail.card_html
								? <div className="tdta-pipe__card" dangerouslySetInnerHTML={{ __html: detail.card_html }} />
								: <p className="tdta-pipe__muted">Shared card renderer is not active on this site.</p>}
						</section>

						<section className="tdta-pipe__section">
							<h3>Email preview (not sent)</h3>
							<div className="tdta-pipe__preview-tabs" role="tablist" aria-label="Decision email">
								{['approve', 'reject'].map((k) => (
									<button key={k} type="button" role="tab" aria-selected={preview === k}
										className={'tdta-pipe__day' + (preview === k ? ' is-active' : '')}
										onClick={() => setPreview(k)}>{k === 'approve' ? 'Approval' : 'Rejection'}</button>
								))}
							</div>
							{mail && (
								<div className="tdta-pipe__mail">
									<p><strong>Subject:</strong> {mail.subject}</p>
									<pre>{mail.body}</pre>
									<p className="tdta-pipe__muted">Exact copy from the site composer. Token values and full addresses are redacted before display.</p>
								</div>
							)}
							{preview === 'reject' && (
								<label className="tdta-pipe__field">Reason
									<select value={reason} onChange={(e) => setReason(e.target.value)}>
										{Object.keys(detail.reasons || {}).map((k) => <option value={k} key={k}>{k}: {detail.reasons[k]}</option>)}
									</select>
								</label>
							)}
							<label className="tdta-pipe__field">Staff note (audit only)
								<textarea rows="2" value={note} onChange={(e) => setNote(e.target.value)} placeholder="Internal context — never emailed" />
							</label>
							<div className="tdta-pipe__actions">
								{detail.can_decide && (
									<>
										<Button variant="primary" icon="check" disabled={!!busy}
											onClick={() => act('pipeline/decide', 'decide', { id: row.id, decision: 'approve', note },
												'Approve “' + row.title + '”? The maker gets the approval email. No listing is created.')}>Approve</Button>
										<Button icon="close" disabled={!!busy}
											onClick={() => act('pipeline/decide', 'decide', { id: row.id, decision: 'reject', note },
												'Reject “' + row.title + '”? The maker gets the reason email.')}>Reject</Button>
									</>
								)}
								{!detail.can_decide && <span className="tdta-pipe__muted">Decisions are only available on a pending suggestion.</span>}
							</div>
						</section>

						<section className="tdta-pipe__section">
							<h3>Publication &amp; mail</h3>
							<div className="tdta-pipe__actions">
								{detail.can_retry && <Button icon="wrench" disabled={!!busy} onClick={() => act('pipeline/retry', 'retry', { id: row.id }, 'Retry publication for “' + row.title + '”?')}>Retry publish</Button>}
								{row.type === 'tdt_suggestion' && (
									<>
										<Button icon="arrow" disabled={!!busy} onClick={() => act('pipeline/resend', 'resend', { id: row.id, what: 'receipt' }, 'Resend the receipt email?')}>Resend receipt</Button>
										<Button icon="arrow" disabled={!!busy} onClick={() => act('pipeline/resend', 'resend', { id: row.id, what: 'approval' }, 'Resend the decision email?')}>Resend decision</Button>
									</>
								)}
								{detail.can_spot_check && <Button icon="spark" disabled={detail.review_state === 'spot_checked' || !!busy} onClick={() => act('pipeline/spot-check', 'spot-check', { id: row.id }, 'Mark “' + row.title + '” as spot-checked?')}>{detail.review_state === 'spot_checked' ? 'Spot-checked' : 'Spot-check'}</Button>}
								{detail.stripe_url && <a className="tdta-btn tdta-btn--secondary tdta-btn--md" href={detail.stripe_url} target="_blank" rel="noopener noreferrer">Stripe session <Icon name="external" size={14} /></a>}
							</div>
						</section>

						<section className="tdta-pipe__section">
							<h3>Audit log</h3>
							{detail.audit.length === 0
								? <p className="tdta-pipe__muted">No staff actions recorded for this record yet.</p>
								: <ul className="tdta-pipe__audit">{detail.audit.map((a, i) => (
									<li key={i}><time>{new Date(a.at * 1000).toLocaleString()}</time> <strong>{a.action}</strong> · {a.detail}</li>
								))}</ul>}
						</section>
					</>
				)}
			</div>
		</Modal>
	);
}

/* -------------------------------------------------------------- settings */

function Settings({ data, loading, error, onSave, busy }) {
	const [flags, setFlags] = useState({});
	const [vals, setVals] = useState({});
	useEffect(() => {
		if (!data) return;
		const f = {}; Object.keys(data.flags || {}).forEach((k) => { f[k] = !!data.flags[k]; });
		setFlags(f); setVals(Object.assign({}, data.values || {}));
	}, [data]);
	if (loading) return <Skeleton rows={8} />;
	if (error || !data) return <Card><EmptyState icon="alert" title="Settings unavailable">{error || 'No settings returned.'}</EmptyState></Card>;
	const flagLabels = {
		receipt_email: 'Send a receipt when a suggestion arrives',
		relationship_flow: 'Ask people how they know the tool',
		signed_prefill: 'Use signed, expiring prefill links',
		three_step_form: 'Three-step submission form',
		preview: 'Shared card preview',
		fit_check: 'AI fit check',
		fit_check_llm: 'Allow the LLM to score suggestions',
		status_tracker: 'Public status tracker',
		correction_links: 'Free correction links on tool pages',
		pipeline: 'Pipeline screen (this screen)',
		i18n_emails: 'Translated decision emails',
	};
	return (
		<Card className="tdta-pipe__settings">
			<div className="tdta-card__head"><h2>Journey flags</h2><Badge>{Object.keys(flags).length} switches</Badge></div>
			<div className="tdta-pipe__flaggrid">
				{Object.keys(flags).map((k) => (
					<label key={k} className="tdta-pipe__switch">
						<input type="checkbox" checked={flags[k]} onChange={(e) => setFlags(Object.assign({}, flags, { [k]: e.target.checked }))} />
						<span>{flagLabels[k] || k}</span>
					</label>
				))}
			</div>
			<div className="tdta-card__head"><h2>Timing &amp; limits</h2></div>
			<p className="tdta-pipe__muted">Timing, expiry and run cap are PHP constants in the shared Journey core. Values saved here are proposals until those constants are edited — the effective values are shown.</p>
			<div className="tdta-pipe__numbers">
				{[
					['timing_days', 'Decision days'], ['expiry_days', 'Approval expiry days'], ['run_cap', 'Daily run cap'],
					['llm_cap', 'LLM score cap'], ['llm_kill_switch', 'LLM kill switch'], ['relationship_flow', 'Relationship flow'],
				].map(([key, label]) => (
					<label key={key} className="tdta-pipe__field">{label}
						<input type="number" min="0" value={vals[key] === undefined ? '' : vals[key]}
							onChange={(e) => setVals(Object.assign({}, vals, { [key]: e.target.value }))} />
					</label>
				))}
			</div>
			{data.backlog_warning && <p className="tdta-pipe__warn" role="status">{data.backlog_warning}</p>}
			<div className="tdta-pipe__actions">
				<Button variant="primary" icon="check" disabled={!!busy}
					onClick={() => onSave({ flags, values: vals })}>Save settings</Button>
				{busy === 'settings' && <span className="tdta-pipe__muted">Saving…</span>}
			</div>
		</Card>
	);
}

/* ------------------------------------------------------------------ page */

export default function Pipeline() {
	const [tab, setTab] = useState('list');
	const [days, setDays] = useState(30);
	const [filters, setFilters] = useState({ stage: '', source: '', relationship: '', language: '', from: '', to: '', s: '', attention: '', paged: 1, per_page: 25 });
	const [data, setData] = useState(null);
	const [funnel, setFunnel] = useState(null);
	const [settings, setSettings] = useState(null);
	const [loading, setLoading] = useState(true);
	const [error, setError] = useState('');
	const [funnelError, setFunnelError] = useState('');
	const [settingsError, setSettingsError] = useState('');
	const [selected, setSelected] = useState([]);
	const [reason, setReason] = useState('duplicate');
	const [note, setNote] = useState('');
	const [drawer, setDrawer] = useState(null);
	const [detail, setDetail] = useState(null);
	const [detailError, setDetailError] = useState('');
	const [busy, setBusy] = useState('');

	const loadList = useCallback(() => {
		if (!pipe.enabled) { setLoading(false); return; }
		let alive = true;
		setLoading(true); setError('');
		api('pipeline?' + queryString(filters)).then((r) => { if (alive) { setData(r); setSelected([]); } })
			.catch((e) => { if (alive) setError(e.message); })
			.finally(() => { if (alive) setLoading(false); });
		return () => { alive = false; };
	}, [filters]);

	useEffect(() => {
		if (tab !== 'list') return;
		const timer = setTimeout(loadList, 120);
		return () => clearTimeout(timer);
	}, [loadList, tab]);

	useEffect(() => {
		if (tab !== 'list' || !pipe.enabled) return;
		let alive = true;
		api('pipeline/funnel?days=' + days).then((r) => { if (alive) setFunnel(r); })
			.catch((e) => { if (alive) { setFunnelError(e.message); setFunnel(null); } });
		return () => { alive = false; };
	}, [days, tab]);

	const loadSettings = useCallback(() => {
		let alive = true;
		api('pipeline/settings').then((r) => { if (alive) setSettings(r); })
			.catch((e) => { if (alive) setSettingsError(e.message); });
		return () => { alive = false; };
	}, []);

	useEffect(() => { if (tab === 'settings') loadSettings(); }, [tab, loadSettings]);

	useEffect(() => {
		if (!drawer) return;
		let alive = true;
		setDetail(null); setDetailError('');
		api('pipeline/detail?id=' + drawer.id).then((r) => { if (alive) setDetail(r); })
			.catch((e) => { if (alive) setDetailError(e.message); });
		return () => { alive = false; };
	}, [drawer]);

	const setFilter = (key, value) => setFilters((f) => Object.assign({}, f, { [key]: value, paged: 1 }));
	const open = (item) => setDrawer({ id: item.id });

	const act = async (path, action, body, confirmText) => {
		if (confirmText && !window.confirm(confirmText)) return;
		setBusy(action);
		try {
			const r = await mutation(path, action, body);
			if (r && r.ok === false) toast(r.message || 'That action did not work.', { tone: 'error' });
			else toast((r && r.message) || 'Done.');
			loadList();
			if (drawer) {
				const fresh = await api('pipeline/detail?id=' + drawer.id);
				setDetail(fresh);
			}
		} catch (e) {
			toast(e.message, { tone: 'error' });
		} finally { setBusy(''); }
	};

	const saveSettings = async (payload) => {
		setBusy('settings');
		try {
			const values = {};
			Object.keys(payload.values || {}).forEach((k) => { values[k] = Number(payload.values[k]) || 0; });
			const r = await mutation('pipeline/settings', 'settings', { flags: payload.flags, values });
			if (r && r.ok === false) toast(r.message || 'Could not save settings.', { tone: 'error' });
			else { toast(r.message || 'Settings saved.'); loadSettings(); }
		} catch (e) { toast(e.message, { tone: 'error' }); }
		finally { setBusy(''); }
	};

	const attention = (data && data.attention) || [];
	const rows = (data && data.items) || [];
	const toggled = (id) => setSelected((s) => s.includes(id) ? s.filter((x) => x !== id) : s.concat([id]));
	const pageNumbers = useMemo(() => {
		if (!data) return [];
		return Array.from({ length: Math.min(7, data.pages) }, (_, i) => i + 1);
	}, [data]);

	return (
		<>
			<header className="tdta-title">
				<p className="tdta-eyebrow">Journey v2</p>
				<div className="tdta-title__row">
					<h1>Pipeline</h1>
					<div className="tdta-title__actions">
						<button type="button" className={'tdta-btn tdta-btn--secondary tdta-btn--md' + (tab === 'list' ? ' is-active' : '')} onClick={() => setTab('list')}>Queue</button>
						<button type="button" className={'tdta-btn tdta-btn--secondary tdta-btn--md' + (tab === 'settings' ? ' is-active' : '')} onClick={() => setTab('settings')}>Settings</button>
					</div>
				</div>
			</header>

			{!pipe.enabled && tab === 'list' && (
				<Card><EmptyState icon="wrench" title="Pipeline is switched off">
					Enable the pipeline flag to see the whole journey in one place.
					<Button variant="primary" onClick={() => setTab('settings')}>Open settings</Button>
				</EmptyState></Card>
			)}

			{tab === 'settings' && <Settings data={settings} loading={!settings && !settingsError} error={settingsError} onSave={saveSettings} busy={busy} />}

			{tab === 'list' && pipe.enabled && (
				<>
					<div className="tdta-pipe__cols">
						<div className="tdta-pipe__main">
							<Card className="tdta-pipe__attention">
								<div className="tdta-card__head"><h2>Needs attention</h2>{attention.some((a) => a.count) && <Badge tone="pending">{attention.reduce((n, a) => n + a.count, 0)} items</Badge>}</div>
								{attention.length === 0 && <p className="tdta-pipe__muted">Loading…</p>}
								<div className="tdta-pipe__attention-list">
									{attention.map((a) => (
										<button key={a.key} type="button" className={'tdta-pipe__attention-item' + (filters.attention === a.key ? ' is-active' : '')}
											aria-pressed={filters.attention === a.key}
											onClick={() => setFilter('attention', filters.attention === a.key ? '' : a.key)}>
											<strong>{a.count}</strong><span>{a.label}</span><Icon name="arrow" size={14} />
										</button>
									))}
								</div>
							</Card>

							<Card className="tdta-pipe__filters">
								<label className="tdta-pipe__field">Search
									<input type="search" value={filters.s} onChange={(e) => setFilter('s', e.target.value)} placeholder="Tool, reference or email" />
								</label>
								<label className="tdta-pipe__field">Stage
									<select value={filters.stage} onChange={(e) => setFilter('stage', e.target.value)}>
										<option value="">All stages</option>
										{STAGES.map((s) => <option key={s} value={s}>{s.replace(/_/g, ' ')}</option>)}
									</select>
								</label>
								<label className="tdta-pipe__field">Source
									<input value={filters.source} onChange={(e) => setFilter('source', e.target.value)} placeholder="human-form, agent-rest…" />
								</label>
								<label className="tdta-pipe__field">Relationship
									<select value={filters.relationship} onChange={(e) => setFilter('relationship', e.target.value)}>
										<option value="">All</option>
										{['maker', 'iuse', 'agent', 'unknown'].map((s) => <option key={s} value={s}>{s}</option>)}
									</select>
								</label>
								<label className="tdta-pipe__field">Language
									<select value={filters.language} onChange={(e) => setFilter('language', e.target.value)}>
										<option value="">All</option>
										{(data && data.languages ? data.languages : ['en']).map((l) => <option key={l} value={l}>{l}</option>)}
									</select>
								</label>
								<label className="tdta-pipe__field">From
									<input type="date" value={filters.from} onChange={(e) => setFilter('from', e.target.value)} />
								</label>
								<label className="tdta-pipe__field">To
									<input type="date" value={filters.to} onChange={(e) => setFilter('to', e.target.value)} />
								</label>
							</Card>

							{error && <Card><EmptyState icon="alert" title="Pipeline is unavailable" action={<Button variant="primary" onClick={loadList}>Try again</Button>}>{error}</EmptyState></Card>}
							{loading && <Skeleton rows={6} />}

							{!loading && data && !error && (
								<Card className="tdta-pipe__table-wrap">
									{rows.length === 0 ? (
										<EmptyState icon="search" title="Nothing in this view">Change the filters, or clear the needs-attention chip.</EmptyState>
									) : (
										<div className="tdta-pipe__scroll">
											<table className="tdta-pipe__table">
												<thead><tr>
													<th scope="col"><span className="screen-reader-text">Select</span></th>
													<th scope="col">Tool</th><th scope="col">Stage</th><th scope="col">Source</th>
													<th scope="col">Connection</th><th scope="col">Language</th><th scope="col">Date</th><th scope="col"><span className="screen-reader-text">Actions</span></th>
												</tr></thead>
												<tbody>
													{rows.map((r) => (
														<tr key={r.type + '-' + r.id}>
															<td><input type="checkbox" aria-label={'Select ' + r.title}
																disabled={r.stage !== 'suggested'} checked={selected.includes(r.id)}
																onChange={() => toggled(r.id)} /></td>
															<td><button type="button" className="tdta-link tdta-link--title" onClick={() => open(r)}>{r.title}</button>
																<div className="tdta-pipe__sub">{r.ref} · {r.email}</div></td>
															<td><Badge tone={stageTone(r.stage)}>{r.stage.replace(/_/g, ' ')}</Badge></td>
															<td>{r.source}</td><td>{r.relationship}</td><td>{r.language}</td><td>{r.date}</td>
															<td><Button size="sm" onClick={() => open(r)}>Open</Button></td>
														</tr>
													))}
												</tbody>
											</table>
										</div>
									)}

									<div className="tdta-pipe__bulk">
										<label className="tdta-pipe__field">Bulk reject with reason
											<select value={reason} onChange={(e) => setReason(e.target.value)}>
												{Object.keys((data && data.reasons) || { duplicate: 'Already listed' }).map((k) => <option key={k} value={k}>{k}</option>)}
											</select>
										</label>
										<label className="tdta-pipe__field">Staff note
											<input value={note} onChange={(e) => setNote(e.target.value)} placeholder="Internal only" />
										</label>
										<Button icon="close" disabled={!selected.length || !!busy}
											onClick={() => act('pipeline/bulk-reject', 'bulk-reject', { ids: selected, reason, note },
												'Reject ' + selected.length + ' suggestion(s) with reason “' + reason + '”?')}>
											Reject {selected.length || ''} selected
										</Button>
									</div>

									<div className="tdta-pipe__pager" aria-label="List pagination">
										<Button size="sm" disabled={data.page <= 1} onClick={() => setFilters((f) => Object.assign({}, f, { paged: f.paged - 1 }))}>Previous</Button>
										{pageNumbers.map((n) => (
											<button key={n} type="button" aria-current={n === data.page ? 'page' : undefined}
												className={'tdta-pipe__day' + (n === data.page ? ' is-active' : '')}
												onClick={() => setFilters((f) => Object.assign({}, f, { paged: n }))}>{n}</button>
										))}
										<Button size="sm" disabled={data.page >= data.pages} onClick={() => setFilters((f) => Object.assign({}, f, { paged: f.paged + 1 }))}>Next</Button>
										<span className="tdta-pipe__muted">{data.total} records</span>
									</div>
								</Card>
							)}
						</div>

						<Funnel days={days} setDays={setDays} data={funnel} loading={!funnel && !funnelError} error={funnelError} />
					</div>
				</>
			)}

			{drawer && <Drawer detail={detail} loading={!detail && !detailError} error={detailError}
				onClose={() => setDrawer(null)} act={act} busy={busy} />}
		</>
	);
}
