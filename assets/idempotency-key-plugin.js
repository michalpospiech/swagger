/**
 * Swagger Idempotency-Key Plugin
 *
 * Two cooperating features:
 *   1. Silent auto-gen: when a request leaves the UI with a present but empty
 *      "Idempotency-Key" header, a fresh UUID is written into req.headers.
 *   2. Topbar button "🔑 Regenerate Idempotency-Key": generates a new UUID and
 *      writes it into every visible Try-it-out parameter named "Idempotency-Key"
 *      via the Swagger UI Redux store, so the value survives re-renders.
 *
 * Exposes window.SwaggerIdempotencyKeyPlugin; reference it from `uiPlugins`
 * or enable it via the `idempotencyKeyPlugin: true` config flag.
 *
 * Bundled with michalpospiech/swagger. See README "Recipes" for activation.
 *
 * Plain ES5, no JSX, no external deps. Works against Swagger UI 5.x.
 */
(function () {
	'use strict';

	var STYLE_ID = 'swagger-idempotency-key-plugin-style';
	var CSS = [
		'.swagger-idempotency-key-btn {',
		'  position: fixed;',
		'  top: 10px;',
		'  right: 16px;',
		'  z-index: 1000;',
		'  display: flex;',
		'  align-items: center;',
		'  height: 32px;',
		'  width: 32px;',
		'  padding: 0;',
		'  background: #4990e2;',
		'  color: #fff;',
		'  border: 0;',
		'  border-radius: 4px;',
		'  cursor: pointer;',
		'  box-shadow: 0 1px 2px rgba(0,0,0,0.2);',
		'  overflow: hidden;',
		'  transition: width 0.25s ease;',
		'}',
		'.swagger-idempotency-key-btn:hover,',
		'.swagger-idempotency-key-btn:focus {',
		'  width: 230px;',
		'  outline: none;',
		'}',
		'.swagger-idempotency-key-btn__label {',
		'  flex: 1 1 auto;',
		'  min-width: 0;',
		'  white-space: nowrap;',
		'  overflow: hidden;',
		'  text-align: right;',
		'  font-size: 13px;',
		'  font-weight: bold;',
		'}',
		'.swagger-idempotency-key-btn__icon {',
		'  flex: 0 0 32px;',
		'  width: 32px;',
		'  line-height: 32px;',
		'  text-align: center;',
		'  font-size: 16px;',
		'}'
	].join('\n');

	function injectStyleOnce() {
		if (typeof document === 'undefined' || document.getElementById(STYLE_ID)) {
			return;
		}

		var style = document.createElement('style');
		style.id = STYLE_ID;
		style.type = 'text/css';
		style.appendChild(document.createTextNode(CSS));
		(document.head || document.documentElement).appendChild(style);
	}

	function readOptions() {
		var opts = (typeof window !== 'undefined' && window.SwaggerIdempotencyKeyPluginOptions) || {};
		var names = Array.isArray(opts.paramNames) && opts.paramNames.length > 0
			? opts.paramNames
			: ['Idempotency-Key'];

		return {
			paramNames: names,
			caseInsensitive: !!opts.caseInsensitive
		};
	}

	function matchesParamName(name, options) {
		if (typeof name !== 'string') {
			return false;
		}

		if (options.caseInsensitive) {
			var lower = name.toLowerCase();
			for (var i = 0; i < options.paramNames.length; i++) {
				if (options.paramNames[i].toLowerCase() === lower) {
					return true;
				}
			}

			return false;
		}

		return options.paramNames.indexOf(name) !== -1;
	}

	function generateUuid() {
		if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
			return crypto.randomUUID();
		}

		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
			var r = Math.random() * 16 | 0;
			var v = c === 'x' ? r : (r & 0x3) | 0x8;
			return v.toString(16);
		});
	}

	function isBlank(value) {
		return value === null || value === undefined || ('' + value).trim() === '';
	}

	function regenerateAllIdempotencyKeys(system) {
		if (!system || !system.specSelectors || !system.specActions) {
			return;
		}

		var operations = system.specSelectors.operations();

		if (!operations || typeof operations.forEach !== 'function') {
			return;
		}

		var options = readOptions();

		operations.forEach(function (op) {
			var path = op.get('path');
			var method = op.get('method');
			var operation = op.get('operation');

			if (!operation) {
				return;
			}

			var parameters = operation.get('parameters');

			if (!parameters || typeof parameters.forEach !== 'function') {
				return;
			}

			parameters.forEach(function (param) {
				if (param && typeof param.get === 'function' && matchesParamName(param.get('name'), options)) {
					system.specActions.changeParamByIdentity(
						system.Im.List([path, method]),
						param,
						generateUuid(),
						false
					);
				}
			});
		});
	}

	window.SwaggerIdempotencyKeyPlugin = function () {
		return {
			fn: {
				preFetch: function (req) {
					if (!req || !req.headers) {
						return req;
					}

					var options = readOptions();

					Object.keys(req.headers).forEach(function (h) {
						if (matchesParamName(h, options) && isBlank(req.headers[h])) {
							req.headers[h] = generateUuid();
						}
					});

					return req;
				}
			},
			wrapComponents: {
				Topbar: function (Original, system) {
					return function (props) {
						var React = system.React;
						injectStyleOnce();

						return React.createElement('div', null, [
							React.createElement(Original, Object.assign({ key: 'orig' }, props)),
							React.createElement('button', {
								key: 'idemp-btn',
								type: 'button',
								className: 'swagger-idempotency-key-btn',
								onClick: function () { regenerateAllIdempotencyKeys(system); },
								title: 'Regenerate Idempotency-Key — generate a fresh UUID into every visible Idempotency-Key field',
								'aria-label': 'Regenerate Idempotency-Key'
							}, [
								React.createElement('span', {
									key: 'label',
									className: 'swagger-idempotency-key-btn__label'
								}, 'Regenerate Idempotency-Key'),
								React.createElement('span', {
									key: 'icon',
									className: 'swagger-idempotency-key-btn__icon',
									'aria-hidden': 'true'
								}, '🔑')
							])
						]);
					};
				}
			}
		};
	};
})();
