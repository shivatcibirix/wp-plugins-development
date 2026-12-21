/**
 * WP Form Wizard - form editor.
 *
 * Data:    window.wpfwEditorData = { formId, fields, fieldTypes, containerTypes, containerSettings, controls, i18n }
 *          (admin/form-editor.php)
 * Helpers: window.wpfwAdminUtils = { send, toast } (assets/js/admin.js)
 *
 * state.fields is the form structure, exactly as saved in the database:
 *   [ field, field, { type: 'container', css_class, columns: [ { width, fields: [ field, ... ] } ] }, ... ]
 * Containers are only allowed at the top level. The canvas and the settings popup are
 * re-rendered from this state after every change.
 *
 * Two popups:
 *   #wpfw-settings-modal       Field / container settings (rendered here), opened with a canvas item's gear icon.
 *   #wpfw-form-settings-modal  "Submit Button" = form settings (plain HTML in admin/views/form-edit.php),
 *                              opened from the Submit Button item under the canvas.
 *
 * Custom canvas preview for a field type (load your script before this one):
 *   window.wpfwEditorPreviews = { my_type: function (field) { return jQuery('<input disabled>'); } };
 */
(function ($) {
	'use strict';

	var data = window.wpfwEditorData;
	var utils = window.wpfwAdminUtils;

	if (!data || !utils) {
		return;
	}

	var i18n = data.i18n;
	var types = data.fieldTypes;
	var containerTypes = data.containerTypes || {};
	var controls = data.controls;

	var state = {
		fields: Array.isArray(data.fields) ? data.fields : [],
		selected: null, // The selected element (field or container object).
		settingsOpen: false, // Is the field settings popup open?
		settingsTab: 'general', // Active tab in the field settings popup.
		formSettingsOpen: false, // Is the "Submit Button" (form settings) popup open?
		dirty: false,
		saving: false
	};

	// Server errors per element object: element => { settingKey: message }.
	var fieldErrors = new WeakMap();

	// Rebuilt on every render: data-uid on canvas elements => element object.
	var uidMap = {};
	var uidCounter = 0;

	var $canvas = $('#wpfw-canvas');
	var $fieldSettings = $('#wpfw-field-settings');
	var $saveButton = $('#wpfw-save-form');
	var $title = $('#wpfw-form-title');

	/** Radio / checkbox list preview. */
	function choicesPreview(field) {
		var $wrap = $('<div class="wpfw-preview-choices"></div>').toggleClass('is-inline', !!field.inline);

		(Array.isArray(field.options) ? field.options : []).forEach(function (option) {
			$wrap.append(
				$('<span class="wpfw-preview-choice"></span>').append(
					$('<input disabled tabindex="-1">').attr('type', 'radio' === field.type ? 'radio' : 'checkbox'),
					$('<span></span>').text(option.label || option.value || '')
				)
			);
		});
		return $wrap;
	}

	/** Text of an HTML string, for previews. DOMParser builds an inert document: no scripts run, nothing loads. */
	function htmlText(html) {
		try {
			return $.trim(new DOMParser().parseFromString(html || '', 'text/html').body.textContent || '');
		} catch (err) {
			return '';
		}
	}

	/** Grey code-style box (Shortcode, Action Hook), or an italic note when empty. */
	function codePreview(text, emptyText) {
		return $('<div class="wpfw-preview-code"></div>')
			.toggleClass('is-empty', !text)
			.text(text || emptyText);
	}

	/** "I agree" checkbox + text (Terms & Conditions, GDPR Agreement). */
	function agreementPreview(field) {
		return $('<div class="wpfw-preview-agreement"></div>').append(
			$('<input type="checkbox" disabled tabindex="-1">'),
			$('<span></span>').text(htmlText(field.agreement_text).substr(0, 300))
		);
	}

	// Canvas preview per field type. Anything else is shown as a disabled <input>.
	var previews = $.extend({
		textarea: function (field) {
			return $('<textarea class="wpfw-preview-input" disabled tabindex="-1"></textarea>')
				.attr({ rows: field.rows || 4, placeholder: field.placeholder || '' })
				.val(field.default_value || '');
		},
		select: function (field) {
			return $('<select class="wpfw-preview-input" disabled tabindex="-1"></select>')
				.append($('<option></option>').text(field.placeholder || i18n.selectPlaceholder));
		},
		radio: choicesPreview,
		checkbox: choicesPreview,
		file: function () {
			return $('<div class="wpfw-preview-file"></div>').append(
				'<span class="dashicons dashicons-upload" aria-hidden="true"></span>',
				$('<span></span>').text(i18n.chooseFiles)
			);
		},
		custom_html: function (field) {
			var text = htmlText(field.html_content); // The text only.
			return $('<div class="wpfw-preview-html"></div>')
				.toggleClass('is-empty', !text)
				.text(text ? text.substr(0, 300) : i18n.emptyHtml);
		},
		hidden: function (field) {
			var $preview = $('<div class="wpfw-preview-hidden"></div>').append(
				'<span class="dashicons dashicons-hidden" aria-hidden="true"></span>',
				$('<span></span>').text(i18n.hiddenField)
			);
			if (field.default_value) {
				$preview.append($('<code></code>').text(field.default_value));
			}
			return $preview;
		},
		section_break: function (field) {
			var $preview = $('<div class="wpfw-preview-section"></div>');
			if (field.section_title) {
				$preview.append($('<div class="wpfw-preview-section-title"></div>').text(field.section_title));
			}
			if (field.section_description) {
				$preview.append($('<div class="wpfw-preview-section-description"></div>').text(field.section_description));
			}
			return $preview.append('<div class="wpfw-preview-section-line"></div>');
		},
		// Form Step: where one step ends and the next starts. Shows the buttons of the step above (Previous only from
		// step 2 on, with the text set on the Form Step that started that step) and the title of the new step.
		form_step: function (field) {
			var number = stepNumber(field);
			var previous = formSteps()[number - 3]; // The Form Step that started the step above (none for step 1).
			var label = i18n.stepN.replace('%d', number);
			var title = $.trim(field.step_title || '');

			return $('<div class="wpfw-preview-step"></div>').append(
				$('<div class="wpfw-preview-step-buttons"></div>').append(
					previous ? $('<span class="wpfw-preview-step-btn is-secondary"></span>').text($.trim(previous.step_prev_text || '') || i18n.stepPrev) : null,
					$('<span class="wpfw-preview-step-btn"></span>').text($.trim(field.step_next_text || '') || i18n.stepNext)
				),
				$('<div class="wpfw-preview-step-line"></div>').append(
					$('<span class="wpfw-preview-step-title"></span>').text(title ? label + ' \u00b7 ' + title : label),
					$('<span class="wpfw-preview-step-hint"></span>').text(i18n.stepStartsHere)
				)
			);
		},
		shortcode: function (field) {
			return codePreview(field.shortcode, i18n.noShortcode);
		},
		action_hook: function (field) {
			return codePreview(field.hook_name ? "do_action( '" + field.hook_name + "' )" : '', i18n.noHookName);
		},
		terms: agreementPreview,
		gdpr: agreementPreview,
		rating: function (field) {
			var max = Math.min(10, Math.max(2, parseInt(field.max_rating, 10) || 5));
			return $('<div class="wpfw-preview-stars" aria-hidden="true"></div>').text(new Array(max + 1).join('\u2605'));
		},
		range_slider: function (field) {
			// Same fallbacks as wpfw_range_settings() in PHP: 0 to 100, start in the middle.
			var min = parseFloat(getPath(field, 'rules.min'));
			var max = parseFloat(getPath(field, 'rules.max'));
			min = isNaN(min) ? 0 : min;
			max = isNaN(max) || max <= min ? min + 100 : max;
			var value = parseFloat(field.default_value);
			value = isNaN(value) || value < min || value > max ? (min + max) / 2 : value;

			return $('<div class="wpfw-preview-range"></div>').append(
				$('<input type="range" disabled tabindex="-1">').attr({ min: min, max: max, step: 'any' }).val(value),
				$('<span class="wpfw-preview-range-value"></span>').text(value)
			);
		},
		nps: function (field) {
			var $scale = $('<div class="wpfw-preview-nps"></div>');
			for (var i = 0; i <= 10; i++) {
				$scale.append($('<span></span>').text(i));
			}
			var $preview = $('<div></div>').append($scale);
			if (field.nps_low_label || field.nps_high_label) {
				$preview.append(
					$('<div class="wpfw-preview-nps-labels"></div>').append(
						$('<span></span>').text(field.nps_low_label || ''),
						$('<span></span>').text(field.nps_high_label || '')
					)
				);
			}
			return $preview;
		},
		color: function (field) {
			var value = $.trim(field.default_value || '');
			var $swatch = $('<span class="wpfw-preview-swatch"></span>').attr('title', i18n.pickColour);
			if (/^#(?:[0-9a-f]{3}){1,2}$/i.test(value)) { // Only to colour the preview; the server validates.
				$swatch.css('background', value);
			}
			return $('<div class="wpfw-preview-color"></div>').append(
				$swatch,
				$('<input class="wpfw-preview-input" type="text" disabled tabindex="-1">')
					.attr('placeholder', field.placeholder || '')
					.val(value)
			);
		}
	}, window.wpfwEditorPreviews || {});

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	function getPath(obj, path) {
		return path.split('.').reduce(function (o, key) {
			return (o && typeof o === 'object' && o[key] !== undefined) ? o[key] : undefined;
		}, obj);
	}

	/** Set a nested value. Empty values ('' / false / null) are removed. */
	function setPath(obj, path, value) {
		var keys = path.split('.');
		var last = keys.pop();
		var target = obj;

		keys.forEach(function (key) {
			if (!target[key] || typeof target[key] !== 'object' || Array.isArray(target[key])) {
				target[key] = {};
			}
			target = target[key];
		});

		if (value === '' || value === false || value === null || value === undefined) {
			delete target[last];
		} else {
			target[last] = value;
		}
	}

	function isContainer(el) {
		return !!el && 'container' === el.type;
	}

	/** Field types that may only sit directly on the form, never in a column (Form Step). */
	function isTopLevelType(key) {
		return !!(types[key] && types[key].topLevel);
	}

	/** Form Steps on the form, in order (they are always top level). */
	function formSteps() {
		return state.fields.filter(function (el) {
			return el && 'form_step' === el.type;
		});
	}

	/** Number of the step a Form Step starts: the first one starts step 2. */
	function stepNumber(step) {
		return formSteps().indexOf(step) + 2;
	}

	/** Columns of a container (always arrays, even if the saved JSON was incomplete). */
	function columnsOf(container) {
		if (!Array.isArray(container.columns)) {
			container.columns = [];
		}
		container.columns.forEach(function (column) {
			if (!Array.isArray(column.fields)) {
				column.fields = [];
			}
		});
		return container.columns;
	}

	/** Call fn for every input field, including fields inside containers. */
	function eachInputField(fn) {
		state.fields.forEach(function (el) {
			if (isContainer(el)) {
				columnsOf(el).forEach(function (column) {
					column.fields.forEach(fn);
				});
			} else {
				fn(el);
			}
		});
	}

	/**
	 * Where is an element? Returns { list, index, path } or null.
	 * path matches the server's error keys: "2" (top level) or "2.1.0" (container > column > field).
	 */
	function locate(target) {
		var result = null;

		state.fields.forEach(function (el, i) {
			if (result) {
				return;
			}
			if (el === target) {
				result = { list: state.fields, index: i, path: String(i) };
				return;
			}
			if (isContainer(el)) {
				columnsOf(el).forEach(function (column, c) {
					var j = column.fields.indexOf(target);
					if (!result && j > -1) {
						result = { list: column.fields, index: j, path: i + '.' + c + '.' + j };
					}
				});
			}
		});

		return result;
	}

	function elementAtPath(path) {
		var parts = String(path).split('.').map(Number);
		var el = state.fields[parts[0]];

		if (3 === parts.length) {
			var column = isContainer(el) ? columnsOf(el)[parts[1]] : null;
			el = column ? column.fields[parts[2]] : null;
		}
		return el || null;
	}

	/** Unique field name like "email_2". alsoTaken: extra names to avoid. */
	function uniqueName(base, alsoTaken) {
		var taken = {};
		var i = 1;

		eachInputField(function (field) {
			if (field.name) {
				taken[String(field.name).toLowerCase()] = true;
			}
		});
		(alsoTaken || []).forEach(function (name) {
			taken[String(name).toLowerCase()] = true;
		});

		base = String(base || 'field').replace(/[^A-Za-z0-9_]/g, '_').replace(/_\d+$/, '');
		if (!/^[A-Za-z_]/.test(base)) {
			base = 'field_' + base;
		}

		while (taken[(base + '_' + i).toLowerCase()]) {
			i++;
		}
		return base + '_' + i;
	}

	/** Is this field type an input (has a name, is submitted)? Custom HTML is not. */
	function isInputType(type) {
		return !types[type] || false !== types[type].input;
	}

	function createField(type) {
		var field = $.extend(true, {}, types[type].defaults || {});
		field.type = type;

		if (isInputType(type)) {
			field.label = field.label || types[type].label;
			field.name = uniqueName(type);
		}
		return field;
	}

	function createContainer(key) {
		var count = containerTypes[key].columns;
		var columns = [];

		for (var i = 0; i < count; i++) {
			columns.push({ width: Math.round(10000 / count) / 100, fields: [] });
		}
		return { type: 'container', columns: columns };
	}

	/** New element from a palette key (field type or container type). */
	function createElement(key) {
		if (containerTypes[key]) {
			return createContainer(key);
		}
		return types[key] ? createField(key) : null;
	}

	function containerLabel(container) {
		var count = columnsOf(container).length;
		var label = i18n.container;

		$.each(containerTypes, function (key, def) {
			if (def.columns === count) {
				label = def.label;
				return false;
			}
		});
		return label;
	}

	/** Same drawing as wpfw_column_icon_svg() in PHP. */
	function columnIcon(count) {
		var svg = '<svg class="wpfw-col-icon" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">' +
			'<rect x="1.75" y="3.75" width="16.5" height="12.5" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.5"/>';

		for (var i = 1; i < count; i++) {
			var x = (1.75 + 16.5 * i / count).toFixed(2);
			svg += '<line x1="' + x + '" y1="3.75" x2="' + x + '" y2="16.25" stroke="currentColor" stroke-width="1.5"/>';
		}
		return svg + '</svg>';
	}

	function setDirty(dirty) {
		state.dirty = dirty;
		$saveButton.toggleClass('has-changes', dirty);
	}

	window.addEventListener('beforeunload', function (e) {
		if (state.dirty) {
			e.preventDefault();
			e.returnValue = '';
		}
	});

	/* ---------------------------------------------------------------------
	 * Canvas
	 * ------------------------------------------------------------------ */

	function register(el) {
		var uid = String(++uidCounter);
		uidMap[uid] = el;
		return uid;
	}

	function elementFromNode(node) {
		return uidMap[$(node).attr('data-uid')] || null;
	}

	function renderPreview(field) {
		if (previews[field.type]) {
			return previews[field.type](field);
		}

		var type = types[field.type];
		return $('<input class="wpfw-preview-input" disabled tabindex="-1">')
			.attr({ type: (type && type.input_type) || 'text', placeholder: field.placeholder || '' })
			.val(field.default_value || '');
	}

	function iconButton(action, label, icon, extraClass) {
		return $('<button type="button" class="wpfw-icon-btn"></button>')
			.addClass(extraClass || '')
			.attr({ 'data-action': action, title: label, 'aria-label': label })
			.append($('<span class="dashicons" aria-hidden="true"></span>').addClass(icon));
	}

	function itemActions() {
		return $('<div class="wpfw-canvas-actions"></div>').append(
			iconButton('settings', i18n.settings, 'dashicons-admin-generic'),
			iconButton('duplicate', i18n.duplicate, 'dashicons-admin-page'),
			iconButton('delete', i18n.delete, 'dashicons-trash', 'wpfw-icon-danger')
		);
	}

	function canvasItem(el, extraClass) {
		return $('<div class="wpfw-canvas-item" tabindex="0" role="button"></div>')
			.addClass(extraClass)
			.attr('data-uid', register(el))
			.toggleClass('is-selected', el === state.selected)
			.toggleClass('has-error', fieldErrors.has(el));
	}

	function renderField(field) {
		var isInput = isInputType(field.type);
		var $label = $('<div class="wpfw-canvas-label"></div>')
			.toggleClass('is-muted', !isInput)
			.text(isInput ? (field.label || field.name || '') : types[field.type].label);

		if (isInput && (getPath(field, 'rules.required') || (types[field.type] && types[field.type].required))) {
			$label.append(' ', $('<span class="wpfw-required" aria-hidden="true">*</span>'));
		}

		// Shown only when other answers match (Advanced tab > Conditional Logic).
		if (field.conditional_logic && field.conditional_logic.enabled) {
			$label.append(' ', $('<span class="wpfw-cond-badge dashicons dashicons-randomize" role="img"></span>').attr({ title: i18n.condBadge, 'aria-label': i18n.condBadge }));
		}

		// Header row: label on the left, action icons on the right (never on top of the field).
		var itemClass = 'wpfw-canvas-field' + (isTopLevelType(field.type) ? ' wpfw-canvas-top-level' : '') + ('form_step' === field.type ? ' wpfw-canvas-step' : '');
		var $item = canvasItem(field, itemClass).append(
			$('<div class="wpfw-item-head"></div>').append($label, itemActions()),
			renderPreview(field)
		);

		if (field.help_text) {
			$item.append($('<div class="wpfw-canvas-help"></div>').text(field.help_text));
		}

		return $item;
	}

	function renderContainer(container) {
		var columns = columnsOf(container);
		var $columns = $('<div class="wpfw-columns"></div>').attr('style', '--wpfw-cols:' + columns.length);

		columns.forEach(function (column) {
			var $list = $('<div class="wpfw-column-fields wpfw-sortable"></div>');

			column.fields.forEach(function (field) {
				$list.append(renderField(field));
			});
			if (!column.fields.length) {
				$list.append($('<div class="wpfw-column-empty"></div>').text(i18n.dropHere));
			}

			$columns.append($('<div class="wpfw-column"></div>').append($list));
		});

		return canvasItem(container, 'wpfw-canvas-container').append(
			$('<div class="wpfw-item-head wpfw-container-head"></div>').append(
				columnIcon(columns.length),
				$('<span class="wpfw-container-label"></span>').text(containerLabel(container)),
				itemActions()
			),
			$columns
		);
	}

	function renderCanvas() {
		uidMap = {};
		uidCounter = 0;
		$canvas.empty();

		if (!state.fields.length) {
			$canvas.append(
				$('<div class="wpfw-canvas-empty"></div>').append(
					'<span class="dashicons dashicons-plus-alt" aria-hidden="true"></span>',
					$('<p></p>').text(i18n.emptyCanvas)
				)
			);
		}

		// Multi-step form: name step 1 at the top (Form Steps name the steps after them).
		var steps = formSteps();
		if (steps.length && state.fields[0] !== steps[0]) {
			var firstTitle = $.trim(steps[0].step_first_title || '');
			$canvas.append(
				$('<div class="wpfw-canvas-step-start"></div>').text(i18n.stepN.replace('%d', 1) + (firstTitle ? ' \u00b7 ' + firstTitle : ''))
			);
		}

		state.fields.forEach(function (el) {
			$canvas.append(isContainer(el) ? renderContainer(el) : renderField(el));
		});

		$canvas.find('.wpfw-column-fields').sortable(sortableOptions);
	}

	/**
	 * Select an element on the canvas. If the settings panel is open, it switches to this element.
	 * Selecting nothing closes the settings panel.
	 */
	function selectElement(el, focusCanvas) {
		state.selected = el || null;
		renderCanvas();
		renderSettings();

		if (!state.selected) {
			closeSettings(false);
		}

		if (focusCanvas) {
			$canvas.find('.is-selected').trigger('focus');
		}
	}

	/* ---------------------------------------------------------------------
	 * Settings popup (gear icon on a canvas item)
	 *
	 * Changes apply live to the canvas behind the popup; "Save Form" stores them.
	 * ------------------------------------------------------------------ */

	var $settingsModal = $('#wpfw-settings-modal');
	var $formSettingsModal = $('#wpfw-form-settings-modal');
	var $submitItem = $('#wpfw-canvas-submit');

	/** Open the settings of an element, on the given tab (default: General). */
	function openSettings(el, tab) {
		closeFormSettings(false); // Only one popup at a time.
		state.settingsTab = tab || 'general';
		selectElement(el);
		state.settingsOpen = true;
		$settingsModal.prop('hidden', false);
		$('body').addClass('wpfw-modal-open');
		initWysiwyg(); // Needs the popup to be visible.

		$fieldSettings.find('input, textarea, select').filter(':visible').first().trigger('focus');
	}

	/** Close the popup; optionally move focus back to the element on the canvas. */
	function closeSettings(focusCanvas) {
		if (!state.settingsOpen) {
			return;
		}

		state.settingsOpen = false;
		removeWysiwyg();
		$settingsModal.prop('hidden', true);
		$('body').removeClass('wpfw-modal-open');

		if (focusCanvas) {
			$canvas.find('.is-selected').trigger('focus');
		}
	}

	$settingsModal.on('click', '[data-wpfw-settings-close]', function () {
		closeSettings(true);
	});

	// Esc closes the open popup; Tab keeps keyboard focus inside it (both popups).
	$(document).on('keydown', function (e) {
		var $modal = state.settingsOpen ? $settingsModal : (state.formSettingsOpen ? $formSettingsModal : null);

		if (!$modal) {
			return;
		}

		// WordPress' link dialog (visual editor) is open on top: Esc closes only that dialog.
		if ($('#wp-link-wrap').is(':visible')) {
			return;
		}

		if ('Escape' === e.key) {
			if (state.settingsOpen) {
				closeSettings(true);
			} else {
				closeFormSettings(true);
			}
			return;
		}

		if ('Tab' === e.key) {
			var $focusable = $modal.find('.wpfw-modal-dialog').find('button, input, textarea, select, a[href]').filter(':visible:not(:disabled)');
			var first = $focusable.first()[0];
			var last = $focusable.last()[0];

			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		}
	});

	/** Palette click: add at the end of the form. */
	function addElement(key) {
		var el = createElement(key);
		if (!el) {
			return;
		}

		state.fields.push(el);
		setDirty(true);
		selectElement(el);

		var $el = $canvas.find('.is-selected');
		if ($el.length) {
			$el[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function duplicateElement(el) {
		var location = locate(el);
		var copy = $.extend(true, {}, el);

		if (isContainer(copy)) {
			var newNames = [];
			columnsOf(copy).forEach(function (column) {
				column.fields.forEach(function (field) {
					if (field.name) {
						field.name = uniqueName(field.name, newNames);
						newNames.push(field.name);
					}
				});
			});
		} else if (copy.name) {
			copy.name = uniqueName(el.name);
		}

		location.list.splice(location.index + 1, 0, copy);
		setDirty(true);
		selectElement(copy);
	}

	function removeElement(el) {
		if (!window.confirm(isContainer(el) ? i18n.confirmDeleteContainer : i18n.confirmDeleteField)) {
			return;
		}

		var location = locate(el);
		location.list.splice(location.index, 1);

		// Keep the selection unless the removed element was (or contained) the selected one.
		var keep = state.selected && state.selected !== el && locate(state.selected);
		setDirty(true);
		selectElement(keep ? state.selected : null);
	}

	$canvas.on('click', '.wpfw-canvas-item', function (e) {
		// Only handle the innermost item (a field inside a container is also inside the container item).
		if ($(e.target).closest('.wpfw-canvas-item')[0] !== this) {
			return;
		}

		var el = elementFromNode(this);
		var action = $(e.target).closest('[data-action]').attr('data-action');

		if ('settings' === action) {
			openSettings(el);
		} else if ('delete' === action) {
			removeElement(el);
		} else if ('duplicate' === action) {
			duplicateElement(el);
		} else {
			selectElement(el, true);
		}
	});

	$canvas.on('keydown', '.wpfw-canvas-item', function (e) {
		if (e.target === this && ('Enter' === e.key || ' ' === e.key)) {
			e.preventDefault();
			selectElement(elementFromNode(this), true);
		}
	});

	/* ---------------------------------------------------------------------
	 * Drag & drop
	 *
	 * The main canvas and every container column are connected sortable lists.
	 * After a drop, the new order is read back from the DOM (syncFromDom).
	 * ------------------------------------------------------------------ */

	var syncTimer = null;

	function scheduleSync() {
		clearTimeout(syncTimer);
		syncTimer = setTimeout(syncFromDom, 0);
	}

	var sortableOptions = {
		items: '> .wpfw-canvas-item, > .wpfw-palette-item',
		cancel: '.wpfw-canvas-actions',
		connectWith: '.wpfw-sortable',
		placeholder: 'wpfw-sort-placeholder',
		tolerance: 'pointer',
		receive: function (e, ui) {
			// Containers and Form Steps can't go inside a column.
			if ($(this).hasClass('wpfw-column-fields') && (ui.item.hasClass('wpfw-canvas-container') || ui.item.hasClass('wpfw-canvas-top-level')) && ui.sender) {
				$(ui.sender).sortable('cancel');
			}
		},
		update: scheduleSync
	};

	$canvas.addClass('wpfw-sortable').sortable(sortableOptions);

	// While a container or a Form Step is dragged, columns stop accepting drops (so it can't land inside one).
	$canvas.on('mousedown', '.wpfw-canvas-container, .wpfw-canvas-top-level', function (e) {
		if ($(e.target).closest('.wpfw-canvas-item')[0] === this) {
			$canvas.find('.wpfw-column-fields').sortable('option', 'disabled', true);
		}
	});
	$(document).on('mouseup', function () {
		setTimeout(function () {
			$canvas.find('.wpfw-column-fields').sortable('option', 'disabled', false);
		}, 0);
	});

	/** Read a list (canvas or column) from the DOM into an array of elements. */
	function readList($list, inColumn, ctx) {
		var out = [];

		$list.children().each(function () {
			var $node = $(this);

			if ($node.hasClass('wpfw-canvas-item')) {
				var el = elementFromNode(this);
				if (!el) {
					return;
				}

				if (inColumn && isTopLevelType(el.type)) {
					ctx.misplaced.push(el); // Safety net: a Form Step dropped in a column goes back to the form.
					return;
				}

				if (isContainer(el)) {
					// Read the columns again: fields may have moved in or out.
					var oldColumns = columnsOf(el);
					el.columns = $node.find('> .wpfw-columns > .wpfw-column > .wpfw-column-fields').map(function (c) {
						return { width: (oldColumns[c] || {}).width, fields: readList($(this), true, ctx) };
					}).get();

					if (inColumn) {
						ctx.misplaced.push(el); // Safety net: never lose a container.
						return;
					}
				}
				out.push(el);
			} else if ($node.hasClass('wpfw-palette-item')) {
				var key = $node.attr('data-type');
				if (inColumn && (containerTypes[key] || isTopLevelType(key))) {
					return;
				}
				var created = createElement(key);
				if (created) {
					out.push(created);
					ctx.added = created;
				}
			}
		});

		return out;
	}

	function syncFromDom() {
		var ctx = { added: null, misplaced: [] };

		state.fields = readList($canvas, false, ctx).concat(ctx.misplaced);
		setDirty(true);
		selectElement(ctx.added || state.selected);
	}

	// Palette: click to add, or drag onto the canvas / into a column.
	$('.wpfw-palette-groups').on('click', '.wpfw-palette-item', function () {
		addElement($(this).attr('data-type'));
	});

	$('.wpfw-palette-item').not('.is-coming-soon').each(function () {
		var key = $(this).attr('data-type');
		var isContainerItem = !!containerTypes[key] || isTopLevelType(key); // Form only, not into columns.

		$(this).draggable({
			connectToSortable: isContainerItem ? '#wpfw-canvas' : '.wpfw-sortable',
			// jQuery UI ignores drags that start on a <button> by default ("cancel" option).
			// Palette items are buttons (for keyboard access), so allow dragging them.
			cancel: false,
			distance: 4, // A plain click still adds the item instead of starting a drag.
			helper: 'clone',
			revert: 'invalid',
			appendTo: 'body',
			zIndex: 100000,
			cursor: 'move'
		});
	});

	/* ---------------------------------------------------------------------
	 * Sidebar boxes (Form Header / Field Container / General Fields / Advanced Fields): an accordion.
	 * Only one box is open at a time (owner, 2026-12-15); clicking the open box closes it.
	 * The open box is remembered in this browser. Without a remembered box, the first field group opens.
	 * ------------------------------------------------------------------ */

	var OPEN_GROUP_KEY = 'wpfwPaletteOpen';
	var $paletteGroups = $('.wpfw-palette-group');

	function setGroupOpen($group, open) {
		$group.toggleClass('is-collapsed', !open);
		$group.find('.wpfw-palette-group-toggle').attr('aria-expanded', open ? 'true' : 'false');
		$group.find('.wpfw-palette').prop('hidden', !open);
	}

	/** Open one box and close all others ($group empty = close all). Remembers the choice. */
	function openOnlyGroup($group) {
		$paletteGroups.each(function () {
			setGroupOpen($(this), $group.length > 0 && this === $group.get(0));
		});

		try {
			window.localStorage.setItem(OPEN_GROUP_KEY, $group.length ? $group.attr('data-group') : '');
			window.localStorage.removeItem('wpfwPaletteCollapsed'); // Old setting (boxes opened one by one).
		} catch (err) {
			// Storage unavailable: the choice just isn't remembered.
		}
	}

	(function () {
		var remembered = null;
		try {
			remembered = window.localStorage.getItem(OPEN_GROUP_KEY);
		} catch (err) {
			remembered = null;
		}

		var $start = null === remembered
			? $paletteGroups.not('[data-group="form_header"]').first() // First visit: the first field group.
			: $paletteGroups.filter(function () {
				return $(this).attr('data-group') === remembered;
			});

		$paletteGroups.each(function () {
			setGroupOpen($(this), $start.length > 0 && this === $start.get(0));
		});
	}());

	$('.wpfw-palette-groups').on('click', '.wpfw-palette-group-toggle', function () {
		var $group = $(this).closest('.wpfw-palette-group');

		openOnlyGroup($group.hasClass('is-collapsed') ? $group : $());
	});

	/* ---------------------------------------------------------------------
	 * Element settings (popup)
	 *
	 * Fields:     header = icon + field label + type badge; body = tabs (General / Validation / Advanced),
	 *             each with the controls listed for that field type in PHP (wpfw_field_types() "settings").
	 * Containers: one list of controls (data.containerSettings), no tabs.
	 * ------------------------------------------------------------------ */

	/** Settings of a field type per tab: { general: [...], validation: [...] }. */
	function settingGroupsFor(el) {
		var settings = types[el.type] ? types[el.type].settings : {};
		return Array.isArray(settings) ? { general: settings } : (settings || {});
	}

	/** Tabs that have controls for this field (plus "always show" tabs), each with its setting keys. */
	function settingTabsFor(el) {
		var groups = settingGroupsFor(el);

		return (data.settingTabs || []).map(function (tab) {
			var keys = (groups[tab.key] || []).filter(function (key) {
				// 'first_only' settings (e.g. the progress indicator) belong to the first element of the type only.
				return !!controls[key] && !(controls[key].first_only && !isFirstOfType(el));
			});
			return { key: tab.key, label: tab.label, keys: keys, alwaysShow: tab.alwaysShow };
		}).filter(function (tab) {
			return tab.keys.length || tab.alwaysShow;
		});
	}

	/** Is this the first top-level element of its type (e.g. the first Form Step)? */
	function isFirstOfType(el) {
		for (var i = 0; i < state.fields.length; i++) {
			if (state.fields[i] && state.fields[i].type === el.type) {
				return state.fields[i] === el;
			}
		}
		return false;
	}

	/** First tab that contains one of these errors (to open after a failed save). */
	function tabWithError(el, errors) {
		var found = null;
		settingTabsFor(el).forEach(function (tab) {
			if (!found && tab.keys.some(function (key) { return errors && errors[key]; })) {
				found = tab.key;
			}
		});
		return found;
	}

	/** Popup header: icon + field label (or container name) + type badge. */
	function updateSettingsHeader(el) {
		var $icon = $('#wpfw-settings-icon').empty();
		var $title = $('#wpfw-settings-title');
		var $badge = $('#wpfw-settings-badge').text('').prop('hidden', true);

		if (!el) {
			$title.text(i18n.fieldSettings);
			return;
		}

		if (isContainer(el)) {
			$title.text(i18n.containerSettings);
			return;
		}

		var type = types[el.type];
		if (!type) {
			$title.text(i18n.fieldSettings);
			return;
		}

		$icon.append($('<span class="dashicons"></span>').addClass(type.icon));

		if (isInputType(el.type)) {
			$title.text(el.label || type.label);
			$badge.text(type.label).prop('hidden', false);
		} else {
			$title.text(type.label); // Custom HTML has no label.
		}
	}

	/** One setting control (label + input + help + error). */
	function renderControl(el, key, errors) {
		var control = controls[key];
		var id = 'wpfw-field-setting-' + key;
		var value = getPath(el, control.path);
		var $wrap = $('<div class="wpfw-admin-field"></div>')
			.attr('data-setting', key)
			.toggleClass('has-error', !!errors[key]);
		var $input;

		if ('options' === control.type) {
			renderOptionsControl($wrap, el, control);
		} else if ('conditions' === control.type) {
			renderConditionsControl($wrap, el, control);
		} else if ('toggle' === control.type) {
			$input = $('<input type="checkbox">').attr('id', id).prop('checked', !!value);
			$wrap.append(
				$('<label class="wpfw-switch"></label>').append(
					$input,
					'<span class="wpfw-switch-slider" aria-hidden="true"></span>',
					$('<span class="wpfw-status-label"></span>').text(control.label)
				)
			);
		} else {
			$wrap.append($('<label class="wpfw-admin-label"></label>').attr('for', id).text(control.label));
			if ('html' === control.type) {
				$input = $('<textarea class="wpfw-control wpfw-code" rows="8" spellcheck="false"></textarea>');
			} else if ('textarea' === control.type) {
				$input = $('<textarea class="wpfw-control" rows="3"></textarea>');
			} else if ('wysiwyg' === control.type) {
				// Becomes WordPress' visual editor once visible (initWysiwyg); stays a plain textarea without it.
				$input = $('<textarea class="wpfw-control" rows="6" data-wysiwyg></textarea>');
			} else if ('select' === control.type) {
				$input = $('<select class="wpfw-control"></select>');
				$.each(control.options || {}, function (optionValue, optionLabel) {
					$input.append($('<option></option>').val(optionValue).text(optionLabel));
				});
				if (value === undefined || !(control.options || {}).hasOwnProperty(value)) {
					value = Object.keys(control.options || {})[0]; // Same as the server's default.
				}
			} else if ('number' === control.type) {
				$input = $('<input class="wpfw-control" type="number" step="any">');
			} else if ('regex' === control.type) {
				$input = $('<input class="wpfw-control wpfw-code" type="text" spellcheck="false" autocomplete="off">');
			} else {
				$input = $('<input class="wpfw-control" type="text">');
			}
			$input.attr('id', id).val(value === undefined ? '' : value);
			$wrap.append($input);
		}

		if ($input) {
			$input.attr('data-key', key);
		}

		if (control.help) {
			$wrap.append($('<p class="wpfw-help"></p>').text(control.help));
		}

		$wrap.append($('<div class="wpfw-field-error" role="alert"></div>').text(errors[key] || ''));
		return $wrap;
	}

	/** Errors that have no visible control (e.g. the hidden field name): shown at the top of the popup. */
	function renderOtherErrors(errors, shownKeys) {
		var messages = [];
		$.each(errors, function (key, message) {
			if ('_element' === key || -1 === shownKeys.indexOf(key)) {
				messages.push(message);
			}
		});

		if (!messages.length) {
			return null;
		}

		var $alert = $('<div class="wpfw-settings-alert" role="alert"></div>');
		messages.forEach(function (message) {
			$alert.append($('<p></p>').text(message));
		});
		return $alert;
	}

	function renderSettings() {
		var el = state.selected;

		removeWysiwyg(); // Before the textareas they replace are removed.
		$fieldSettings.empty();
		updateSettingsHeader(el);

		// Fields get tabs and a fixed popup height (see .has-tabs in form-editor.css); containers don't.
		$settingsModal.toggleClass('has-tabs', !!el && !isContainer(el) && !!types[el.type]);

		if (!el) {
			$fieldSettings.append($('<p class="wpfw-settings-empty"></p>').text(i18n.selectField));
			return;
		}

		var errors = fieldErrors.get(el) || {};

		// Type no longer registered (e.g. the add-on that provided it was removed).
		if (!isContainer(el) && !types[el.type]) {
			$fieldSettings.append($('<p class="wpfw-settings-empty wpfw-field-error"></p>').text(errors._element || i18n.unknownType));
			return;
		}

		// Containers: a simple list, no tabs.
		if (isContainer(el)) {
			var containerKeys = (data.containerSettings || []).filter(function (key) {
				return !!controls[key];
			});

			$fieldSettings.append(
				$('<div class="wpfw-settings-type"></div>').append(columnIcon(columnsOf(el).length), $('<span></span>').text(containerLabel(el))),
				renderOtherErrors(errors, containerKeys)
			);
			containerKeys.forEach(function (key) {
				$fieldSettings.append(renderControl(el, key, errors));
			});
			updateDependentSettings(el);
			return;
		}

		// Fields: tabs.
		var tabs = settingTabsFor(el);
		var shownKeys = [];

		if (!tabs.some(function (tab) { return tab.key === state.settingsTab; })) {
			state.settingsTab = tabs.length ? tabs[0].key : null;
		}

		var $nav = $('<div class="wpfw-settings-tabs" role="tablist"></div>').attr('aria-label', i18n.fieldSettings);
		var $panels = $('<div class="wpfw-settings-panels"></div>');

		tabs.forEach(function (tab) {
			var active = tab.key === state.settingsTab;
			var hasError = tab.keys.some(function (key) { return !!errors[key]; });

			shownKeys = shownKeys.concat(tab.keys);

			$nav.append(
				$('<button type="button" role="tab" class="wpfw-settings-tab"></button>')
					.attr({
						id: 'wpfw-settings-tab-' + tab.key,
						'data-settings-tab': tab.key,
						'aria-controls': 'wpfw-settings-panel-' + tab.key,
						'aria-selected': active ? 'true' : 'false',
						tabindex: active ? '0' : '-1'
					})
					.toggleClass('is-active', active)
					.toggleClass('has-error', hasError)
					.text(tab.label)
			);

			var $panel = $('<div class="wpfw-settings-panel" role="tabpanel"></div>')
				.attr({
					id: 'wpfw-settings-panel-' + tab.key,
					'data-settings-panel': tab.key,
					'aria-labelledby': 'wpfw-settings-tab-' + tab.key
				})
				.prop('hidden', !active);

			if (!tab.keys.length) {
				$panel.append($('<p class="wpfw-settings-empty"></p>').text(i18n.noSettingsInTab));
			}
			tab.keys.forEach(function (key) {
				$panel.append(renderControl(el, key, errors));
			});

			$panels.append($panel);
		});

		$fieldSettings.append(
			renderOtherErrors(errors, shownKeys),
			// Until the multi-step front end is built: say that the website still shows one page.
			'form_step' === el.type ? $('<p class="wpfw-settings-note"></p>').text(i18n.stepWebsiteSoon) : null,
			$nav,
			$panels
		);
		updateDependentSettings(el);
		initWysiwyg();
	}

	/* ---------------------------------------------------------------------
	 * Visual editor for "wysiwyg" settings (e.g. Terms & Conditions text), using WordPress' bundled TinyMCE
	 * (wp_enqueue_editor() in admin/form-editor.php). Started only when its textarea is visible (open popup,
	 * active tab), and removed before the popup is re-rendered or closed. Every change is copied back into the
	 * textarea and sent through the normal "input" handler, so saving works the same as for other settings.
	 * ------------------------------------------------------------------ */

	var wysiwygIds = [];

	function canUseWysiwyg() {
		return !!(window.wp && window.wp.editor && window.wp.editor.initialize && window.tinymce);
	}

	function removeWysiwyg() {
		wysiwygIds.forEach(function (id) {
			try {
				window.wp.editor.remove(id);
			} catch (err) {
				// Already gone.
			}
		});
		wysiwygIds = [];
	}

	function initWysiwyg() {
		if (!state.settingsOpen || !canUseWysiwyg()) {
			return;
		}

		$fieldSettings.find('textarea[data-wysiwyg]').filter(':visible').each(function () {
			if (-1 !== wysiwygIds.indexOf(this.id)) {
				return;
			}
			wysiwygIds.push(this.id);

			window.wp.editor.initialize(this.id, {
				tinymce: {
					wpautop: false,
					forced_root_block: false, // Inline text (it sits next to a checkbox): Enter adds <br>, no <p>.
					toolbar1: 'bold,italic,underline,link,unlink,undo,redo',
					toolbar2: '',
					height: 120
				},
				quicktags: { buttons: 'strong,em,link' },
				mediaButtons: false
			});
		});
	}

	// Visual mode: copy the content into the textarea on every change. (Text mode is the textarea itself.)
	$(document).on('tinymce-editor-init', function (event, editor) {
		if (-1 === wysiwygIds.indexOf(editor.id)) {
			return;
		}
		editor.on('change keyup input undo redo', function () {
			editor.save();
			$('#' + editor.id).trigger('input');
		});
	});

	/** Switch tab without re-rendering (keeps what is typed and the scroll position). */
	function switchSettingsTab(key, focusTab) {
		state.settingsTab = key;

		$fieldSettings.find('[data-settings-tab]').each(function () {
			var active = $(this).attr('data-settings-tab') === key;
			$(this).toggleClass('is-active', active).attr({ 'aria-selected': active ? 'true' : 'false', tabindex: active ? '0' : '-1' });
			if (active && focusTab) {
				$(this).trigger('focus');
			}
		});
		$fieldSettings.find('[data-settings-panel]').each(function () {
			$(this).prop('hidden', $(this).attr('data-settings-panel') !== key);
		});
		initWysiwyg(); // An editor on the tab that just became visible.
	}

	$fieldSettings.on('click', '[data-settings-tab]', function () {
		switchSettingsTab($(this).attr('data-settings-tab'));
	});

	// Keyboard: Left/Right/Home/End move between tabs.
	$fieldSettings.on('keydown', '[data-settings-tab]', function (e) {
		var $tabs = $fieldSettings.find('[data-settings-tab]');
		var index = $tabs.index(this);
		var next = null;

		if ('ArrowRight' === e.key) {
			next = (index + 1) % $tabs.length;
		} else if ('ArrowLeft' === e.key) {
			next = (index - 1 + $tabs.length) % $tabs.length;
		} else if ('Home' === e.key) {
			next = 0;
		} else if ('End' === e.key) {
			next = $tabs.length - 1;
		}

		if (null !== next) {
			e.preventDefault();
			switchSettingsTab($tabs.eq(next).attr('data-settings-tab'), true);
		}
	});

	/**
	 * Options editor (Dropdown / Radio / Checkboxes): one row per option with Label + Value,
	 * drag handle to reorder, remove button, and "Add Option".
	 */
	function renderOptionsControl($wrap, el, control) {
		if (!Array.isArray(el.options)) {
			el.options = [];
		}

		var $list = $('<div class="wpfw-options-list"></div>');

		el.options.forEach(function (option, index) {
			$list.append(
				$('<div class="wpfw-option-row"></div>').attr('data-index', index).append(
					$('<span class="wpfw-option-handle dashicons dashicons-menu"></span>').attr({ title: i18n.dragOption, 'aria-hidden': 'true' }),
					$('<input type="text" class="wpfw-control" data-option-key="label">')
						.attr({ placeholder: i18n.optionLabel, 'aria-label': i18n.optionLabel })
						.val(option.label || ''),
					$('<input type="text" class="wpfw-control" data-option-key="value">')
						.attr({ placeholder: i18n.optionValue, 'aria-label': i18n.optionValue })
						.val(option.value || ''),
					iconButton('remove-option', i18n.removeOption, 'dashicons-no-alt', 'wpfw-icon-danger')
				)
			);
		});

		$wrap.append(
			$('<span class="wpfw-admin-label"></span>').text(control.label),
			$('<div class="wpfw-option-head"></div>').append(
				$('<span></span>').text(i18n.optionLabel),
				$('<span></span>').text(i18n.optionValue)
			),
			$list,
			$('<button type="button" class="button button-primary wpfw-btn wpfw-add-option"></button>').append(
				'<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ',
				document.createTextNode(i18n.addOption)
			)
		);

		$list.sortable({
			handle: '.wpfw-option-handle',
			axis: 'y',
			update: function () {
				var options = el.options;
				el.options = $list.children().map(function () {
					return options[parseInt($(this).attr('data-index'), 10)];
				}).get();
				optionsChanged(false);
			}
		});
	}

	/** After an options change: clear its error, mark unsaved, refresh. */
	function optionsChanged(keepSettingsPanel) {
		clearSettingError(state.selected, 'options');
		setDirty(true);
		renderCanvas();
		if (!keepSettingsPanel) {
			setTimeout(renderSettings, 0); // Not inside a sortable callback.
		}
	}

	function clearSettingError(el, key) {
		var errors = el ? fieldErrors.get(el) : null;
		if (errors && errors[key]) {
			delete errors[key];
			if ($.isEmptyObject(errors)) {
				fieldErrors.delete(el);
			}
			$fieldSettings.find('[data-setting="' + key + '"]').removeClass('has-error').find('.wpfw-field-error').first().text('');
		}
	}

	// Typing in an option: update the state but keep the settings panel (and the cursor) as is.
	$fieldSettings.on('input', '[data-option-key]', function () {
		var el = state.selected;
		var index = parseInt($(this).closest('.wpfw-option-row').attr('data-index'), 10);

		if (el && el.options && el.options[index]) {
			el.options[index][$(this).attr('data-option-key')] = $(this).val();
			optionsChanged(true);
		}
	});

	$fieldSettings.on('click', '.wpfw-add-option', function () {
		var el = state.selected;
		if (!el) {
			return;
		}

		el.options = Array.isArray(el.options) ? el.options : [];
		el.options.push({ label: i18n.optionN.replace('%d', el.options.length + 1), value: '' });
		optionsChanged(true);
		renderSettings();
		$fieldSettings.find('.wpfw-option-row').last().find('[data-option-key="label"]').trigger('focus').trigger('select');
	});

	$fieldSettings.on('click', '[data-action="remove-option"]', function () {
		var el = state.selected;
		var index = parseInt($(this).closest('.wpfw-option-row').attr('data-index'), 10);

		if (el && Array.isArray(el.options)) {
			el.options.splice(index, 1);
			optionsChanged(true);
			renderSettings();
		}
	});

	/* ---------------------------------------------------------------------
	 * Conditional Logic (Advanced tab): show the field only when other answers match.
	 *
	 * Stored as el.conditional_logic = { enabled, match: 'any'|'all', rules: [{ field, operator, value }] }.
	 * Checked again when the form is saved, and used on the website and on submit (includes/conditions.php).
	 * ------------------------------------------------------------------ */

	var cond = data.conditions || { operators: {}, noValue: [], excludedSources: [] };

	/** The field's conditional logic object (created when missing). */
	function conditionalLogicOf(el) {
		var logic = el.conditional_logic;
		if (!logic || 'object' !== typeof logic || Array.isArray(logic)) {
			logic = el.conditional_logic = { enabled: false, match: 'any', rules: [] };
		}
		if (!Array.isArray(logic.rules)) {
			logic.rules = [];
		}
		return logic;
	}

	/** Fields a condition can compare: every other input field, except types like File Upload. */
	function conditionSources(el) {
		var list = [];
		eachInputField(function (field) {
			if (field !== el && field.name && isInputType(field.type) && -1 === (cond.excludedSources || []).indexOf(field.type)) {
				list.push(field);
			}
		});
		return list;
	}

	/** The answers a field can have (Dropdown, Radio, Checkboxes, Rating, NPS, agreements), or null for free text. */
	function conditionChoices(field) {
		var type = types[field.type] || {};
		var list = [];
		var i;

		if (type.agreement) {
			return [{ value: 'accepted', label: i18n.accepted }];
		}
		if ('rating' === field.type) {
			var max = Math.min(10, Math.max(2, parseInt(field.max_rating, 10) || 5));
			for (i = 1; i <= max; i++) {
				list.push({ value: String(i), label: i18n.ratingOf.replace('%1$d', i).replace('%2$d', max) });
			}
			return list;
		}
		if ('nps' === field.type) {
			for (i = 0; i <= 10; i++) {
				list.push({ value: String(i), label: String(i) });
			}
			return list;
		}
		if (Array.isArray(field.options) && field.options.length) {
			field.options.forEach(function (option) {
				var value = String(undefined !== option.value && '' !== option.value ? option.value : (option.label || ''));
				if ('' !== value) {
					list.push({ value: value, label: String(option.label || value) });
				}
			});
			return list.length ? list : null;
		}
		return null;
	}

	function renderConditionsControl($wrap, el, control) {
		var logic = conditionalLogicOf(el);
		var sources = conditionSources(el);

		$wrap.addClass('wpfw-conditions').append(
			$('<label class="wpfw-switch"></label>').append(
				$('<input type="checkbox" data-cond="enabled">').attr('id', 'wpfw-field-setting-conditional_logic').prop('checked', !!logic.enabled),
				'<span class="wpfw-switch-slider" aria-hidden="true"></span>',
				$('<span class="wpfw-status-label"></span>').text(control.label)
			)
		);

		var $body = $('<div class="wpfw-cond-body"></div>').prop('hidden', !logic.enabled);
		$wrap.append($body);

		if (!sources.length && !logic.rules.length) {
			$body.append($('<p class="wpfw-help"></p>').text(i18n.condNoFields));
			return;
		}

		// "Show this field if [any|all] of these conditions match:"
		var $match = $('<select class="wpfw-control wpfw-cond-match" data-cond="match"></select>')
			.attr('aria-label', i18n.condMatch)
			.append(new Option(i18n.condAny, 'any'), new Option(i18n.condAll, 'all'))
			.val('all' === logic.match ? 'all' : 'any');
		var intro = String(i18n.condIntro).split('%s');

		var $rules = $('<div class="wpfw-cond-rules"></div>');
		logic.rules.forEach(function (rule, index) {
			$rules.append(renderConditionRow(rule, index, sources));
		});

		$body.append(
			$('<div class="wpfw-cond-intro"></div>').append(document.createTextNode(intro[0] || ''), $match, document.createTextNode(intro[1] || '')),
			$rules,
			$('<button type="button" class="button button-primary wpfw-btn wpfw-add-condition"></button>').append(
				'<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ',
				document.createTextNode(i18n.condAdd)
			)
		);
	}

	/** One condition: [field] [comparison] [value] [remove]. */
	function renderConditionRow(rule, index, sources) {
		var source = null;
		var $field = $('<select class="wpfw-control" data-cond-key="field"></select>')
			.attr('aria-label', i18n.condField)
			.append(new Option(i18n.condSelectField, ''));

		sources.forEach(function (field) {
			$field.append(new Option(field.label || field.name, field.name));
			if (field.name === rule.field) {
				source = field;
			}
		});
		if (rule.field && !source) {
			$field.append(new Option(i18n.condMissingField + ' ' + rule.field, rule.field)); // Deleted since: save shows an error.
		}
		$field.val(rule.field || '');

		var $operator = $('<select class="wpfw-control" data-cond-key="operator"></select>').attr('aria-label', i18n.condOperator);
		$.each(cond.operators || {}, function (key, label) {
			$operator.append(new Option(label, key));
		});
		$operator.val(rule.operator && cond.operators[rule.operator] ? rule.operator : '=');

		var choices = source ? conditionChoices(source) : null;
		var $value;
		if (choices) {
			$value = $('<select class="wpfw-control" data-cond-key="value"></select>').append(new Option(i18n.selectPlaceholder, ''));
			choices.forEach(function (choice) {
				$value.append(new Option(choice.label, choice.value));
			});
			if (rule.value && !choices.some(function (choice) { return choice.value === rule.value; })) {
				$value.append(new Option(rule.value, rule.value)); // An option that was renamed or removed since.
			}
			$value.val(rule.value || '');
		} else {
			$value = $('<input type="text" class="wpfw-control" data-cond-key="value">').val(rule.value || '');
		}
		$value.attr('aria-label', i18n.condValue);

		return $('<div class="wpfw-cond-row"></div>').attr('data-index', index).append(
			$field,
			$operator,
			$('<span class="wpfw-cond-value"></span>').prop('hidden', -1 !== (cond.noValue || []).indexOf($operator.val())).append($value),
			iconButton('remove-condition', i18n.condRemove, 'dashicons-no-alt', 'wpfw-icon-danger')
		);
	}

	/** After a change: clear the error, mark unsaved, update the canvas badge; rebuild the popup if needed. */
	function conditionsChanged(el, rerender, focusSelector) {
		clearSettingError(el, 'conditional_logic');
		setDirty(true);
		renderCanvas();
		if (rerender) {
			renderSettings();
			if (focusSelector) {
				$fieldSettings.find(focusSelector).first().trigger('focus');
			}
		}
	}

	$fieldSettings.on('change', '[data-cond="enabled"]', function () {
		var el = state.selected;
		if (!el) {
			return;
		}
		var logic = conditionalLogicOf(el);
		logic.enabled = this.checked;
		if (logic.enabled && !logic.rules.length) {
			logic.rules.push({ field: '', operator: '=', value: '' });
		}
		conditionsChanged(el, true, '[data-cond="enabled"]');
	});

	$fieldSettings.on('change', '[data-cond="match"]', function () {
		var el = state.selected;
		if (el) {
			conditionalLogicOf(el).match = 'all' === $(this).val() ? 'all' : 'any';
			conditionsChanged(el, false);
		}
	});

	$fieldSettings.on('input change', '[data-cond-key]', function (e) {
		var el = state.selected;
		if (!el) {
			return;
		}
		var key = $(this).attr('data-cond-key');
		var index = parseInt($(this).closest('.wpfw-cond-row').attr('data-index'), 10);
		var rule = conditionalLogicOf(el).rules[index];
		if (!rule) {
			return;
		}

		rule[key] = String($(this).val() || '');
		if ('field' === key) {
			rule.value = ''; // Another field has other answers.
		}

		// A new field or comparison changes the value box (list of answers, or none): rebuild on "change".
		var rerender = 'value' !== key && 'change' === e.type;
		conditionsChanged(el, rerender, rerender ? '.wpfw-cond-row[data-index="' + index + '"] [data-cond-key="' + key + '"]' : null);
	});

	$fieldSettings.on('click', '.wpfw-add-condition', function () {
		var el = state.selected;
		if (el) {
			conditionalLogicOf(el).rules.push({ field: '', operator: '=', value: '' });
			conditionsChanged(el, true, '.wpfw-cond-row:last [data-cond-key="field"]');
		}
	});

	$fieldSettings.on('click', '[data-action="remove-condition"]', function () {
		var el = state.selected;
		if (!el) {
			return;
		}
		var logic = conditionalLogicOf(el);
		logic.rules.splice(parseInt($(this).closest('.wpfw-cond-row').attr('data-index'), 10), 1);
		if (!logic.rules.length) {
			logic.enabled = false; // Nothing left to check.
		}
		conditionsChanged(el, true, logic.rules.length ? '.wpfw-add-condition' : '[data-cond="enabled"]');
	});

	/** Show/hide controls that have "show_if". */
	function updateDependentSettings(el) {
		$fieldSettings.find('[data-setting]').each(function () {
			var control = controls[$(this).attr('data-setting')];
			if (control && control.show_if) {
				$(this).prop('hidden', !getPath(el, control.show_if));
			}
		});
	}

	$fieldSettings.on('input change', '[data-key]', function () {
		var el = state.selected;
		if (!el) {
			return;
		}

		var key = $(this).attr('data-key');
		var control = controls[key];
		var value = ('toggle' === control.type) ? this.checked : $(this).val();

		setPath(el, control.path, value);
		clearSettingError(el, key); // Clear this setting's error once it's edited.

		if ('label' === key) {
			updateSettingsHeader(el); // The popup title is the field label.
		}

		updateDependentSettings(el);
		setDirty(true);
		renderCanvas();
	});

	/* ---------------------------------------------------------------------
	 * "Submit Button" popup (form settings)
	 *
	 * The popup's HTML is in admin/views/form-edit.php. Changes apply live
	 * (e.g. the button text on the canvas); "Save Form" stores them.
	 * ------------------------------------------------------------------ */

	function openFormSettings() {
		closeSettings(false); // Only one popup at a time.
		selectElement(null);

		state.formSettingsOpen = true;
		$formSettingsModal.prop('hidden', false);
		$('body').addClass('wpfw-modal-open');
		$submitItem.addClass('is-selected');

		// Focus the first field with an error, or else the first field.
		var $error = $formSettingsModal.find('.has-error').find('input, textarea').filter(':visible').first();
		($error.length ? $error : $formSettingsModal.find('input, textarea').filter(':visible').first()).trigger('focus');
	}

	function closeFormSettings(focusItem) {
		if (!state.formSettingsOpen) {
			return;
		}

		state.formSettingsOpen = false;
		$formSettingsModal.prop('hidden', true);
		$('body').removeClass('wpfw-modal-open');
		$submitItem.removeClass('is-selected');

		if (focusItem) {
			$submitItem.trigger('focus');
		}
	}

	// The whole Submit Button item opens the popup (the gear icon is inside it).
	$submitItem.on('click', function () {
		openFormSettings();
	});

	$submitItem.on('keydown', function (e) {
		if (e.target === this && ('Enter' === e.key || ' ' === e.key)) {
			e.preventDefault();
			openFormSettings();
		}
	});

	$formSettingsModal.on('click', '[data-wpfw-form-settings-close]', function () {
		closeFormSettings(true);
	});

	/* ---------------------------------------------------------------------
	 * Form title + form settings
	 * ------------------------------------------------------------------ */

	/** Red outline on the Submit Button item while its popup has errors. */
	function updateSubmitItemError() {
		$submitItem.toggleClass('has-error', $formSettingsModal.find('[data-form-field].has-error').length > 0);
	}

	function clearFormError(key) {
		$('[data-form-field="' + key + '"]').removeClass('has-error').find('.wpfw-field-error').text('');
		updateSubmitItemError();
	}

	function showFormErrors(errors) {
		$('[data-form-field]').removeClass('has-error').find('.wpfw-field-error').text('');
		$.each(errors, function (key, message) {
			$('[data-form-field="' + key + '"]').addClass('has-error').find('.wpfw-field-error').text(message);
		});
		updateSubmitItemError();
	}

	/** Do any of these errors belong to a setting inside the Submit Button popup? */
	function hasFormSettingsErrors(errors) {
		return Object.keys(errors).some(function (key) {
			return $formSettingsModal.find('[data-form-field="' + key + '"]').length > 0;
		});
	}

	/* ---------------------------------------------------------------------
	 * Form Header (sidebar section): heading + text above the form, previewed on the canvas.
	 * ------------------------------------------------------------------ */

	var $headerGroup = $('.wpfw-header-group');
	var $canvasHeader = $('#wpfw-canvas-header');

	/** Copy the sidebar fields into the canvas preview; hide parts (or all of it) when empty. */
	function updateHeaderPreview() {
		var heading = $.trim($('#wpfw-setting-form-heading').val() || '');
		var content = $.trim($('#wpfw-setting-form-content').val() || '');

		$('#wpfw-preview-heading').text(heading).prop('hidden', '' === heading);
		$('#wpfw-preview-content').text(content).prop('hidden', '' === content);
		$canvasHeader.prop('hidden', '' === heading && '' === content);
	}

	/** Open the Form Header section and focus a field (the first one with an error, else the heading). */
	function focusHeaderSettings() {
		var $error = $headerGroup.find('.has-error').find('input, textarea').first();

		openOnlyGroup($headerGroup);
		($error.length ? $error : $('#wpfw-setting-form-heading')).trigger('focus');
	}

	$canvasHeader.on('click', focusHeaderSettings).on('keydown', function (e) {
		if ('Enter' === e.key || ' ' === e.key) {
			e.preventDefault();
			focusHeaderSettings();
		}
	});

	function collectSettings() {
		var settings = {};
		$('[data-form-setting]').each(function () {
			var $el = $(this);
			var key = $el.attr('data-form-setting');
			if ($el.is(':radio')) {
				if ($el.is(':checked')) {
					settings[key] = $el.val();
				}
			} else {
				settings[key] = $el.val();
			}
		});
		return settings;
	}

	$title.on('input', function () {
		setDirty(true);
		clearFormError('title');
	});

	$('[data-form-setting]').on('input change', function () {
		var key = $(this).attr('data-form-setting');

		setDirty(true);
		clearFormError(key);

		if ('submit_text' === key) {
			$('#wpfw-preview-submit').text($(this).val() || i18n.submit);
		}
		if ('form_heading' === key || 'form_content' === key) {
			updateHeaderPreview();
		}
	});

	/* ---------------------------------------------------------------------
	 * Save
	 * ------------------------------------------------------------------ */

	function setSaving(saving) {
		state.saving = saving;
		$saveButton.prop('disabled', saving).toggleClass('is-busy', saving)
			.find('.wpfw-save-label').text(saving ? i18n.saving : i18n.save);
	}

	function save() {
		if (state.saving) {
			return;
		}

		setSaving(true);

		utils.send('wpfw_save_form', {
			form_id: data.formId,
			title: $title.val(),
			fields: JSON.stringify(state.fields),
			settings: JSON.stringify(collectSettings())
		})
			.done(function (res) {
				var selectedLocation = state.selected ? locate(state.selected) : null;

				// Use the server-sanitized structure from now on.
				state.fields = Array.isArray(res.fields) ? res.fields : [];
				state.selected = selectedLocation ? elementAtPath(selectedLocation.path) : null;
				fieldErrors = new WeakMap();

				showFormErrors({});
				setDirty(false);
				renderCanvas();
				renderSettings();
				utils.toast(res.message);
			})
			.fail(function (res) {
				var formErrors = res.errors || {};
				var firstErrorElement = null;

				fieldErrors = new WeakMap();
				$.each(res.field_errors || {}, function (path, errors) {
					var el = elementAtPath(path);
					if (el) {
						fieldErrors.set(el, errors);
						firstErrorElement = firstErrorElement || el;
					}
				});

				showFormErrors(formErrors);

				// Show the first error: a field's popup, else the Submit Button popup, else the Form Header section.
				if (firstErrorElement) {
					openSettings(firstErrorElement, tabWithError(firstErrorElement, fieldErrors.get(firstErrorElement)));
				} else {
					renderCanvas();
					renderSettings();
					if (hasFormSettingsErrors(formErrors)) {
						openFormSettings();
					} else if ($headerGroup.find('.has-error').length) {
						focusHeaderSettings();
					}
				}

				utils.toast(res.message || i18n.error, 'error');
			})
			.always(function () {
				setSaving(false);
			});
	}

	$saveButton.on('click', save);

	// Ctrl+S / Cmd+S.
	$(document).on('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && 's' === String(e.key).toLowerCase()) {
			e.preventDefault();
			save();
		}
	});

	/* ---------------------------------------------------------------------
	 * Init
	 * ------------------------------------------------------------------ */

	// Older fields kept their custom message in messages.required: show it as the Validation Message.
	eachInputField(function (field) {
		if (field.messages && field.messages.required && !field.messages['default']) {
			field.messages['default'] = field.messages.required;
		}
	});

	renderCanvas();
	renderSettings();
	updateHeaderPreview();
})(jQuery);
