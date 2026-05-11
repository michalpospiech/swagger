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
 * Bundled with esportscz/swagger. See README "Recipes" for activation.
 *
 * Plain ES5, no JSX, no external deps. Works against Swagger UI 5.x.
 */
(function () {
	'use strict';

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
				if (param && typeof param.get === 'function' && param.get('name') === 'Idempotency-Key') {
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
					if (req && req.headers && 'Idempotency-Key' in req.headers) {
						if (isBlank(req.headers['Idempotency-Key'])) {
							req.headers['Idempotency-Key'] = generateUuid();
						}
					}

					return req;
				}
			},
			wrapComponents: {
				Topbar: function (Original, system) {
					return function (props) {
						var React = system.React;
						var buttonStyle = {
							position: 'fixed',
							top: '10px',
							right: '16px',
							zIndex: 1000,
							width: '32px',
							height: '32px',
							padding: '0',
							fontSize: '16px',
							lineHeight: '32px',
							textAlign: 'center',
							background: '#4990e2',
							color: '#fff',
							border: '0',
							borderRadius: '4px',
							cursor: 'pointer',
							boxShadow: '0 1px 2px rgba(0,0,0,0.2)'
						};

						return React.createElement('div', null, [
							React.createElement(Original, Object.assign({ key: 'orig' }, props)),
							React.createElement('button', {
								key: 'idemp-btn',
								type: 'button',
								onClick: function () { regenerateAllIdempotencyKeys(system); },
								title: 'Regenerate Idempotency-Key — generate a fresh UUID into every visible Idempotency-Key field',
								'aria-label': 'Regenerate Idempotency-Key',
								style: buttonStyle
							}, '🔑')
						]);
					};
				}
			}
		};
	};
})();
