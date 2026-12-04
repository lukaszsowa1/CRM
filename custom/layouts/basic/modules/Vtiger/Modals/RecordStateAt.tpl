{* Custom: treść okna „Stan rekordu na dzień” (Vtiger_RecordStateAtModal_View, model Vtiger_RecordStateAt_Model).
   Serwer przekazuje bieżące wartości pól i listę zmian (STATE_DATA); stan na wybrany moment odtwarza skrypt poniżej,
   cofając od najnowszej do najstarszej wszystkie zmiany zapisane po tym momencie. *}
{strip}
	{assign var=STATE_UID value='js-state-at-'|cat:$RECORD->getId()}
	<div class="modal-body c-record-state-at" id="{$STATE_UID}" data-state="{\App\Purifier::encodeHtml(\App\Json::encode($STATE_DATA))}" data-labels="{\App\Purifier::encodeHtml(\App\Json::encode($STATE_LABELS))}">
		<style>
			.c-record-state-at .rsa-toolbar { display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: flex-end; }
			.c-record-state-at .rsa-toolbar label { font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; opacity: .7; margin-bottom: .15rem; display: block; }
			.c-record-state-at .rsa-slider-wrap { flex: 1 1 320px; min-width: 260px; }
			.c-record-state-at .rsa-slider { width: 100%; }
			.c-record-state-at .rsa-slider-caption { font-size: .8rem; opacity: .8; min-height: 1.2em; }
			.c-record-state-at .rsa-summary { margin: 1rem 0 .75rem; padding: .6rem .9rem; border-radius: .35rem; background: rgba(127, 127, 127, .08); display: flex; flex-wrap: wrap; gap: .25rem 1.5rem; align-items: center; }
			.c-record-state-at .rsa-block-title { font-weight: 600; font-size: .85rem; margin: 1rem 0 .3rem; text-transform: uppercase; letter-spacing: .03em; opacity: .75; }
			.c-record-state-at table { table-layout: fixed; margin-bottom: 0; }
			.c-record-state-at th.rsa-col-label { width: 22%; }
			.c-record-state-at td { word-break: break-word; vertical-align: top; }
			.c-record-state-at tr.rsa-diff td { background: rgba(255, 193, 7, .14); }
			.c-record-state-at tr.rsa-diff td.rsa-then { font-weight: 600; }
			.c-record-state-at .rsa-meta { display: block; font-size: .75rem; opacity: .65; font-weight: normal; margin-top: .15rem; }
			.c-record-state-at .rsa-empty { opacity: .45; font-style: italic; }
			.c-record-state-at .rsa-current-col { opacity: .75; }
		</style>
		<div class="rsa-toolbar">
			<div>
				<label for="{$STATE_UID}-date">{\App\Language::translate('LBL_RSA_MOMENT', $MODULE_NAME)}</label>
				<div class="input-group input-group-sm">
					<input type="datetime-local" class="form-control js-rsa-date" id="{$STATE_UID}-date" step="60">
					<div class="input-group-append">
						<button type="button" class="btn btn-light js-rsa-now">{\App\Language::translate('LBL_RSA_NOW', $MODULE_NAME)}</button>
					</div>
				</div>
			</div>
			<div class="rsa-slider-wrap">
				<label for="{$STATE_UID}-slider">{\App\Language::translate('LBL_RSA_TIMELINE', $MODULE_NAME)}</label>
				<input type="range" class="custom-range rsa-slider js-rsa-slider" id="{$STATE_UID}-slider" min="0" max="0" step="1" value="0">
				<div class="rsa-slider-caption js-rsa-slider-caption"></div>
			</div>
			<div class="custom-control custom-checkbox mb-1">
				<input type="checkbox" class="custom-control-input js-rsa-only-diff" id="{$STATE_UID}-diff">
				<label class="custom-control-label" for="{$STATE_UID}-diff" style="text-transform:none;letter-spacing:0;font-size:.85rem;opacity:1;">
					{\App\Language::translate('LBL_RSA_ONLY_DIFF', $MODULE_NAME)}
				</label>
			</div>
		</div>
		<div class="rsa-summary js-rsa-summary"></div>
		<div class="js-rsa-body"></div>
		<p class="small text-muted mt-3 mb-0">
			<span class="fas fa-info-circle mr-1"></span>
			{\App\Language::translate('LBL_RSA_INFO', $MODULE_NAME)}
			{if $STATE_DATA['truncated']}
				<br><span class="text-danger">{\App\Language::translate('LBL_RSA_TRUNCATED', $MODULE_NAME)}</span>
			{/if}
		</p>
	</div>
{/strip}
	<script type="text/javascript">
	{literal}
	(function () {
		const root = document.getElementById({/literal}'{$STATE_UID}'{literal});
		if (!root) {
			return;
		}
		const data = JSON.parse(root.dataset.state);
		const L = JSON.parse(root.dataset.labels);
		const $ = (sel) => root.querySelector(sel);
		const dateInput = $('.js-rsa-date');
		const slider = $('.js-rsa-slider');
		const caption = $('.js-rsa-slider-caption');
		const onlyDiff = $('.js-rsa-only-diff');
		const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
		const fmt = (str, ...args) => args.reduce((s, a) => s.replace('%s', a), str);
		const toMinute = (ts) => ts.substring(0, 16);

		// Zmiany od najstarszej; punkty osi czasu: [najstarszy znany stan?] + każda zmiana.
		const asc = data.events.slice().reverse();
		const hasCreation = asc.length && asc[0].status === 2;
		const points = [];
		if (!hasCreation) {
			points.push({ applied: 0, label: L.oldest, ts: null });
		}
		asc.forEach((ev, i) => {
			let label;
			if (ev.status === 2) {
				label = L.created;
			} else if (ev.state && !Object.keys(ev.changes).length) {
				label = L.stateChange + ': ' + (L[ev.state] || ev.state);
			} else {
				label = fmt(L.fieldsChanged, Object.keys(ev.changes).length);
			}
			points.push({ applied: i + 1, label: ev.date + ' · ' + ev.user + ' · ' + label, ts: ev.ts });
		});
		slider.max = Math.max(points.length - 1, 0);
		slider.disabled = points.length <= 1;

		/** Stan po zastosowaniu pierwszych `applied` zmian (od najstarszej). */
		function stateAfter(applied, moment) {
			const values = {};
			const later = {};
			const before = {};
			Object.keys(data.fields).forEach((f) => (values[f] = data.fields[f].current));
			// Cofanie zmian późniejszych od najnowszej.
			for (let i = asc.length - 1; i >= applied; i--) {
				const ev = asc[i];
				Object.keys(ev.changes).forEach((f) => {
					values[f] = ev.changes[f].pre;
					later[f] = later[f] || { count: 0, last: ev };
					later[f].count++;
				});
			}
			let state = 'Active';
			for (let i = 0; i < applied; i++) {
				const ev = asc[i];
				if (ev.state) {
					state = ev.state;
				}
				Object.keys(ev.changes).forEach((f) => (before[f] = ev));
			}
			const notExisted = moment !== null && data.createdAt && moment < data.createdAt;
			return { values, later, before, state, notExisted };
		}

		function render(applied, moment) {
			const st = stateAfter(applied, moment);
			const summary = $('.js-rsa-summary');
			const body = $('.js-rsa-body');
			if (st.notExisted) {
				summary.innerHTML = '<span class="text-danger"><span class="fas fa-ban mr-1"></span>' + esc(fmt(L.notExisted, data.createdAtDisplay)) + '</span>';
				body.innerHTML = '';
				return;
			}
			let diffCount = 0;
			let html = '';
			data.blocks.forEach((block) => {
				let rows = '';
				block.fields.forEach((f) => {
					const field = data.fields[f];
					const then = st.values[f];
					const isDiff = !!st.later[f] && then !== field.current;
					if (isDiff) {
						diffCount++;
					}
					if (onlyDiff.checked && !isDiff) {
						return;
					}
					const show = (v) => (v === '' || v === null || v === undefined ? '<span class="rsa-empty">' + esc(L.empty) + '</span>' : v);
					let meta = '';
					if (st.before[f]) {
						meta = '<span class="rsa-meta">' + esc(fmt(L.changedBefore, st.before[f].date, st.before[f].user)) + '</span>';
					}
					let laterMeta = '';
					if (isDiff) {
						laterMeta = '<span class="rsa-meta">' + esc(fmt(L.changedLater, st.later[f].count, st.later[f].last.date, st.later[f].last.user)) + '</span>';
					}
					rows += '<tr class="' + (isDiff ? 'rsa-diff' : '') + '">' +
						'<td>' + esc(field.label) + '</td>' +
						'<td class="rsa-then">' + show(then) + meta + '</td>' +
						'<td class="rsa-current-col">' + (isDiff ? show(field.current) + laterMeta : '') + '</td>' +
						'</tr>';
				});
				if (rows) {
					html += '<div class="rsa-block-title">' + esc(block.label) + '</div>' +
						'<table class="table table-sm table-bordered"><thead><tr>' +
						'<th class="rsa-col-label">' + esc(L.fieldCol) + '</th>' +
						'<th>' + esc(L.thenCol) + '</th>' +
						'<th>' + esc(L.nowCol) + '</th>' +
						'</tr></thead><tbody>' + rows + '</tbody></table>';
				}
			});
			body.innerHTML = html;
			const stateBadge = st.state !== 'Active' ? ' <span class="badge badge-warning">' + esc(L[st.state] || st.state) + '</span>' : ' <span class="badge badge-success">' + esc(L.Active) + '</span>';
			summary.innerHTML =
				'<span>' + (diffCount ? '<span class="fas fa-exchange-alt mr-1 text-warning"></span>' + esc(fmt(L.diffCount, diffCount)) : '<span class="fas fa-check mr-1 text-success"></span>' + esc(L.noDiff)) + '</span>' +
				'<span>' + esc(L.recordState) + ':' + stateBadge + '</span>';
		}

		/** Liczba zmian zapisanych do momentu (włącznie z daną minutą). */
		function appliedAt(moment) {
			const limit = moment + ':59';
			let applied = 0;
			asc.forEach((ev, i) => {
				if (ev.ts <= limit) {
					applied = i + 1;
				}
			});
			return applied;
		}

		function setCaption(index) {
			const p = points[index];
			caption.textContent = index === points.length - 1 && points.length > 1 ? p.label + ' (' + L.now.toLowerCase() + ')' : (p ? p.label : '');
		}

		function fromDate() {
			const moment = dateInput.value;
			if (!moment) {
				return;
			}
			const applied = appliedAt(moment);
			const index = hasCreation ? Math.max(applied - 1, 0) : applied;
			slider.value = index;
			setCaption(index);
			render(applied, moment);
		}

		function fromSlider() {
			const p = points[parseInt(slider.value, 10)];
			if (!p) {
				return;
			}
			if (p.ts) {
				dateInput.value = toMinute(p.ts);
			}
			setCaption(parseInt(slider.value, 10));
			render(p.applied, p.ts ? p.ts : null);
		}

		dateInput.max = toMinute(data.now);
		dateInput.value = toMinute(data.now);
		dateInput.addEventListener('change', fromDate);
		slider.addEventListener('input', fromSlider);
		onlyDiff.addEventListener('change', () => (dateInput.value ? fromDate() : fromSlider()));
		$('.js-rsa-now').addEventListener('click', () => {
			dateInput.value = toMinute(data.now);
			fromDate();
		});
		fromDate();
	})();
	{/literal}
	</script>
