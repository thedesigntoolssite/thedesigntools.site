/** Small reusable component kit — each element has an accessible name and 44px targets. */
import React, { useEffect, useRef, useState } from 'react';

export function Button({ children, variant = 'secondary', size = 'md', icon, shortcut, className = '', ...rest }) {
	return (
		<button className={`tdta-btn tdta-btn--${variant} tdta-btn--${size} ${className}`} type={rest.type || 'button'} {...rest}>
			{icon && <Icon name={icon} />}
			<span>{children}</span>
			{shortcut && <kbd>{shortcut}</kbd>}
		</button>
	);
}

export function Icon({ name, size = 18 }) {
	const paths = {
		plus: <path d="M12 5v14M5 12h14" />,
		search: <><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></>,
		edit: <><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" /></>,
		external: <><path d="M14 3h7v7" /><path d="M21 3 10 14" /><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5" /></>,
		star: <path d="m12 3 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.8 6.1 21l1.2-6.5L2.5 9.9 9.1 9Z" />,
		moon: <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />,
		sun: <><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></>,
		arrow: <path d="M5 12h14M13 6l6 6-6 6" />,
		check: <path d="m4 12 5 5L20 6" />,
		alert: <><path d="M12 3 2 20h20Z" /><path d="M12 9v5M12 17h.01" /></>,
		wrench: <path d="M14.7 6.3a4 4 0 0 0-5 5L3 18l3 3 6.7-6.7a4 4 0 0 0 5-5l-3 3-3-3Z" />,
		back: <path d="M19 12H5m6-6-6 6 6 6" />,
		close: <path d="M6 6l12 12M18 6 6 18" />,
		spark: <path d="m12 2 1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8Z" />,
		megaphone: <><path d="m3 11 18-7v16L3 13v-2Z" /><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" /></>,
	};
	return (
		<svg className="tdta-icon" width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false">
			{paths[name] || paths.arrow}
		</svg>
	);
}

export function Chip({ children, tone = 'neutral', icon, ...rest }) {
	return <span className={`tdta-chip tdta-chip--${tone}`} {...rest}>{icon && <Icon name={icon} size={14} />}{children}</span>;
}

export function Badge({ children, tone = 'neutral' }) {
	return <span className={`tdta-badge tdta-badge--${tone}`}>{children}</span>;
}

export function Card({ children, className = '', ...rest }) {
	return <section className={`tdta-card ${className}`} {...rest}>{children}</section>;
}

export function EmptyState({ icon = 'spark', title, children, action }) {
	return (
		<div className="tdta-empty">
			<div className="tdta-empty__icon"><Icon name={icon} size={28} /></div>
			<h3>{title}</h3>
			{children && <p>{children}</p>}
			{action}
		</div>
	);
}

export function Modal({ title, onClose, children, labelledBy = 'tdta-modal-title' }) {
	const ref = useRef(null);
	useEffect(() => {
		const focused = document.activeElement;
		if (ref.current) ref.current.querySelector('button, a, input')?.focus();
		const key = (e) => {
			if (e.key === 'Escape') onClose();
			if (e.key === 'Tab' && ref.current) {
				const els = [...ref.current.querySelectorAll('button, a[href], input, select, textarea, [tabindex]:not([tabindex="-1"])')];
				if (!els.length) return;
				const first = els[0], last = els[els.length - 1];
				if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		};
		document.addEventListener('keydown', key);
		return () => { document.removeEventListener('keydown', key); if (focused) focused.focus(); };
	}, [onClose]);
	return (
		<div className="tdta-modal-backdrop" onMouseDown={(e) => { if (e.target === e.currentTarget) onClose(); }}>
			<div className="tdta-modal" role="dialog" aria-modal="true" aria-labelledby={labelledBy} ref={ref}>
				<div className="tdta-modal__head"><h2 id={labelledBy}>{title}</h2><Button icon="close" onClick={onClose} aria-label="Close" size="sm" className="tdta-btn--icon" /></div>
				<div className="tdta-modal__body">{children}</div>
			</div>
		</div>
	);
}

export function Toasts() {
	const [items, setItems] = useState([]);
	useEffect(() => {
		import('./api.js').then(({ onToast }) => onToast((t) => {
			setItems((all) => [...all, t]);
			setTimeout(() => setItems((all) => all.filter((x) => x.id !== t.id)), t.action ? 8000 : 4000);
		}));
	}, []);
	const dismiss = (id) => setItems((all) => all.filter((x) => x.id !== id));
	return (
		<div className="tdta-toasts" role="status" aria-live="polite">
			{items.map((t) => (
				<div className={`tdta-toast tdta-toast--${t.tone}`} key={t.id}>
					<Icon name={t.tone === 'error' ? 'alert' : 'check'} size={16} />
					<span>{t.message}</span>
					{t.action && <button onClick={() => { t.action.run(); dismiss(t.id); }}>{t.action.label}</button>}
					<button className="tdta-toast__x" onClick={() => dismiss(t.id)} aria-label="Dismiss"><Icon name="close" size={14} /></button>
				</div>
			))}
		</div>
	);
}

export function Sparkline({ series, label = 'Tools added per day' }) {
	const values = series.map((p) => p.added);
	const max = Math.max(1, ...values);
	const w = 560, h = 96, step = w / Math.max(1, values.length - 1);
	const pts = values.map((v, i) => `${(i * step).toFixed(1)},${(h - 8 - (v / max) * (h - 20)).toFixed(1)}`).join(' ');
	return (
		<div className="tdta-spark">
			<svg viewBox={`0 0 ${w} ${h}`} preserveAspectRatio="none" role="img" aria-label={label}>
				<defs><linearGradient id="tdtaSpark" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stopColor="var(--ta-accent)" stopOpacity=".25" /><stop offset="100%" stopColor="var(--ta-accent)" stopOpacity="0" /></linearGradient></defs>
				<polygon points={`0,${h} ${pts} ${w},${h}`} fill="url(#tdtaSpark)" />
				<polyline points={pts} fill="none" stroke="var(--ta-accent)" strokeWidth="2.5" strokeLinejoin="round" />
			</svg>
			<div className="tdta-spark__axis"><span>30 days ago</span><span>Today</span></div>
		</div>
	);
}

export function Skeleton({ rows = 4 }) {
	return <div className="tdta-skeleton" aria-hidden="true">{Array.from({ length: rows }, (_, i) => <div key={i} className="tdta-skeleton__row" style={{ width: `${70 + ((i * 13) % 30)}%` }} />)}</div>;
}

export function StatusDot({ status }) {
	const label = { publish: 'Published', draft: 'Draft', pending: 'Pending', future: 'Scheduled' }[status] || status;
	return <span className={`tdta-status tdta-status--${status}`}><span className="tdta-status__dot" />{label}</span>;
}
