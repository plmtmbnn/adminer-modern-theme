<?php

/**
 * Searchable combobox enhancement for all single-select <select> dropdowns in Adminer 6.
 */
class AdminerSearchableSelect extends Adminer\Plugin {
	function head($dark = null) {
		?>
<style <?php echo Adminer\nonce(); ?>>
.fs-sel-wrap {
	position: relative;
	display: inline-block;
	max-width: 100%;
	vertical-align: middle;
}
#menu .fs-sel-wrap,
.tables-filter .fs-sel-wrap {
	display: block;
	width: 100%;
}
.fs-sel-btn {
	display: inline-flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
	width: 100%;
	min-width: 90px;
	max-width: 100%;
	background: var(--bg);
	color: var(--text);
	border: 1px solid var(--border);
	border-radius: 6px;
	padding: 6px 10px;
	font-family: inherit;
	font-size: 13px;
	line-height: 1.4;
	text-align: left;
	cursor: pointer;
	box-sizing: border-box;
}
#lang .fs-sel-btn {
	font-size: 12px;
	padding: 4px 8px;
	border-color: var(--border-subtle);
	color: var(--text-muted);
}
.fs-sel-btn:hover {
	border-color: var(--accent);
}
.fs-sel-label {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
	min-width: 0;
	flex: 1 1 auto;
}
.fs-sel-caret {
	flex: 0 0 auto;
	width: 0;
	height: 0;
	border-left: 4px solid transparent;
	border-right: 4px solid transparent;
	border-top: 5px solid var(--text-muted);
}
.fs-sel-pop {
	position: fixed;
	z-index: 9999;
	background: var(--surface);
	color: var(--text);
	border: 1px solid var(--border);
	border-radius: 8px;
	box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
	display: flex;
	flex-direction: column;
	overflow: hidden;
	min-width: 210px;
	max-width: min(360px, 92vw);
	max-height: 320px;
	box-sizing: border-box;
}
.fs-sel-search {
	width: 100%;
	border: 0;
	border-bottom: 1px solid var(--border-subtle);
	border-radius: 0;
	background: var(--bg);
	color: var(--text);
	padding: 8px 10px;
	font-size: 13px;
	outline: none;
	box-sizing: border-box;
}
.fs-sel-list {
	overflow-y: auto;
	padding: 4px 0;
	margin: 0;
	list-style: none;
}
.fs-sel-group {
	padding: 6px 10px 3px;
	font-size: 11px;
	font-weight: 600;
	color: var(--text-muted);
}
.fs-sel-opt {
	padding: 6px 12px;
	font-size: 13px;
	cursor: pointer;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.fs-sel-opt:hover,
.fs-sel-opt.is-hi {
	background: var(--surface-hover);
}
.fs-sel-opt.is-cur {
	background: var(--accent-soft);
	color: var(--accent);
	font-weight: 600;
}
.fs-sel-empty {
	padding: 10px 12px;
	font-size: 12px;
	color: var(--text-muted);
}
</style>
<script <?php echo Adminer\nonce(); ?>>
(function () {
	let activePop = null;
	let activeClose = null;

	function closeActive() {
		if (activePop) {
			activePop.remove();
			activePop = null;
		}
		if (activeClose) {
			activeClose();
			activeClose = null;
		}
	}

	const enhanced = new WeakSet();

	function enhanceSelect(sel) {
		if (!sel || enhanced.has(sel) || sel.multiple || sel.size > 1) return;
		if (sel.classList.contains('hidden') || sel.hidden) return;
		enhanced.add(sel);

		// Unwrap stale cloned .fs-sel-wrap created by Adminer cloneNode(true) (e.g. Search / Alter table)
		if (sel.parentNode && sel.parentNode.classList && sel.parentNode.classList.contains('fs-sel-wrap')) {
			const oldWrap = sel.parentNode;
			oldWrap.parentNode.insertBefore(sel, oldWrap);
			oldWrap.remove();
			sel.style.display = '';
		}

		const wrap = document.createElement('span');
		wrap.className = 'fs-sel-wrap';
		sel.parentNode.insertBefore(wrap, sel);
		wrap.appendChild(sel);
		sel.style.display = 'none';

		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'fs-sel-btn';
		btn.setAttribute('aria-haspopup', 'listbox');
		btn.setAttribute('aria-expanded', 'false');

		const label = document.createElement('span');
		label.className = 'fs-sel-label';
		const caret = document.createElement('span');
		caret.className = 'fs-sel-caret';
		btn.appendChild(label);
		btn.appendChild(caret);
		wrap.appendChild(btn);

		function syncLabel() {
			const opt = sel.options[sel.selectedIndex];
			label.textContent = opt ? opt.textContent : '';
			btn.disabled = sel.disabled;
		}
		syncLabel();
		sel.addEventListener('change', syncLabel);

		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			if (sel.disabled) return;
			const wasSame = activePop && activePop._sel === sel;
			closeActive();
			if (wasSame) return;

			const pop = document.createElement('div');
			pop.className = 'fs-sel-pop';
			pop._sel = sel;

			const search = document.createElement('input');
			search.type = 'search';
			search.className = 'fs-sel-search';
			search.placeholder = 'Search...';
			pop.appendChild(search);

			const list = document.createElement('div');
			list.className = 'fs-sel-list';
			pop.appendChild(list);

			let hiIdx = -1;
			let visibleItems = [];

			function render(q) {
				list.innerHTML = '';
				visibleItems = [];
				const needle = (q || '').trim().toLowerCase();
				let lastGroup = null;

				for (let i = 0; i < sel.options.length; i++) {
					const opt = sel.options[i];
					const txt = (opt.textContent || '').trim();
					if (needle && !txt.toLowerCase().includes(needle) && !(opt.value || '').toLowerCase().includes(needle)) {
						continue;
					}
					const grp = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement.label : '';
					if (grp && grp !== lastGroup) {
						const gEl = document.createElement('div');
						gEl.className = 'fs-sel-group';
						gEl.textContent = grp;
						list.appendChild(gEl);
						lastGroup = grp;
					}
					const item = document.createElement('div');
					item.className = 'fs-sel-opt' + (i === sel.selectedIndex ? ' is-cur' : '');
					item.textContent = txt || '(empty)';
					item.addEventListener('click', function () {
						sel.selectedIndex = i;
						syncLabel();
						closeActive();
						sel.dispatchEvent(new Event('change', { bubbles: true }));
					});
					list.appendChild(item);
					visibleItems.push(item);
				}

				if (!visibleItems.length) {
					const empty = document.createElement('div');
					empty.className = 'fs-sel-empty';
					empty.textContent = 'No match';
					list.appendChild(empty);
				}
				hiIdx = -1;
			}

			render('');
			document.body.appendChild(pop);

			const rect = btn.getBoundingClientRect();
			const popW = Math.max(rect.width, 210);
			const left = Math.min(rect.left, window.innerWidth - popW - 12);
			pop.style.width = popW + 'px';
			pop.style.left = Math.max(8, left) + 'px';
			const spaceBelow = window.innerHeight - rect.bottom - 12;
			if (spaceBelow >= 180 || spaceBelow >= rect.top) {
				pop.style.top = (rect.bottom + 4) + 'px';
				pop.style.maxHeight = Math.max(160, Math.min(320, spaceBelow)) + 'px';
			} else {
				pop.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
				pop.style.maxHeight = Math.max(160, Math.min(320, rect.top - 12)) + 'px';
			}

			btn.setAttribute('aria-expanded', 'true');
			activePop = pop;
			activeClose = function () {
				btn.setAttribute('aria-expanded', 'false');
			};

			const cur = list.querySelector('.is-cur');
			if (cur) cur.scrollIntoView({ block: 'nearest' });
			search.focus();

			search.addEventListener('input', function () {
				render(search.value);
			});

			search.addEventListener('keydown', function (ev) {
				if (ev.key === 'Escape') {
					ev.preventDefault();
					closeActive();
					btn.focus();
				} else if (ev.key === 'ArrowDown') {
					ev.preventDefault();
					if (visibleItems.length) {
						hiIdx = (hiIdx + 1) % visibleItems.length;
						visibleItems.forEach((el, idx) => el.classList.toggle('is-hi', idx === hiIdx));
						visibleItems[hiIdx].scrollIntoView({ block: 'nearest' });
					}
				} else if (ev.key === 'ArrowUp') {
					ev.preventDefault();
					if (visibleItems.length) {
						hiIdx = (hiIdx - 1 + visibleItems.length) % visibleItems.length;
						visibleItems.forEach((el, idx) => el.classList.toggle('is-hi', idx === hiIdx));
						visibleItems[hiIdx].scrollIntoView({ block: 'nearest' });
					}
				} else if (ev.key === 'Enter') {
					ev.preventDefault();
					const target = hiIdx >= 0 ? visibleItems[hiIdx] : visibleItems[0];
					if (target) target.click();
				}
			});

			pop.addEventListener('click', function (ev) {
				ev.stopPropagation();
			});
		});
	}

	function scan() {
		document.querySelectorAll('select').forEach(enhanceSelect);
	}

	document.addEventListener('click', closeActive);
	document.addEventListener('DOMContentLoaded', function () {
		scan();
		const obs = new MutationObserver(scan);
		obs.observe(document.body, { childList: true, subtree: true });
	});
})();
</script>
<?php
	}
}

return new AdminerSearchableSelect();
