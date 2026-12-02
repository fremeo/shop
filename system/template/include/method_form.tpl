<script>
{literal}
(() => {
	const form = document.querySelector('[data-method-form]');
	if (form.dataset.new === '1') {
		form.addEventListener('submit', () => {
			form.querySelector('[data-method-active] input[type=hidden]').setAttribute('ischanged', '1');
		});
	}
	form.querySelectorAll('[data-method-delete]').forEach(button => {
		button.addEventListener('click', () => {
			if (!confirm(button.dataset.confirm)) return;
			const row = button.closest('tr');
			row.querySelectorAll('input').forEach(input => input.disabled = true);
			row.querySelector('[data-delete-marker]').disabled = false;
			row.hidden = true;
		});
	});
	const update = row => {
		const items = row.querySelector('[data-method-items]');
		const visible = items.querySelectorAll('[data-method-item]:not([hidden])');
		visible.forEach((item, index) => {
			const remove = item.querySelector('[data-method-remove-item]');
			remove.hidden = items.dataset.min !== '' && (visible.length <= Number(items.dataset.min) || (Number(items.dataset.min) === 1 && index === 0));
			remove.disabled = remove.hidden;
		});
		const add = row.querySelector('[data-method-add-item]');
		if (add) {
			add.hidden = items.dataset.max !== '' && visible.length >= Number(items.dataset.max);
			add.disabled = add.hidden || add.dataset.pending === '1';
			row.querySelector('[data-method-item-count]').textContent = visible.length + (items.dataset.max !== '' ? '/' + items.dataset.max : '');
		}
	};
	form.querySelectorAll('[data-method-attribute]').forEach(update);
	form.addEventListener('click', async event => {
		const button = event.target.closest('[data-method-add-item], [data-method-remove-item]');
		if (!button || button.disabled) return;
		const row = button.closest('tr');
		if (button.hasAttribute('data-method-remove-item')) {
			const item = button.closest('[data-method-item]');
			if (item.hasAttribute('data-draft')) item.remove();
			else {
				item.hidden = true;
				item.classList.remove('d-flex');
				item.querySelectorAll('input, textarea, select').forEach(input => input.disabled = !input.hasAttribute('data-method-item-delete'));
			}
			update(row);
			return;
		}
		button.dataset.pending = '1';
		button.disabled = true;
		try {
			let template = row.querySelector('[data-method-item-template]');
			if (!template.content.firstElementChild) {
				const url = new URL(form.action);
				url.searchParams.set('R[Id]', form.dataset.methodId);
				if (form.dataset.new === '1') {
					url.searchParams.set('R[ACTION]', 'new');
					url.searchParams.set(form.dataset.draftKey, form.dataset.methodId);
				}
				const response = await fetch(url, {cache: 'no-store'});
				if (!response.ok) throw new Error(form.dataset.draftError);
				const page = new DOMParser().parseFromString(await response.text(), 'text/html');
				template = page.querySelector(`[data-method-attribute="${CSS.escape(row.dataset.methodAttribute)}"] [data-method-item-template]`);
				if (!template?.content.firstElementChild) throw new Error(form.dataset.draftError);
			}
			const item = template.content.firstElementChild;
			if (Array.from(row.querySelectorAll('[data-method-item]')).some(existing => existing.dataset.itemId === item.dataset.itemId)) {
				throw new Error(form.dataset.draftError);
			}
			template.content.removeChild(item);
			item.dataset.draft = '';
			item.querySelectorAll('script').forEach(script => script.remove());
			item.querySelectorAll('select').forEach(select => select.defaultValue = select.value);
			row.querySelector('[data-method-items]').append(item);
			window.input_initialize(item);
		} catch (failure) {
			alert(failure.message || form.dataset.draftError);
		} finally {
			delete button.dataset.pending;
			update(row);
		}
	});
	form.addEventListener('change', event => {
		const field = event.target;
		if (field.matches('input[type=datetime-local]')) {
			field.previousElementSibling.setAttribute('ischanged', field.value === field.defaultValue ? '0' : '1');
		}
		if (field.name && !field.matches('[type=hidden]')) window.input_onmouseout(field);
	});
	if (window.input_initialize) window.input_initialize(form);
	else window.addEventListener('load', () => window.input_initialize?.(form), {once: true});
})();
{/literal}
</script>
