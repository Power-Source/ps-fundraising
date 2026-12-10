const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');

test('block editor preserves missing selections and saves dynamic blocks', () => {
	const registered = {};
	const definition = {
		title: 'Campaign',
		fields: [
			{ name: 'id', label: 'Campaign', type: 'select', default: '', required: true,
				options: [{ value: '', label: 'Select' }, { value: '42', label: 'Campaign' }] },
			{ name: 'show_title', label: 'Title', type: 'checkbox', default: '' }
		]
	};
	const context = {
		wdfBlockData: { definitions: { fundraising: definition } },
		window: { wp: {
			blocks: { registerBlockType: (name, config) => { registered[name] = config; } },
			element: { createElement: (type, props, ...children) => ({ type, props, children }) },
			components: { SelectControl: 'Select', CheckboxControl: 'Checkbox' },
			i18n: { __: value => value }
		} }
	};
	vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../js/wdf-blocks.js'), 'utf8'), context);
	const block = registered['ps-fundraising/fundraising'];
	let updates = [];
	const output = block.edit({ attributes: { id: '99' }, setAttributes: update => updates.push(update) });
	const controls = output.children[3];
	assert.ok(controls[0].props.options.some(option => option.value === '99'));
	controls[1].props.onChange(true);
	assert.equal(updates[0].show_title, 'yes');
	assert.equal(block.save(), null);
});
