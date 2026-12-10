// Uses Upfront's existing underscore dependency through NODE_PATH.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const {test} = require('node:test');
const _ = require('underscore');

function load() {
	function Base(options = {}) {
		this.options = options;
		this.model = options.model;
		this.values = {};
		this.listeners = {};
		if (this.initialize) this.initialize(options);
	}
	Base.prototype.initialize = function () { if (this.init) this.init(); };
	Base.prototype.cleanUp = function () {};
	Base.prototype.render = function () {
		this.renderCount = (this.renderCount || 0) + 1;
		this.markup = this.get_content_markup();
	};
	Base.prototype.init_properties = function (values) { this.values = {...values, ...this.values}; };
	Base.prototype.get_property_value_by_name = function (key) { return this.values[key]; };
	Base.prototype.on = function (name, callback) { this.listeners[name] = callback; };
	Base.prototype.trigger = function (name, ...args) { if (this.listeners[name]) this.listeners[name](...args); };
	Base.prototype.listenTo = function (model, name, callback) { model.on(name, callback.bind(this)); };
	Base.extend = function (definition) {
		const Parent = this;
		function Child(...args) { Parent.apply(this, args); }
		Child.prototype = Object.assign(Object.create(Parent.prototype), definition, {constructor: Child});
		Child.extend = Parent.extend;
		Child.__super__ = Parent.prototype;
		return Child;
	};
	let definition;
	const Upfront = {
		mainData: {presetDefaults: {fundraising: {}}},
		data: {fundraising_upfront: {
			defaults: {
				type: 'FundraisingModel', id_slug: 'fundraising', class: 'c24 upfront-fundraising-object',
				fundraising_id: '0', fundraising_title: ['1'], fundraising_content: ['1'],
				fundraising_backers: 'default', fundraising_raised: 'default'
			},
			items: [{id: '42', name: '<Campaign & Friends>', excerpt: '<script>Text</script>', backers: '3', raised: '15 EUR', goal: '100 EUR'}],
			show_backers: false, show_raised: true
		}},
		Settings: {l10n: {fundraising_upfront: {
			label: 'Fundraiser', empty: 'Choose a campaign', none: 'Choose', unavailable: 'Unavailable',
			invalid: 'Invalid options', backers: 'Supporters', raised: 'Raised', goal: 'Goal', donate: 'Support'
		}}},
		Models: {ObjectModel: Base, Module: function (value) { this.data = value; }},
		Views: {ObjectView: Base, Editor: {
			Sidebar: {Element: Base}, Settings: {Item: function (value) { this.fields = value.fields; }},
			Field: {Select: Base, Checkboxes: Base}
		}},
		Util: {get_unique_id: value => value + '-1', height_to_row: value => value},
		Application: {LayoutEditor: {add_object: (name, value) => { definition = value; }}}
	};
	vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../lib/integrations/upfront/element.js'), 'utf8'), {
		_, Upfront, define: (deps, factory) => factory(Base, Base, {generatePresetsToPage() {}}, '')
	});
	return definition;
}

test('modules use normal grid sizing without sharing mutable display choices', () => {
	const definition = load(), element = new definition.PluginElement({});
	element.add_module = module => { element.module = module; };
	element.add_element();
	const first = element.module.data.objects[0], second = new definition.Model();
	assert.match(first.values.class, /^c24 /);
	assert.ok(element.module.data.properties.some(p => p.name === 'class' && /^c12 /.test(p.value)));
	first.values.fundraising_title.push('test');
	assert.equal(second.values.fundraising_title.length, 1);
});

test('selection and visibility previews are escaped, non-interactive and cancelable', () => {
	const definition = load(), model = new definition.Model(), view = new definition.View({model});
	const Panel = definition.Settings.prototype.panels.Settings, panel = new Panel({model});
	const fields = panel.settings.value()[0].fields;
	fields[0].options.change('42');
	assert.ok(view.markup.includes('&lt;Campaign &amp; Friends&gt;'));
	assert.ok(view.markup.includes('&lt;script&gt;Text&lt;/script&gt;'));
	assert.ok(view.markup.includes('15 EUR'));
	assert.ok(!view.markup.includes('Supporters'));
	assert.ok(!/<form|<input|<button|<script|<a /.test(view.markup));
	fields[3].options.change('yes');
	fields[4].options.change('no');
	assert.ok(view.markup.includes('Supporters'));
	assert.ok(!view.markup.includes('15 EUR'));
	fields[1].options.change([]);
	fields[2].options.change([]);
	assert.ok(!view.markup.includes('<h2>'));
	assert.ok(!view.markup.includes('&lt;script&gt;'));
	assert.equal(model.values.fundraising_id, '0');
	assert.equal(model.values.fundraising_title.length, 1);
	panel.cleanUp();
	assert.ok(view.markup.includes('Choose a campaign'));
	model.values.fundraising_id = '42';
	panel.cleanUp();
	assert.ok(view.markup.includes('&lt;Campaign &amp; Friends&gt;'));
	assert.equal(view.renderCount, 7, 'Every content or visibility change must use the native object render lifecycle to refresh grid handles and geometry.');
});

test('missing campaigns and invalid display options produce notices without replacing the saved choice', () => {
	const definition = load(), model = new definition.Model();
	model.values.fundraising_id = '99';
	const view = new definition.View({model}), Panel = definition.Settings.prototype.panels.Settings;
	const options = new Panel({model}).settings.value()[0].fields[0].options.values;
	assert.ok(options.some(value => value.value === '99' && value.label === 'Unavailable'));
	assert.ok(view.get_content_markup().includes('Unavailable'));
	assert.equal(model.values.fundraising_id, '99');
	model.values.fundraising_id = '42';
	model.values.fundraising_backers = 'broken';
	assert.ok(view.get_content_markup().includes('Invalid options'));
});
