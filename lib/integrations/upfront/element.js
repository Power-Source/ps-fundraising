define([
	'scripts/upfront/element-settings/settings',
	'scripts/upfront/element-settings/root-settings-panel',
	'scripts/upfront/preset-settings/util',
	'text!' + Upfront.data.fundraising_upfront.style_template
], function (ElementSettings, RootSettingsPanel, PresetUtil, styleTpl) {
	var data = Upfront.data.fundraising_upfront,
		l10n = Upfront.Settings.l10n.fundraising_upfront;

	var Model = Upfront.Models.ObjectModel.extend({
		init: function () {
			var properties = {};
			_.each(data.defaults, function (value, name) {
				properties[name] = _.isArray(value) ? value.slice() : value;
			});
			properties.element_id = Upfront.Util.get_unique_id('fundraising-object');
			this.init_properties(properties);
		}
	});

	var View = Upfront.Views.ObjectView.extend({
		initialize: function () {
			this.constructor.__super__.initialize.apply(this, arguments);
			this.listenTo(this.model, 'fundraising:preview', this.preview);
			this.listenTo(this.model, 'fundraising:preview:clear', this.clearPreview);
		},
		skip_dummy_render: function () { return true; },
		get_content_markup: function () {
			var me = this,
				value = function (name) {
					return me.previewValues && _.has(me.previewValues, name) ? me.previewValues[name] : me.model.get_property_value_by_name(name);
				},
				id = String(value('fundraising_id')),
				item = _.find(data.items, function (candidate) { return candidate.id === id; }),
				html = '<div class="upfront-fundraising-content" aria-live="polite"><div class="wdf_fundraiser_panel wdf-modern upfront-fundraising-preview">';
			if (!item) {
				return html + '<p role="status">' + _.escape(id === '0' ? l10n.empty : l10n.unavailable) + '</p></div></div>';
			}
			if (_.some(['backers', 'raised'], function (stat) {
				return !_.contains(['default', 'yes', 'no'], value('fundraising_' + stat));
			})) {
				return html + '<p role="status">' + _.escape(l10n.invalid) + '</p></div></div>';
			}
			if (_.contains(value('fundraising_title'), '1')) html += '<div class="wdf_shortcode_title"><h2>' + _.escape(item.name) + '</h2></div>';
			if (_.contains(value('fundraising_content'), '1') && item.excerpt) html += '<div class="wdf_shortcode_content"><p>' + _.escape(item.excerpt) + '</p></div>';
			var stats = [];
			_.each(['backers', 'raised'], function (stat) {
				var choice = value('fundraising_' + stat);
				if (choice === 'yes' || (choice === 'default' && data['show_' + stat])) {
					stats.push('<div class="wdf_stat_card ' + (stat === 'backers' ? 'wdf_total_backers' : 'wdf_amount_raised') +
						'"><div class="wdf_big_num">' + _.escape(item[stat]) + '</div><p>' + _.escape(l10n[stat]) + '</p></div>');
				}
			});
			html += '<div class="wdf_campaign_stats' + (stats.length < 2 ? ' wdf_campaign_stats_single' : '') + '">' + stats.join('');
			if (item.goal) html += '<div class="wdf_panel_progress_bar"><p>' + _.escape(l10n.goal) + ': ' + _.escape(item.goal) + '</p></div>';
			return html + '</div><div class="wdf_backer_button"><span class="wdf_button">' + _.escape(l10n.donate) + '</span></div></div></div>';
		},
		preview: function (name, value) {
			this.previewValues = this.previewValues || {};
			this.previewValues[name] = value;
			this.render();
		},
		clearPreview: function () {
			delete this.previewValues;
			this.render();
		}
	});

	var Panel = RootSettingsPanel.extend({
		initialize: function (options) {
			var model = this.model,
				saved = String(model.get_property_value_by_name('fundraising_id')),
				values = [{label: l10n.none, value: '0'}],
				preview = function (name) {
					return function (value) { model.trigger('fundraising:preview', name, value); };
				},
				statValues = [
					{label: l10n.default, value: 'default'},
					{label: l10n.yes, value: 'yes'},
					{label: l10n.no, value: 'no'}
				];
			_.each(data.items, function (item) { values.push({label: _.escape(item.name), value: item.id}); });
			if (saved !== '0' && !_.find(data.items, function (item) { return item.id === saved; })) {
				values.push({label: l10n.unavailable, value: _.escape(saved)});
			}
			this.options = _.extend({}, options, {title: l10n.label});
			var fields = [
				new Upfront.Views.Editor.Field.Select({
					model: model, property: 'fundraising_id', label: l10n.choose, values: values,
					change: preview('fundraising_id')
				}),
				new Upfront.Views.Editor.Field.Checkboxes({
					model: model, property: 'fundraising_title', values: [{label: l10n.title, value: '1'}],
					change: preview('fundraising_title')
				}),
				new Upfront.Views.Editor.Field.Checkboxes({
					model: model, property: 'fundraising_content', values: [{label: l10n.content, value: '1'}],
					change: preview('fundraising_content')
				})
			];
			_.each(['backers', 'raised'], function (stat) {
				fields.push(new Upfront.Views.Editor.Field.Select({
					model: model, property: 'fundraising_' + stat, label: l10n[stat], values: statValues,
					change: preview('fundraising_' + stat)
				}));
			});
			this.settings = _([new Upfront.Views.Editor.Settings.Item({model: model, title: l10n.label, fields: fields})]);
		},
		get_title: function () { return l10n.label; },
		get_label: function () { return l10n.label; },
		cleanUp: function () {
			this.model.trigger('fundraising:preview:clear');
			RootSettingsPanel.prototype.cleanUp.apply(this, arguments);
		}
	});

	var Element = Upfront.Views.Editor.Sidebar.Element.extend({
		priority: 30,
		draggable: true,
		render: function () {
			this.$el.addClass('upfront-icon-element upfront-fundraising-element');
			this.$el.text(l10n.label);
		},
		add_element: function () {
			this.add_module(new Upfront.Models.Module({
				name: '',
				properties: [
					{name: 'element_id', value: Upfront.Util.get_unique_id('module')},
					{name: 'class', value: 'c12 upfront-fundraising-module'},
					{name: 'has_settings', value: 0},
					{name: 'row', value: Upfront.Util.height_to_row(80)}
				],
				objects: [new Model()]
			}));
		}
	});

	PresetUtil.generatePresetsToPage('fundraising', styleTpl);
	Upfront.Application.LayoutEditor.add_object('Fundraising', {
		Model: Model,
		View: View,
		PluginElement: Element,
		Settings: ElementSettings.extend({
			panels: {
				Settings: Panel,
				Appearance: {
					mainDataCollection: 'fundraisingPresets',
					styleElementPrefix: 'fundraising-preset',
					ajaxActionSlug: 'fundraising',
					panelTitle: l10n.appearance,
					presetDefaults: Upfront.mainData.presetDefaults.fundraising,
					styleTpl: styleTpl,
					stateModules: {Global: [
						{moduleType: 'Colors', options: {
							title: l10n.colors, single: true,
							abccolors: [
								{name: 'bgcolor', label: l10n.panel},
								{name: 'title_color', label: l10n.heading},
								{name: 'card_bgcolor', label: l10n.stat_background},
								{name: 'muted_color', label: l10n.labels},
								{name: 'accent', label: l10n.accent},
								{name: 'hover_accent', label: l10n.hover_accent},
								{name: 'button_color', label: l10n.button_text}
							]
						}},
						{moduleType: 'Typography', options: {
							state: 'static', title: l10n.typography,
							fields: {typeface: 'fontface', fontstyle: 'fontstyle', weight: 'fontstyle_weight',
								style: 'fontstyle_style', size: 'fontsize', line_height: 'lineheight', color: 'color'}
						}},
						{moduleType: 'Border', options: {
							state: 'static', fields: {use: 'useborder', width: 'borderwidth', type: 'bordertype', color: 'bordercolor'}
						}},
						{moduleType: 'Radius', options: {
							state: 'static', max_value: 100,
							fields: {use: 'useradius', lock: 'borderradiuslock', radius: 'radius', radius_number: 'radius_number',
								radius1: 'borderradius1', radius2: 'borderradius2', radius3: 'borderradius3', radius4: 'borderradius4'}
						}}
					]}
				}
			},
			title: l10n.label
		}),
		cssSelectors: {
			'.upfront-fundraising-content': {label: l10n.container},
			'.upfront-fundraising-content .wdf_fundraiser_panel': {label: l10n.panel},
			'.upfront-fundraising-content .wdf_shortcode_title h2': {label: l10n.heading},
			'.upfront-fundraising-content .wdf_shortcode_content': {label: l10n.description},
			'.upfront-fundraising-content .wdf_campaign_stats': {label: l10n.stats},
			'.upfront-fundraising-content .wdf_total_backers': {label: l10n.backers},
			'.upfront-fundraising-content .wdf_amount_raised': {label: l10n.raised},
			'.upfront-fundraising-content .wdf_big_num': {label: l10n.numbers},
			'.upfront-fundraising-content .wdf_button': {label: l10n.donate},
			'.upfront-fundraising-content .wdf_button:hover': {label: l10n.button_hover},
			'.upfront-fundraising-content .wdf-progress': {label: l10n.progress},
			'.upfront-fundraising-content .wdf-progress__value': {label: l10n.progress_value},
			'.upfront-fundraising-content .wdf_checkout_form input': {label: l10n.payment_fields}
		},
		cssSelectorsId: data.defaults.type,
		cssEditorType: {
			label: l10n.label, id: data.defaults.id_slug,
			preset_scope: ' .upfront-fundraising-content', preset_container: true
		}
	});
	Upfront.Models.FundraisingModel = Model;
	Upfront.Views.FundraisingView = View;
});
