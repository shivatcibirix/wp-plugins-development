/**
 * WP Form Wizard - frontend AJAX submission.
 *
 * No client-side validation: the form is sent as-is and the server returns
 * errors keyed by field name, which are shown under each field.
 *
 * Events (bubble from the <form>):
 *   wpfw:success  detail = server data
 *   wpfw:error    detail = server data
 */
(function () {
	'use strict';

	var config = window.wpfwPublic || { ajaxUrl: '', i18n: {} };

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form.classList || !form.classList.contains('wpfw-form')) {
			return;
		}
		event.preventDefault();
		submitForm(form);
	});

	/*
	 * Color Picker field: the text box is what is submitted; the browser's colour picker next to it only
	 * fills it in, and follows a full #rrggbb typed in the box. Not validation: the server checks the value.
	 */
	document.addEventListener('input', function (event) {
		var el = event.target;
		if (!el.classList || !el.closest || !el.closest('.wpfw-color')) {
			return;
		}

		if (el.classList.contains('wpfw-color-swatch')) {
			var text = document.getElementById(el.getAttribute('data-wpfw-color-for'));
			if (text) {
				text.value = el.value;
			}
			return;
		}

		var swatch = el.parentNode.querySelector('.wpfw-color-swatch');
		var typed = el.value.trim().toLowerCase();
		if (swatch && /^#[0-9a-f]{6}$/.test(typed)) { // The picker can only show this format.
			swatch.value = typed;
		}
	});

	/** Range Slider: show the current value next to the slider (display only). */
	function showRangeValue(slider) {
		var output = slider.parentNode.querySelector('.wpfw-range-value');
		if (output) {
			output.textContent = slider.value;
		}
	}

	document.addEventListener('input', function (event) {
		if (event.target.classList && event.target.classList.contains('wpfw-range-input')) {
			showRangeValue(event.target);
		}
	});

	// form.reset() puts sliders back to their start value without an "input" event.
	document.addEventListener('reset', function (event) {
		var form = event.target;
		if (!form.classList || !form.classList.contains('wpfw-form')) {
			return;
		}
		setTimeout(function () { // The reset is applied after this event.
			form.querySelectorAll('.wpfw-range-input').forEach(showRangeValue);
			applyConditions(form);
		}, 0);
	});

	/*
	 * Conditional logic: show or hide fields while the visitor types. Display only: on submit the server works
	 * the same out again from the answers and ignores hidden fields (includes/conditions.php). The rules below
	 * are the same as there; change both together.
	 *
	 * A field with conditions sits in <div class="wpfw-conditional" data-wpfw-conditions="{match, rules}"
	 * data-wpfw-name="field_name">. A hidden field counts as empty for the fields that depend on it.
	 */
	var NUMBER = /^-?(?:\d+(?:\.\d+)?|\.\d+)$/;

	/** Answers by field name: trimmed text, or a list of texts for Checkboxes (inputs named wpfw[name][]). */
	function conditionValues(form) {
		var data = new FormData(form);
		var values = {};

		form.querySelectorAll('[name^="wpfw["]').forEach(function (input) {
			var parts = /^wpfw\[([A-Za-z0-9_]+)\](\[\])?$/.exec(input.name);
			if (!parts || Object.prototype.hasOwnProperty.call(values, parts[1])) {
				return;
			}
			if (parts[2]) {
				values[parts[1]] = data.getAll(input.name).map(function (v) {
					return String(v).trim();
				}).filter(function (v) {
					return '' !== v;
				});
			} else {
				var value = data.get(input.name);
				values[parts[1]] = null === value ? '' : String(value).trim();
			}
		});

		return values;
	}

	function conditionMatches(operator, actual, expected) {
		if ('empty' === operator || 'not_empty' === operator) {
			var isEmpty = Array.isArray(actual) ? !actual.length : '' === actual;
			return 'empty' === operator ? isEmpty : !isEmpty;
		}

		expected = String(null === expected || undefined === expected ? '' : expected).trim().toLowerCase();

		// Checkboxes: "equal to" / "contains" = that option is ticked.
		if (Array.isArray(actual)) {
			var ticked = actual.map(function (v) { return v.toLowerCase(); }).indexOf(expected) !== -1;
			if ('=' === operator || 'contains' === operator) {
				return ticked;
			}
			if ('!=' === operator || 'not_contains' === operator) {
				return !ticked;
			}
			return false;
		}

		if (-1 !== ['>', '<', '>=', '<='].indexOf(operator)) {
			if (!NUMBER.test(actual) || !NUMBER.test(expected)) {
				return false;
			}
			var a = parseFloat(actual);
			var b = parseFloat(expected);
			return '>' === operator ? a > b : ('<' === operator ? a < b : ('>=' === operator ? a >= b : a <= b));
		}

		actual = actual.toLowerCase();

		switch (operator) {
			case '=':
				return actual === expected;
			case '!=':
				return actual !== expected;
			case 'contains':
				return '' === expected || -1 !== actual.indexOf(expected);
			case 'not_contains':
				return '' !== expected && -1 === actual.indexOf(expected);
			case 'starts_with':
				return 0 === actual.indexOf(expected);
			case 'ends_with':
				return '' === expected || (actual.length >= expected.length && actual.slice(-expected.length) === expected);
		}
		return false;
	}

	function conditionsMet(logic, values, visible) {
		var all = 'all' === logic.match;
		var rules = Array.isArray(logic.rules) ? logic.rules : [];

		for (var i = 0; i < rules.length; i++) {
			var name = String(rules[i].field || '');
			var shown = !Object.prototype.hasOwnProperty.call(visible, name) || visible[name];
			var actual = shown && Object.prototype.hasOwnProperty.call(values, name) ? values[name] : '';
			var match = conditionMatches(rules[i].operator || '=', actual, rules[i].value);

			if (match && !all) {
				return true;
			}
			if (!match && all) {
				return false;
			}
		}
		return all;
	}

	function logicOf(box) {
		if (undefined === box.wpfwLogic) {
			try {
				box.wpfwLogic = JSON.parse(box.getAttribute('data-wpfw-conditions') || 'null');
			} catch (e) {
				box.wpfwLogic = null;
			}
		}
		return box.wpfwLogic;
	}

	function applyConditions(form) {
		var boxes = Array.prototype.slice.call(form.querySelectorAll('.wpfw-conditional'));
		if (!boxes.length) {
			return;
		}

		var values = conditionValues(form);
		var visible = {};
		Object.keys(values).forEach(function (name) {
			visible[name] = true;
		});

		// Re-check until nothing changes, so a field that depends on a hidden field is worked out too.
		for (var round = 0; round <= boxes.length; round++) {
			var changed = false;
			boxes.forEach(function (box) {
				var name = box.getAttribute('data-wpfw-name');
				var logic = logicOf(box);
				if (!name || !logic || !Object.prototype.hasOwnProperty.call(visible, name)) {
					return;
				}
				var shown = conditionsMet(logic, values, visible);
				if (shown !== visible[name]) {
					visible[name] = shown;
					changed = true;
				}
			});
			if (!changed) {
				break;
			}
		}

		boxes.forEach(function (box) {
			var name = box.getAttribute('data-wpfw-name');
			var logic = logicOf(box);
			var shown = name && Object.prototype.hasOwnProperty.call(visible, name)
				? visible[name]
				: (logic ? conditionsMet(logic, values, visible) : true);

			if (box.hidden !== !shown) {
				box.hidden = !shown;
				if (!shown) {
					clearErrors(box); // An error on a field that is no longer shown means nothing.
				}
			}
		});
	}

	['input', 'change'].forEach(function (type) {
		document.addEventListener(type, function (event) {
			var form = event.target && event.target.form;
			if (form && form.classList && form.classList.contains('wpfw-form')) {
				applyConditions(form);
			}
		});
	});

	// The script is loaded in the footer, after the forms; browsers may also have refilled answers on "back".
	function applyAllConditions() {
		document.querySelectorAll('.wpfw-form').forEach(applyConditions);
	}
	applyAllConditions();
	window.addEventListener('pageshow', applyAllConditions);

	function submitForm(form) {
		var button = form.querySelector('.wpfw-submit');

		if (form.classList.contains('wpfw-is-submitting')) {
			return; // Prevent double submit.
		}

		clearErrors(form);
		showMessage(form, '', '');
		setLoading(form, button, true);

		fetch(config.ajaxUrl, {
			method: 'POST',
			body: new FormData(form),
			credentials: 'same-origin'
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (result) {
				var data = result.data || {};

				if (result.success) {
					// data.message is HTML that the server already made safe (wp_kses_post).
					if (data.redirect_url) {
						showMessage(form, data.message, 'success', true); // "Redirection Message" (may be empty).
					} else if ('hide_form' === data.after_submit) {
						form.classList.add('wpfw-is-done'); // Only the message stays (public.css).
						showMessage(form, data.message, 'success', true);
						form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
					} else {
						form.reset();
						showMessage(form, data.message, 'success', true);
					}

					form.dispatchEvent(new CustomEvent('wpfw:success', { detail: data, bubbles: true }));

					if (data.redirect_url) {
						window.location.href = data.redirect_url;
					}
					return;
				}

				showErrors(form, data.errors || {});
				showMessage(form, data.message || config.i18n.error, 'error');
				form.dispatchEvent(new CustomEvent('wpfw:error', { detail: data, bubbles: true }));
			})
			.catch(function () {
				showMessage(form, config.i18n.error, 'error');
			})
			.then(function () {
				setLoading(form, button, false);
			});
	}

	function setLoading(form, button, isLoading) {
		form.classList.toggle('wpfw-is-submitting', isLoading);
		if (!button) {
			return;
		}
		if (isLoading) {
			button.setAttribute('data-label', button.textContent);
			button.textContent = config.i18n.submitting || button.textContent;
			button.disabled = true;
		} else {
			button.textContent = button.getAttribute('data-label') || button.textContent;
			button.disabled = false;
		}
	}

	function showErrors(form, errors) {
		var firstInput = null;

		form.querySelectorAll('.wpfw-field').forEach(function (fieldEl) {
			var name = fieldEl.getAttribute('data-field');
			if (!Object.prototype.hasOwnProperty.call(errors, name)) {
				return;
			}
			fieldEl.classList.add('wpfw-has-error');
			fieldEl.querySelector('.wpfw-error').textContent = errors[name];

			// The main input first (e.g. the Color Picker's text box, not the picker next to it).
			var input = fieldEl.querySelector('.wpfw-input') || fieldEl.querySelector('input, textarea, select');
			if (input) {
				input.setAttribute('aria-invalid', 'true');
				firstInput = firstInput || input;
			}
		});

		if (firstInput) {
			firstInput.focus();
		}
	}

	function clearErrors(form) {
		form.querySelectorAll('.wpfw-has-error').forEach(function (fieldEl) {
			fieldEl.classList.remove('wpfw-has-error');
			fieldEl.querySelector('.wpfw-error').textContent = '';
		});
		form.querySelectorAll('[aria-invalid]').forEach(function (input) {
			input.removeAttribute('aria-invalid');
		});
	}

	/**
	 * Message box above the submit button. isHtml: only for the success message, which the server sends
	 * as safe HTML; everything else is shown as plain text.
	 */
	function showMessage(form, text, type, isHtml) {
		var box = form.querySelector('.wpfw-form-message');
		if (!box) {
			return;
		}
		if (isHtml) {
			box.innerHTML = text || '';
		} else {
			box.textContent = text || '';
		}
		box.className = 'wpfw-form-message' + (text && type ? ' wpfw-message-' + type : '');
	}
})();
