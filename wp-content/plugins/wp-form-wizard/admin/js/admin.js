/**
 * WP Form Wizard - admin scripts.
 *
 * Localized data: window.wpfwAdmin = { ajaxUrl, nonce, i18n }.
 *
 * Sections:
 *   1. Helpers   send(), toast(); row links, confirm prompts, entries checkboxes
 *   2. Shortcode copy
 *   3. All Forms: duplicate, delete, status toggle
 *   4. Settings: sidebar menu groups, show_if rows, tag buttons, key / value rows ("Add row")
 */
(function ($) {
	'use strict';

	var config = window.wpfwAdmin || { i18n: {} };

	/* ---------------------------------------------------------------------
	 * 1. Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * POST to admin-ajax.php. Resolves with response.data on success,
	 * rejects with response.data ({ message, errors }) on any error.
	 */
	function send(action, data) {
		var deferred = $.Deferred();

		$.post(config.ajaxUrl, $.extend({ action: action, nonce: config.nonce }, data), null, 'json')
			.done(function (res) {
				if (res && res.success) {
					deferred.resolve(res.data || {});
				} else {
					deferred.reject((res && res.data) || {});
				}
			})
			.fail(function (xhr) {
				deferred.reject((xhr.responseJSON && xhr.responseJSON.data) || {});
			});

		return deferred.promise();
	}

	/** Small notification at the bottom right. type: success | error */
	function toast(message, type) {
		var $toast = $('<div class="wpfw-toast" role="status"></div>')
			.addClass('wpfw-toast-' + (type || 'success'))
			.text(message || '');

		$('body').append($toast);
		setTimeout(function () { $toast.addClass('is-visible'); }, 10);
		setTimeout(function () {
			$toast.removeClass('is-visible');
			setTimeout(function () { $toast.remove(); }, 300);
		}, 3000);
	}

	/** Reload the current page with a one-time notice (?wpfw_notice=deleted). */
	function reloadWithNotice(notice) {
		var url = new URL(window.location.href);
		url.searchParams.set('wpfw_notice', notice);
		window.location.href = url.toString();
	}

	// Shared with other admin scripts (e.g. form-editor.js).
	window.wpfwAdminUtils = { send: send, toast: toast };

	// Table rows with data-href open that page when clicked (links/buttons inside the row keep working as usual).
	$(document).on('click', 'tr[data-href]', function (e) {
		if ($(e.target).closest('a, button, input, label, select, .wpfw-col-check').length) {
			return;
		}
		// Ctrl/Cmd + click: open in a new tab, like a normal link.
		if (e.ctrlKey || e.metaKey) {
			window.open($(this).attr('data-href'), '_blank');
			return;
		}
		window.location.href = $(this).attr('data-href');
	});

	// Selects with this class reload the page on change (e.g. the form picker on the Entries screen).
	$(document).on('change', '.wpfw-autosubmit', function () {
		if (this.form) {
			this.form.submit();
		}
	});

	// Links / buttons with data-wpfw-confirm ask first (e.g. "Trash", "Delete Permanently", "Empty Trash").
	$(document).on('click', '[data-wpfw-confirm]', function (e) {
		if (!window.confirm($(this).attr('data-wpfw-confirm'))) {
			e.preventDefault();
		}
	});

	// Bulk "Apply": ask first when the chosen action has data-wpfw-confirm (Move to Trash, Delete Permanently).
	// Nothing else is checked here: an empty action or selection is reported by the server.
	$(document).on('click', '.wpfw-bulk-apply', function (e) {
		var message = $(this.form).find('select option:selected').attr('data-wpfw-confirm');
		if (message && !window.confirm(message)) {
			e.preventDefault();
		}
	});

	// Entries table: "select all" checkbox + highlight of checked rows.
	function syncChecks() {
		var $rows = $('.wpfw-check-row');
		$('.wpfw-check-all').prop('checked', $rows.length > 0 && $rows.filter(':checked').length === $rows.length);
		$rows.each(function () {
			$(this).closest('tr').toggleClass('is-checked', this.checked);
		});
	}

	$(document).on('change', '.wpfw-check-all', function () {
		$('.wpfw-check-row').prop('checked', this.checked);
		syncChecks();
	});

	$(document).on('change', '.wpfw-check-row', syncChecks);

	// The browser may restore checked boxes on "back"; show them correctly.
	$(syncChecks);

	/* ---------------------------------------------------------------------
	 * 2. Shortcode copy
	 * ------------------------------------------------------------------ */

	$(document).on('click', '.wpfw-shortcode', function () {
		var text = $(this).data('copy');

		copyText(text).then(
			function () { toast(config.i18n.copied); },
			function () { toast(config.i18n.copyFailed, 'error'); }
		);
	});

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}

		// Fallback for http:// sites (e.g. local WAMP).
		return new Promise(function (resolve, reject) {
			var $temp = $('<textarea readonly></textarea>').val(text).css({ position: 'fixed', top: '-1000px' });
			$('body').append($temp);
			$temp[0].select();
			var ok = document.execCommand('copy');
			$temp.remove();
			ok ? resolve() : reject();
		});
	}

	/* ---------------------------------------------------------------------
	 * 3. All Forms
	 * ------------------------------------------------------------------ */

	// "Add New Form" is a plain link (creates a blank form on the server, then opens the editor).

	// Duplicate.
	$(document).on('click', '.wpfw-action-duplicate', function () {
		var $button = $(this).prop('disabled', true);

		send('wpfw_duplicate_form', { form_id: $button.data('form-id') })
			.done(function (data) { reloadWithNotice(data.notice); })
			.fail(function (data) {
				toast(data.message || config.i18n.error, 'error');
				$button.prop('disabled', false);
			});
	});

	// Delete.
	$(document).on('click', '.wpfw-action-delete', function () {
		var $button = $(this);

		if (!window.confirm(config.i18n.confirmDeleteForm)) {
			return;
		}

		$button.prop('disabled', true).closest('tr').addClass('is-busy');

		send('wpfw_delete_form', { form_id: $button.data('form-id') })
			.done(function (data) { reloadWithNotice(data.notice); })
			.fail(function (data) {
				toast(data.message || config.i18n.error, 'error');
				$button.prop('disabled', false).closest('tr').removeClass('is-busy');
			});
	});

	// Published / Draft switch.
	$(document).on('change', '.wpfw-status-toggle', function () {
		var $input = $(this);
		var checked = $input.is(':checked');

		$input.prop('disabled', true);

		send('wpfw_toggle_form_status', {
			form_id: $input.data('form-id'),
			status: checked ? 'published' : 'draft'
		})
			.done(function (data) {
				$input.closest('.wpfw-switch').find('.wpfw-status-label').text(data.label);
				toast(data.message);
			})
			.fail(function (data) {
				$input.prop('checked', !checked); // Revert.
				toast(data.message || config.i18n.error, 'error');
			})
			.always(function () {
				$input.prop('disabled', false);
			});
	});

	/* ---------------------------------------------------------------------
	 * 4. Settings: sidebar menu groups open and close
	 *    (the menu links themselves are normal links that reload the page)
	 * ------------------------------------------------------------------ */

	// Without JavaScript all groups stay open; .is-ready lets the CSS hide closed ones.
	$('.wpfw-settings-nav').addClass('is-ready');

	$(document).on('click', '.wpfw-settings-group-toggle', function () {
		var $group = $(this).closest('.wpfw-settings-group');
		var open = !$group.hasClass('is-open');

		$group.toggleClass('is-open', open);
		$(this).attr('aria-expanded', open ? 'true' : 'false');
	});

	/*
	 * Settings with "show_if" (data-wpfw-show-if='{"other_key":["v1","v2"],"toggle_key":["1"]}'):
	 * shown only while EVERY listed setting has one of its values. Toggles count as "1" (on) / "0" (off).
	 * Any element can use it, not only setting rows (e.g. the webhook editor's OAuth "Test Connection" box).
	 * Display only; the server saves everything.
	 */
	function settingValue(key) {
		var $input = $('[name="wpfw_settings[' + key + ']"]');

		if ($input.is(':radio')) {
			return String($input.filter(':checked').val() || '');
		}
		if ($input.is(':checkbox')) {
			return $input.is(':checked') ? '1' : '0';
		}
		return String($input.val() || '');
	}

	function applySettingsShowIf() {
		$('[data-wpfw-show-if]').each(function () {
			var conditions = {};
			var show = true;

			try {
				conditions = JSON.parse($(this).attr('data-wpfw-show-if')) || {};
			} catch (err) {
				conditions = {};
			}

			$.each(conditions, function (key, allowed) {
				if (-1 === $.inArray(settingValue(key), allowed)) {
					show = false;
					return false;
				}
			});

			$(this).prop('hidden', !show);
		});
	}

	if ($('[data-wpfw-show-if]').length) {
		applySettingsShowIf();
		$(document).on('change', '.wpfw-settings [name^="wpfw_settings["]', applySettingsShowIf);
	}

	/*
	 * Placeholder tag buttons (e.g. under an email notification's message): a click inserts the tag at the
	 * cursor of the box that was focused last among the boxes with data-wpfw-tag-target (Subject, Message).
	 * Before any box was focused, the box the tags belong to is used. Only helps typing; nothing is checked here.
	 */
	var $lastTagTarget = null;

	// A visual editor's Text tab is a plain textarea that wp_editor() prints without our data attribute.
	$(document).on('focus', '[data-wpfw-tag-target], .wpfw-setting-editor textarea.wp-editor-area', function () {
		$lastTagTarget = $(this);
	});

	/** The visual editor (TinyMCE) of a textarea, when it is showing (not the Text tab). */
	function visualEditorOf(el) {
		var editor = el && el.id && window.tinymce ? window.tinymce.get(el.id) : null;
		return editor && !editor.isHidden() ? editor : null;
	}

	// A visual editor's text sits in an iframe, so its focus is tracked through TinyMCE.
	$(document).on('tinymce-editor-init', function (event, editor) {
		editor.on('focus', function () {
			$lastTagTarget = $('#' + editor.id);
		});
	});

	$(document).on('mousedown', '.wpfw-tag', function (e) {
		e.preventDefault(); // Keep the cursor (and the selection) in the box.
	});

	$(document).on('click', '.wpfw-tag', function () {
		var $target = $lastTagTarget && $lastTagTarget.length && document.body.contains($lastTagTarget.get(0)) ? $lastTagTarget : $('#' + $(this).closest('.wpfw-tags').attr('data-wpfw-tags-for'));

		// Key / value rows: the tags belong to the whole group; use its first empty value box (else the last one).
		if ($target.is('.wpfw-kv')) {
			var $boxes = $target.find('[data-wpfw-tag-target]');
			var $empty = $boxes.filter(function () { return this.value === ''; });
			$target = $empty.length ? $empty.first() : $boxes.last();
		}

		var el = $target.get(0);
		var tag = $(this).attr('data-wpfw-tag');

		if (!el) {
			return;
		}

		var editor = visualEditorOf(el);
		if (editor) {
			editor.insertContent(tag);
			editor.focus();
			return;
		}

		var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
		var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;

		el.value = el.value.slice(0, start) + tag + el.value.slice(end);
		el.focus();
		el.setSelectionRange(start + tag.length, start + tag.length);
		$target.trigger('input');
	});

	/*
	 * Setting type "key_value" (e.g. a webhook's headers): "Add row" copies the last row with empty boxes,
	 * the bin removes a row (the last one is only emptied). Only helps typing: empty rows are dropped and
	 * every row is checked on the server. Row numbers in the input names don't need to be in order.
	 */
	$(document).on('click', '.wpfw-kv-add', function () {
		var $rows = $(this).closest('.wpfw-kv').find('.wpfw-kv-rows');
		var next = 0;

		$rows.find('input[name]').each(function () {
			var match = /\[(\d+)\]\[(?:key|value)\]$/.exec(this.name);
			if (match) {
				next = Math.max(next, parseInt(match[1], 10) + 1);
			}
		});

		var $row = $rows.children('.wpfw-kv-row').last().clone();
		$row.find('input').each(function () {
			this.value = '';
			this.name = this.name.replace(/\[\d+\](\[(?:key|value)\])$/, '[' + next + ']$1');
		});
		$rows.append($row);
		$row.find('input').first().trigger('focus');
	});

	$(document).on('click', '.wpfw-kv-remove', function () {
		var $row = $(this).closest('.wpfw-kv-row');

		if ($row.siblings('.wpfw-kv-row').length) {
			$row.closest('.wpfw-kv').find('.wpfw-kv-add').trigger('focus');
			$row.remove();
		} else {
			$row.find('input').val('').first().trigger('focus');
		}
	});

	/*
	 * Setting type "code" (Form Settings > Custom CSS/JS): WordPress' own code editor (CodeMirror, bundled with
	 * WordPress; settings from wpfw_custom_code_editor_assets()). Without them (syntax highlighting switched off
	 * in the user's profile) the plain text box stays. The textarea is still what the form sends.
	 * Started on DOM ready: the editor's scripts may be printed after this file.
	 */
	$(function () {
		var editors = window.wpfwCodeEditors;
		if (!editors || !window.wp || !window.wp.codeEditor) {
			return;
		}

		$('textarea[data-wpfw-code]').each(function () {
			var settings = editors[$(this).attr('data-wpfw-code')];
			if (!settings) {
				return;
			}

			settings = $.extend(true, {}, settings);
			settings.codemirror = $.extend({}, settings.codemirror, { readOnly: this.readOnly }); // Read-only for users without unfiltered_html.

			var instance = window.wp.codeEditor.initialize(this, settings);
			$(instance.codemirror.getWrapperElement()).toggleClass('is-readonly', this.readOnly);
			instance.codemirror.on('change', function (cm) {
				cm.save(); // Keep the textarea up to date.
			});
		});
	});
})(jQuery);
