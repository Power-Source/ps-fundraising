function wdf_inject_shortcode(form) {
	var dialog = document.getElementById('wdf-shortcode-dialog');
	if (!form) {
		var iframe = dialog && dialog.querySelector('iframe');
		form = iframe && iframe.contentDocument.querySelector('.wdf_media_cont.is-active');
	}
	if (!form) {
		window.alert(wdfMedia.insertError);
		return;
	}
	var type = form.getAttribute('id').replace('media_', '');
	var shortcodes = {
		fundraising: 'fundraiser_panel',
		pledges: 'pledges_panel',
		donate_button: 'donate_button',
		progress_bar: 'progress_bar'
	};
	var shortcode = '[' + shortcodes[type];
	var invalid = false;

	new FormData(form).forEach(function(value, name) {
		if ((type === 'fundraising' && (name === 'show_backers' || name === 'show_raised') && value === '') ||
			(type === 'donate_button' && value === '') ||
			(type === 'progress_bar' && parseInt(value, 10) === 0)) {
			return;
		}
		if (/["\\\[\]\r\n]/.test(value)) {
			invalid = true;
			return;
		}
		shortcode += ' ' + name + '="' + value + '"';
	});
	if (invalid) {
		window.alert(wdfMedia.invalidCharacters);
		return;
	}

	var editor = window.tinymce && window.tinymce.get(window.wpActiveEditor || 'content');
	if (editor && !editor.isHidden()) {
		editor.execCommand('mceInsertContent', false, shortcode + ']');
	} else if (window.QTags) {
		window.QTags.insertContent(shortcode + ']');
	} else {
		window.alert(wdfMedia.insertError);
		return;
	}
	dialog.close();
}

function wdf_input_switch(element) {
	element.form.querySelectorAll('.wdf_button_type').forEach(function(row) {
		row.style.display = row.getAttribute('rel') === element.value ? 'table-row' : 'none';
	});
}

document.addEventListener('DOMContentLoaded', function() {
	var trigger = document.getElementById('add_wdf');
	if (!trigger) {
		return;
	}

	trigger.addEventListener('click', function() {
		if (document.getElementById('wdf-shortcode-dialog')) {
			return;
		}
		var dialog = document.createElement('dialog');
		dialog.id = 'wdf-shortcode-dialog';
		dialog.setAttribute('aria-labelledby', 'wdf-shortcode-title');

		var header = document.createElement('div');
		header.className = 'wdf-shortcode-header';
		var title = document.createElement('h2');
		title.id = 'wdf-shortcode-title';
		title.textContent = trigger.title;
		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'button';
		close.textContent = wdfMedia.close;
		close.addEventListener('click', function() { dialog.close(); });
		header.append(title, close);

		var tabs = document.createElement('div');
		tabs.className = 'wdf-shortcode-tabs';
		tabs.setAttribute('role', 'group');
		var content = document.createElement('div');
		content.className = 'wdf-shortcode-content';
		dialog.append(header, tabs, content);
		document.body.appendChild(dialog);

		function selectTab(type) {
			tabs.querySelectorAll('button').forEach(function(button) {
				button.setAttribute('aria-pressed', button.dataset.type === type ? 'true' : 'false');
			});
			content.querySelectorAll('form').forEach(function(form) {
				form.hidden = form.getAttribute('id') !== 'media_' + type;
			});
		}
		Object.keys(wdfMedia.definitions).forEach(function(type) {
			var definition = wdfMedia.definitions[type];
			var tab = document.createElement('button');
			tab.type = 'button';
			tab.className = 'button';
			tab.textContent = definition.title;
			tab.dataset.type = type;
			tab.addEventListener('click', function() { selectTab(type); });
			tabs.appendChild(tab);

			var form = document.createElement('form');
			form.id = 'media_' + type;
			form.className = 'wdf-shortcode-form';
			var heading = document.createElement('h3');
			heading.textContent = definition.title;
			form.appendChild(heading);
			definition.fields.forEach(function(field) {
				var wrapper = document.createElement('div');
				wrapper.className = 'wdf-shortcode-field';
				if (field.when) {
					wrapper.dataset.when = field.when;
				}
				var label = document.createElement('label');
				var input = document.createElement(field.type === 'select' ? 'select' : field.type === 'textarea' ? 'textarea' : 'input');
				input.name = field.name;
				input.id = 'wdf-shortcode-' + type + '-' + field.name;
				label.htmlFor = input.id;
				label.textContent = field.label;
				if (field.type === 'select') {
					field.options.forEach(function(option) {
						var item = document.createElement('option');
						item.value = option.value;
						item.textContent = option.label;
						input.appendChild(item);
					});
				} else if (field.type !== 'textarea') {
					input.type = field.type;
					if (field.type === 'checkbox') {
						input.value = 'yes';
						input.checked = field.default === 'yes';
					}
					if (field.min) {
						input.min = field.min;
					}
				}
				if (field.type !== 'checkbox') {
					input.value = field.default;
				}
				input.required = !!field.required;
				if (field.type === 'checkbox') {
					label.prepend(input);
					wrapper.appendChild(label);
				} else {
					wrapper.append(label, input);
				}
				form.appendChild(wrapper);
			});
			var button = document.createElement('button');
			button.type = 'submit';
			button.className = 'button button-primary';
			button.textContent = wdfMedia.insert;
			form.appendChild(button);
			form.addEventListener('submit', function(event) {
				event.preventDefault();
				wdf_inject_shortcode(form);
			});
			var buttonType = form.querySelector('[name="button_type"]');
			if (buttonType) {
				function updateFields() {
					form.querySelectorAll('[data-when]').forEach(function(wrapper) {
						wrapper.hidden = wrapper.dataset.when !== buttonType.value;
						wrapper.querySelectorAll('input, select, textarea').forEach(function(input) {
							input.disabled = wrapper.hidden;
						});
					});
				}
				buttonType.addEventListener('change', updateFields);
				updateFields();
			}
			content.appendChild(form);
		});
		selectTab('donate_button');
		dialog.addEventListener('close', function() {
			dialog.remove();
			trigger.focus();
		});
		dialog.showModal();
	});
});
