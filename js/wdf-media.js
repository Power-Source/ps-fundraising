function wdf_inject_shortcode() {
	var dialog = document.getElementById('wdf-shortcode-dialog');
	var iframe = dialog.querySelector('iframe');
	var form = iframe.contentDocument.querySelector('.wdf_media_cont.is-active');
	var type = form.getAttribute('id').replace('media_', '');
	var shortcodes = {
		fundraising: 'fundraiser_panel',
		pledges: 'pledges_panel',
		donate_button: 'donate_button',
		progress_bar: 'progress_bar'
	};
	var shortcode = '[' + shortcodes[type];

	new FormData(form).forEach(function(value, name) {
		if (type === 'fundraising' && (name === 'show_backers' || name === 'show_raised') && value === '') {
			return;
		}
		if (type === 'donate_button' && value === '') {
			return;
		}
		if (type === 'progress_bar' && parseInt(value, 10) === 0) {
			return;
		}
		shortcode += ' ' + name + '="' + value + '"';
	});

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
	var form = element.form;
	form.querySelectorAll('.wdf_button_type').forEach(function(row) {
		row.style.display = row.getAttribute('rel') === element.value ? 'table-row' : 'none';
	});
}

document.addEventListener('DOMContentLoaded', function() {
	var trigger = document.getElementById('add_wdf');
	if (!trigger) {
		return;
	}

	trigger.addEventListener('click', function() {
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
		close.addEventListener('click', function() {
			dialog.close();
		});
		header.append(title, close);

		var status = document.createElement('p');
		status.setAttribute('role', 'status');
		status.textContent = wdfMedia.loading;
		var iframe = document.createElement('iframe');
		iframe.title = trigger.title;
		iframe.hidden = true;
		dialog.append(header, status, iframe);
		document.body.appendChild(dialog);

		function showError() {
			status.hidden = false;
			status.setAttribute('role', 'alert');
			status.textContent = wdfMedia.loadError;
			iframe.hidden = true;
		}

		var timeout = window.setTimeout(showError, 30000);
		iframe.addEventListener('error', showError);
		iframe.addEventListener('load', function() {
			window.clearTimeout(timeout);
			if (!iframe.contentDocument || !iframe.contentDocument.querySelector('.wdf_media_cont.is-active')) {
				showError();
				return;
			}
			status.hidden = true;
			iframe.hidden = false;
			iframe.contentDocument.addEventListener('keydown', function(event) {
				if (event.key === 'Escape') {
					event.preventDefault();
					dialog.close();
				}
			});
			iframe.focus();
		});
		dialog.addEventListener('close', function() {
			window.clearTimeout(timeout);
			dialog.remove();
			trigger.focus();
		});
		dialog.showModal();
		iframe.src = trigger.dataset.url;
	});
});
