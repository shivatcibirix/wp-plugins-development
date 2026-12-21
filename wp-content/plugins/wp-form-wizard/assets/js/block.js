/**
 * Block editor: the "WP Form Wizard" block (wp-form-wizard/form).
 *
 * Plain JavaScript with wp.element.createElement (no JSX, no build step). The block's name, title, icon and
 * attributes come from blocks/form/block.json (registered in PHP, includes/block.php); this file adds the editor UI:
 *   - no form chosen (or it was deleted / is a draft): a placeholder with the form dropdown;
 *   - a form chosen: a live preview (ServerSideRender, disabled so it can't be filled in), and the dropdown plus
 *     "Edit this form" / "Form Settings" links in the sidebar.
 * It's a dynamic block: save() returns null and PHP renders the form on the page.
 *
 * Data (window.wpfwBlock, from wpfw_block_editor_data()): forms [{id, title}] (published only), canManage,
 * editUrl / settingsUrl ("{id}" = the form ID), newFormUrl, i18n (all texts).
 */
(function (wp, data) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !data) {
		return;
	}

	var el = wp.element.createElement;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var i18n = data.i18n || {};
	var forms = data.forms || [];

	var options = [{ value: '0', label: i18n.select }].concat(forms.map(function (form) {
		return { value: String(form.id), label: form.title + ' (#' + form.id + ')' };
	}));

	function findForm(id) {
		for (var i = 0; i < forms.length; i++) {
			if (forms[i].id === id) {
				return forms[i];
			}
		}
		return null;
	}

	function formUrl(template, id) {
		return String(template).replace('{id}', id).replace('%7Bid%7D', id);
	}

	function picker(props, inSidebar, help) {
		return el(components.SelectControl, {
			label: i18n.form,
			hideLabelFromVision: !inSidebar,
			value: String(props.attributes.formId || 0),
			options: options,
			help: help,
			onChange: function (value) {
				props.setAttributes({ formId: parseInt(value, 10) || 0 });
			}
		});
	}

	function link(href, text) {
		return el('p', {}, el(components.ExternalLink, { href: href }, text));
	}

	function sidebar(props, id, form) {
		var children = [];

		if (forms.length) {
			children.push(picker(props, true, form ? i18n.previewNote : undefined));
		} else {
			children.push(el('p', {}, i18n.noForms));
		}

		if (form) {
			children.push(el('p', {}, i18n.formId.replace('%d', id)));
			if (data.canManage) {
				children.push(link(formUrl(data.editUrl, id), i18n.editForm));
				children.push(link(formUrl(data.settingsUrl, id), i18n.formSettings));
			}
		} else if (!forms.length && data.canManage) {
			children.push(link(data.newFormUrl, i18n.newForm));
		}

		return el(blockEditor.InspectorControls, {},
			el.apply(null, [components.PanelBody, { title: i18n.form, initialOpen: true }].concat(children))
		);
	}

	function placeholder(props, id) {
		var instructions = i18n.instructions;
		if (!forms.length) {
			instructions = i18n.noForms;
		} else if (id) {
			instructions = i18n.missing;
		}

		var content = null;
		if (forms.length) {
			content = picker(props, false);
		} else if (data.canManage) {
			content = el(components.Button, { variant: 'primary', href: data.newFormUrl, target: '_blank', rel: 'noopener noreferrer' }, i18n.newForm);
		}

		return el(components.Placeholder, { icon: 'feedback', label: i18n.title, instructions: instructions }, content);
	}

	wp.blocks.registerBlockType('wp-form-wizard/form', {
		edit: function (props) {
			var blockProps = blockEditor.useBlockProps ? blockEditor.useBlockProps() : {};
			var id = parseInt(props.attributes.formId, 10) || 0;
			var form = id ? findForm(id) : null;

			var body = form
				? el(components.Disabled, {}, el(ServerSideRender, { block: 'wp-form-wizard/form', attributes: { formId: id } }))
				: placeholder(props, id);

			return el('div', blockProps, sidebar(props, id, form), body);
		},

		// Dynamic block: the page stores only the form ID; PHP prints the form (wpfw_render_block()).
		save: function () {
			return null;
		}
	});
}(window.wp, window.wpfwBlock));
