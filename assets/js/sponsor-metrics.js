(function () {
	'use strict';

	var mounted = new WeakMap();
	var watching = new Set();
	var counted = new Set();
	var visited = new WeakSet();
	var endpoint = '';
	var siteToken = '';
	var houseTokens = {};
	var radioStarts = [];

	function occurrence() {
		var bytes = new Uint8Array(16);
		window.crypto.getRandomValues(bytes);
		return Array.prototype.map.call(bytes, function (byte) {
			return ('0' + byte.toString(16)).slice(-2);
		}).join('');
	}

	function send(kind, record) {
		if (!endpoint || !record.token) {
			return;
		}
		var body = new URLSearchParams({
			action: 'caverna_ad_event', kind: kind, event_key: record.key,
			format: record.format, sponsor: record.id, token: record.token,
		});
		if (!navigator.sendBeacon || !navigator.sendBeacon(endpoint, body)) {
			fetch(endpoint, { method: 'POST', credentials: 'same-origin', keepalive: true, body: body }).catch(function () {});
		}
	}

	function stopWatching(image, record) {
		window.clearTimeout(record.timer);
		record.timer = 0;
		watching.delete(image);
		if (observer) {
			observer.unobserve(image);
		}
		image.removeEventListener('load', record.loaded);
	}

	function schedule(image, record) {
		if (document.hidden || !record.visible || !image.complete || !image.naturalWidth) {
			window.clearTimeout(record.timer);
			record.timer = 0;
			return;
		}
		if (!record.timer && !counted.has(record.key)) {
			record.timer = window.setTimeout(function () {
				if (mounted.get(image) === record && image.isConnected && record.visible && !document.hidden) {
					counted.add(record.key);
					send('view', record);
				}
				stopWatching(image, record);
			}, 1000);
		}
	}

	var observer = window.IntersectionObserver ? new window.IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			var record = mounted.get(entry.target);
			if (record) {
				record.visible = entry.isIntersecting && entry.intersectionRatio >= 0.5;
				schedule(entry.target, record);
			}
		});
	}, { threshold: 0.5 }) : null;

	function unmount(link) {
		var image = link && (link.matches('img') ? link : link.querySelector('img'));
		var record = image && mounted.get(image);
		if (record) {
			stopWatching(image, record);
			mounted.delete(image);
		}
	}

	function mount(link, format, campaign, key) {
		var image = link && (link.matches('img') ? link : link.querySelector('img'));
		if (!image || !campaign.token) {
			return;
		}
		var old = mounted.get(image);
		if (old && old.format === format && old.id === campaign.id && old.src === campaign.src && (!key || key === old.key)) {
			old.token = campaign.token;
			return;
		}
		unmount(link);
		var record = { id: campaign.id, src: campaign.src, key: key || occurrence(), format: format, token: campaign.token };
		record.loaded = function () { schedule(image, record); };
		mounted.set(image, record);
		if (observer && !counted.has(record.key)) {
			watching.add(image);
			image.addEventListener('load', record.loaded);
			observer.observe(image);
		}
	}

	function updateHouse(area) {
		var format = area.dataset.cavernaHouseAd;
		var token = houseTokens[format];
		if (!token) {
			return;
		}
		var targets = new Set();
		area.querySelectorAll('img').forEach(function (image) {
			var link = image.closest('a[href]');
			var target = link && area.contains(link) ? link : image;
			if (targets.has(target)) {
				return;
			}
			targets.add(target);
			if (area.hidden) {
				unmount(target);
			} else {
				mount(target, format, { id: 0, src: image.getAttribute('src'), token: token });
			}
		});
	}

	function scanHouse() {
		document.querySelectorAll('[data-caverna-house-ad]').forEach(updateHouse);
	}

	function interact(link, kind) {
		var image = link && link.querySelector('img');
		var record = image && mounted.get(image);
		if (record) {
			counted.add(record.key);
			stopWatching(image, record);
			send(kind, record);
		}
	}

	function pageView() {
		var view = document.getElementById('caverna-view');
		if (!siteToken || !view || view.querySelector('[data-sponsor-panel]') || visited.has(view)) {
			return;
		}
		// The AJAX navigation swaps the view element for every page.
		visited.add(view);
		send('page_view', { id: 0, format: 'site', key: occurrence(), token: siteToken });
	}

	function click(event) {
		if (event.type === 'auxclick' && event.button !== 1) {
			return;
		}
		interact(event.target.closest('a[rel~="sponsored"][href], [data-caverna-house-ad] a[href]'), 'click');
	}

	document.addEventListener('click', click);
	document.addEventListener('auxclick', click);
	document.addEventListener('caverna:page-load', function () {
		watching.forEach(function (image) {
			if (!image.isConnected) {
				stopWatching(image, mounted.get(image));
			}
		});
		pageView();
		scanHouse();
	});
	document.addEventListener('visibilitychange', function () {
		watching.forEach(function (image) { schedule(image, mounted.get(image)); });
	});
	document.addEventListener('caverna:radio-start', function () {
		if (document.querySelector('[data-sponsor-panel]')) {
			return;
		}
		var key = occurrence();
		if (siteToken) {
			send('radio_start', { id: 0, format: 'site', key: key, token: siteToken });
		} else {
			radioStarts.push(key);
		}
	});

	window.cavernaSponsorMetrics = {
		configure: function (url, token, institutionalTokens) {
			endpoint = url;
			siteToken = token;
			houseTokens = institutionalTokens || {};
			pageView();
			scanHouse();
			if (siteToken) {
				radioStarts.forEach(function (key) {
					send('radio_start', { id: 0, format: 'site', key: key, token: siteToken });
				});
				radioStarts = [];
			}
		},
		occurrence: occurrence,
		mount: mount,
		unmount: unmount,
		interact: interact,
		updateHouse: updateHouse,
	};
}());
