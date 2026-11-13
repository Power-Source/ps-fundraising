const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');

const source = fs.readFileSync(path.join(__dirname, '../js/wdf-media.js'), 'utf8');

function setup(type, fields, visual = false) {
	const inserted = [];
	const errors = [];
	let closed = false;
	const form = {
		id: { value: '42' },
		getAttribute: (name) => {
			assert.equal(name, 'id');
			return 'media_' + type;
		}
	};
	const dialog = {
		querySelector: () => ({
			contentDocument: { querySelector: () => form }
		}),
		close: () => { closed = true; }
	};
	const context = {
		document: {
			getElementById: () => dialog,
			addEventListener: () => {}
		},
		FormData: class {
			constructor(actualForm) {
				assert.equal(actualForm, form);
			}
			forEach(callback) {
				fields.forEach(([name, value]) => callback(value, name));
			}
		},
		wdfMedia: { insertError: 'Editor unavailable' },
		window: {
			wpActiveEditor: 'content',
			tinymce: {
				get: (id) => {
					assert.equal(id, 'content');
					return {
						isHidden: () => !visual,
						execCommand: (command, ui, value) => {
							assert.equal(command, 'mceInsertContent');
							inserted.push(value);
						}
					};
				}
			},
			QTags: { insertContent: (value) => inserted.push(value) },
			alert: (message) => errors.push(message)
		}
	};
	vm.createContext(context);
	vm.runInContext(source, context);
	return { context, inserted, errors, isClosed: () => closed };
}

test('all four shortcode types retain their attribute filtering in both editor modes', () => {
	const cases = [
		['fundraising', [['id', '42'], ['show_backers', ''], ['show_raised', '']], '[fundraiser_panel id="42"]'],
		['pledges', [['id', '0'], ['sort_type', 'top'], ['number_pledges', '7']], '[pledges_panel id="0" sort_type="top" number_pledges="7"]'],
		['donate_button', [['title', 'Help'], ['description', ''], ['show_cc', 'yes']], '[donate_button title="Help" show_cc="yes"]'],
		['progress_bar', [['id', '42'], ['style', '0'], ['show_title', 'yes'], ['show_backers', '']], '[progress_bar id="42" show_title="yes" show_backers=""]']
	];
	for (const visual of [false, true]) {
		for (const [type, fields, expected] of cases) {
			const state = setup(type, fields, visual);
			state.context.wdf_inject_shortcode();
			assert.deepEqual(state.inserted, [expected]);
			assert.equal(state.isClosed(), true);
		}
	}
});

test('a missing editor reports an error and keeps the dialog open', () => {
	const state = setup('donate_button', []);
	delete state.context.window.QTags;
	state.context.wdf_inject_shortcode();
	assert.deepEqual(state.errors, ['Editor unavailable']);
	assert.deepEqual(state.inserted, []);
	assert.equal(state.isClosed(), false);
});

test('button type selection displays only its matching option rows', () => {
	const state = setup('donate_button', []);
	const rows = ['default', 'custom'].map(type => ({
		getAttribute: () => type,
		style: {}
	}));
	for (const value of ['custom', 'default']) {
		state.context.wdf_input_switch({
			value,
			form: { querySelectorAll: () => rows }
		});
		assert.equal(rows[0].style.display, value === 'default' ? 'table-row' : 'none');
		assert.equal(rows[1].style.display, value === 'custom' ? 'table-row' : 'none');
	}
});
