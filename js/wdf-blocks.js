(function(blocks, element, components, i18n) {
	var el = element.createElement;
	var __ = i18n.__;

	Object.keys(wdfBlockData.definitions).forEach(function(type) {
		var definition = wdfBlockData.definitions[type];
		var attributes = {};
		definition.fields.forEach(function(field) {
			attributes[field.name] = { type: 'string', default: field.default };
		});
		blocks.registerBlockType('ps-fundraising/' + type.replace(/_/g, '-'), {
			title: definition.title,
			category: 'widgets',
			icon: 'heart',
			attributes: attributes,
			edit: function(props) {
				var fields = definition.fields.filter(function(field) {
					return !field.when || field.when === (props.attributes.button_type || 'default');
				}).map(function(field) {
					var value = props.attributes[field.name];
					if (value === undefined) {
						value = field.default;
					}
					var common = {
						key: field.name,
						label: field.label,
						onChange: function(next) {
							var update = {};
							update[field.name] = field.type === 'checkbox' ? (next ? 'yes' : '') : String(next);
							props.setAttributes(update);
						}
					};
					if (field.type === 'checkbox') {
						return el(components.CheckboxControl, Object.assign(common, { checked: value === 'yes' }));
					}
					if (field.type === 'select') {
						var options = field.options.slice();
						if (value && !options.some(function(option) { return option.value === value; })) {
							options.push({ value: value, label: __('Nicht mehr verfügbar', 'wdf') + ' (' + value + ')' });
						}
						return el(components.SelectControl, Object.assign(common, { value: value, options: options }));
					}
					return el(field.type === 'textarea' ? components.TextareaControl : components.TextControl,
						Object.assign(common, { value: value, type: field.type, min: field.min }));
				});
				var required = definition.fields.some(function(field) {
					return field.required && (props.attributes[field.name] === undefined ? !field.default : !props.attributes[field.name]);
				});
				return el('div', { className: props.className },
					el('h3', null, definition.title),
					required && el('p', null, __('Bitte fülle alle erforderlichen Felder aus.', 'wdf')),
					el('p', null, __('Die Ausgabe erscheint auf der Website. Im Editor wird kein Zahlungsformular geladen.', 'wdf')),
					fields);
			},
			save: function() { return null; }
		});
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.i18n);
