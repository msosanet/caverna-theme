(function () {
	'use strict';

	var parser = new DOMParser();
	var activeController = null;
	var viewSelector = '#caverna-view';
	var loadingClass = 'is-ajax-loading';

	function isPlainLeftClick(event) {
		return 0 === event.button && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
	}

	function isNavigableLink(link) {
		var url;

		if (!link || !link.href || link.target || link.hasAttribute('download')) {
			return false;
		}

		if (link.closest('[data-no-ajax], .no-ajax, #wpadminbar')) {
			return false;
		}

		url = new URL(link.href, window.location.href);

		if (url.origin !== window.location.origin) {
			return false;
		}

		if (url.pathname.indexOf('/wp-admin/') !== -1 || url.pathname.indexOf('/wp-login.php') !== -1) {
			return false;
		}

		if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
			return false;
		}

		return true;
	}

	function isNavigableForm(form) {
		var method = (form.getAttribute('method') || 'get').toLowerCase();
		var action = new URL(form.getAttribute('action') || window.location.href, window.location.href);

		if ('get' !== method || form.target || form.closest('[data-no-ajax], .no-ajax, #wpadminbar')) {
			return false;
		}

		if (action.origin !== window.location.origin) {
			return false;
		}

		return action.pathname.indexOf('/wp-admin/') === -1 && action.pathname.indexOf('/wp-login.php') === -1;
	}

	function setLoading(isLoading) {
		document.documentElement.classList.toggle(loadingClass, isLoading);
	}

	function updateBodyClass(nextDocument) {
		if (nextDocument.body && nextDocument.body.className) {
			document.body.className = nextDocument.body.className;
		}
	}

	function updateDocumentMeta(nextDocument) {
		document.title = nextDocument.title || document.title;
		updateBodyClass(nextDocument);

		['link[rel="canonical"]', 'meta[name="robots"]'].forEach(function (selector) {
			var current = document.head.querySelector(selector);
			var next = nextDocument.head.querySelector(selector);
			if (current) {
				current.remove();
			}
			if (next) {
				document.head.appendChild(document.importNode(next, true));
			}
		});
	}

	function runPageScripts() {
		if (window.cavernaRadioPlayerInit) {
			window.cavernaRadioPlayerInit();
		}

		document.dispatchEvent(new CustomEvent('caverna:page-load'));
	}

	function scrollToHash(hash) {
		var target;

		if (!hash) {
			window.scrollTo({ top: 0, behavior: 'instant' in window ? 'instant' : 'auto' });
			return;
		}

		target = document.getElementById(decodeURIComponent(hash.substring(1)));

		if (target) {
			target.scrollIntoView();
		}
	}

	function replaceView(html) {
		var nextDocument = parser.parseFromString(html, 'text/html');
		var currentView = document.querySelector(viewSelector);
		var nextView = nextDocument.querySelector(viewSelector);

		if (!currentView || !nextView) {
			throw new Error('Missing AJAX view container.');
		}

		currentView.replaceWith(nextView);
		updateDocumentMeta(nextDocument);
		return nextView;
	}

	function navigateTo(url, options) {
		var targetUrl = 'string' === typeof url ? new URL(url, window.location.href) : url;
		var shouldPush = !options || false !== options.push;

		if (activeController) {
			activeController.abort();
		}

		var controller = new AbortController();
		activeController = controller;
		setLoading(true);

		return fetch(targetUrl.href, {
			credentials: 'same-origin',
			headers: {
				'X-Requested-With': 'fetch',
			},
			signal: controller.signal,
		}).then(function (response) {
			if (!response.ok) {
				throw new Error('HTTP ' + response.status);
			}

			return response.text();
		}).then(function (html) {
			if (controller !== activeController) {
				return;
			}
			var view = replaceView(html);

			if (shouldPush) {
				window.history.pushState({ cavernaAjax: true }, '', targetUrl.href);
			}
			runPageScripts();
			scrollToHash(targetUrl.hash);
			var heading = targetUrl.hash ? document.getElementById(decodeURIComponent(targetUrl.hash.slice(1))) : view.querySelector('main h1, main h2');
			var focusTarget = heading || view.querySelector('main') || view;
			if (focusTarget.tabIndex < 0 && !focusTarget.hasAttribute('tabindex')) {
				focusTarget.setAttribute('tabindex', '-1');
			}
			focusTarget.focus({ preventScroll: true });
		}).catch(function (error) {
			if ('AbortError' === error.name || controller !== activeController) {
				return;
			}

			window.location.href = targetUrl.href;
		}).finally(function () {
			if (controller === activeController) {
				setLoading(false);
				activeController = null;
			}
		});
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a');

		if (!isPlainLeftClick(event) || !isNavigableLink(link)) {
			return;
		}

		event.preventDefault();
		navigateTo(new URL(link.href));
	});

	document.addEventListener('submit', function (event) {
		var form = event.target;
		var action;
		var params;

		if (!isNavigableForm(form)) {
			return;
		}

		event.preventDefault();
		action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
		params = new URLSearchParams(new FormData(form));
		action.search = params.toString();
		navigateTo(action);
	});

	window.addEventListener('popstate', function () {
		navigateTo(window.location.href, { push: false });
	});
}());
