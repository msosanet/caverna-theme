(function () {
	'use strict';

	if (!window.cavernaSponsors || !window.cavernaSponsors.endpoint) {
		return;
	}

	var cooldown = 5 * 60 * 1000;
	var rotationInterval = 30 * 1000;
	var storageKey = 'cavernaSponsorPopup';
	var catalog = { horizontal: [], vertical: [], popup: [] };
	var offsets = { horizontal: 0, vertical: 0 };
	var pending = new WeakMap();
	var lastFetch = 0;
	var fetching = false;
	var popupTimer;
	var popupFrame;
	var shownPopup = null;
	var activeCampaign = null;
	var popupOccurrence = null;
	var popupState = { until: 0, previous: 0 };

	var metrics = window.cavernaSponsorMetrics;

	function storedPopupState(value) {
		try {
			var state = JSON.parse(value);
			return state && Number.isFinite(state.until) ? state : null;
		} catch (error) {
			return null;
		}
	}

	function savePopupCooldown(previous) {
		popupState = { until: Date.now() + cooldown, previous: previous };
		try {
			window.localStorage.setItem(storageKey, JSON.stringify(popupState));
		} catch (error) {
			// The deadline still applies in this page if storage is unavailable.
		}
	}

	function showCreative(link, campaign, preload, format, occurrence) {
		var image = link.querySelector('img');
		if (pending.get(link) === campaign) {
			if (metrics && !preload) {
				metrics.mount(link, format, campaign, occurrence);
			}
			return;
		}
		pending.set(link, campaign);

		function update() {
			if (pending.get(link) !== campaign) {
				return;
			}
			if (image.getAttribute('src') !== campaign.src) {
				image.src = campaign.src;
			}
			image.alt = campaign.alt;
			if (campaign.url) {
				link.href = campaign.url;
			} else {
				link.removeAttribute('href');
			}
			if (metrics) {
				metrics.mount(link, format, campaign, occurrence);
			}
		}

		if (preload && image.getAttribute('src') !== campaign.src) {
			var nextImage = new Image();
			nextImage.onload = update;
			nextImage.onerror = function () {
				if (pending.get(link) === campaign) {
					pending.delete(link);
				}
			};
			nextImage.src = campaign.src;
		} else {
			update();
		}
	}

	function renderBanners() {
		if (!lastFetch) {
			return;
		}
		var used = { horizontal: 0, vertical: 0 };
		document.querySelectorAll('[data-sponsor-slot]').forEach(function (slot) {
			var format = slot.dataset.sponsorSlot;
			var pool = catalog[format];
			slot.hidden = !pool || !pool.length;
			if (slot.hidden && metrics) {
				metrics.unmount(slot.querySelector('a'));
			}
			if (slot.hidden || !slot.getClientRects().length) {
				return;
			}
			var index = (offsets[format] + used[format]) % pool.length;
			used[format] += 1;
			if (!slot.contains(document.activeElement)) {
				showCreative(slot.querySelector('a'), pool[index], true, format);
			}
		});
	}

	function hidePopup() {
		if (shownPopup) {
			if (metrics) {
				metrics.unmount(shownPopup.querySelector('a'));
			}
			shownPopup.hidden = true;
			shownPopup.closest('.caverna-radio-player').classList.remove('has-sponsor-popup');
			shownPopup = null;
		}
	}

	function findPopup() {
		var anchors = document.querySelectorAll('[data-sponsor-anchor]');
		for (var index = 0; index < anchors.length; index++) {
			var anchor = anchors[index];
			var rect = anchor.getBoundingClientRect();
			var popupHeight = Math.min(rect.width, 320) / 2 + 58;
			if (rect.width > 0 && rect.top >= 0 && rect.bottom <= window.innerHeight && rect.bottom >= popupHeight && window.getComputedStyle(anchor).visibility === 'visible') {
				return anchor.querySelector('[data-sponsor-popup]');
			}
		}
		return null;
	}

	function updatePopup() {
		popupFrame = null;
		window.clearTimeout(popupTimer);

		if (!catalog.popup.length || document.hidden) {
			hidePopup();
			return;
		}

		var remaining = popupState.until - Date.now();
		if (remaining > 0) {
			hidePopup();
			popupTimer = window.setTimeout(queuePopup, remaining);
			return;
		}

		var popup = findPopup();
		if (popup === shownPopup) {
			return;
		}
		hidePopup();
		if (!popup) {
			return;
		}

		if (!activeCampaign) {
			var pool = catalog.popup.filter(function (campaign) { return campaign.id !== popupState.previous; });
			if (!pool.length) {
				pool = catalog.popup;
			}
			activeCampaign = pool[Math.floor(Math.random() * pool.length)];
			popupOccurrence = metrics ? metrics.occurrence() : null;
		}

		showCreative(popup.querySelector('a'), activeCampaign, false, 'popup', popupOccurrence);
		shownPopup = popup;
		shownPopup.closest('.caverna-radio-player').classList.add('has-sponsor-popup');
		shownPopup.hidden = false;
	}

	function queuePopup() {
		if (!popupFrame) {
			popupFrame = window.requestAnimationFrame(updatePopup);
		}
	}

	function dismissPopup() {
		if (!shownPopup) {
			return;
		}
		var focused = shownPopup.contains(document.activeElement);
		var play = shownPopup.closest('.caverna-radio-player').querySelector('.caverna-radio-player__button');
		if (metrics) {
			metrics.interact(shownPopup.querySelector('a'), 'dismiss');
		}
		savePopupCooldown(activeCampaign.id);
		activeCampaign = null;
		hidePopup();
		if (focused && play) {
			play.focus({ preventScroll: true });
		}
		queuePopup();
	}

	function refreshCatalog() {
		if (fetching || Date.now() - lastFetch < 60000) {
			return;
		}
		fetching = true;
		fetch(window.cavernaSponsors.endpoint, { credentials: 'same-origin', cache: 'no-store' }).then(function (response) {
			if (!response.ok) {
				throw new Error('Sponsor request failed');
			}
			return response.json();
		}).then(function (payload) {
			if (!payload || !payload.success || !payload.data) {
				return;
			}
			var firstLoad = !lastFetch;
			lastFetch = Date.now();
			catalog = payload.data;
			if (metrics) {
				metrics.configure(window.cavernaSponsors.collector, payload.data.siteToken);
			}
			if (activeCampaign && !catalog.popup.some(function (campaign) { return campaign.id === activeCampaign.id; })) {
				activeCampaign = null;
				hidePopup();
			}
			if (firstLoad) {
				Object.keys(offsets).forEach(function (format) {
					offsets[format] = Math.floor(Math.random() * catalog[format].length);
				});
			}
			if (catalog.popup.length && !popupState.until) {
				savePopupCooldown(0);
			}
			renderBanners();
			queuePopup();
		}).catch(function () {
			// Existing banners remain visible when the catalog cannot be refreshed.
		}).then(function () {
			fetching = false;
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		try {
			popupState = storedPopupState(window.localStorage.getItem(storageKey)) || popupState;
		} catch (error) {
			// Storage is optional.
		}

		document.addEventListener('click', function (event) {
			if (event.target.closest('[data-sponsor-dismiss]')) {
				dismissPopup();
			}
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && shownPopup && shownPopup.contains(event.target)) {
				dismissPopup();
			}
		});
		document.addEventListener('caverna:page-load', function () {
			renderBanners();
			refreshCatalog();
			queuePopup();
		});
		document.addEventListener('visibilitychange', function () {
			if (!document.hidden) {
				refreshCatalog();
				renderBanners();
			}
			queuePopup();
		});
		window.addEventListener('storage', function (event) {
			if (event.key === storageKey) {
				var state = storedPopupState(event.newValue);
				if (state) {
					popupState = state;
					activeCampaign = null;
					hidePopup();
					queuePopup();
				}
			}
		});
		window.addEventListener('scroll', queuePopup, { passive: true });
		window.addEventListener('resize', function () {
			renderBanners();
			queuePopup();
		});
		var fixedPlayer = document.querySelector('.caverna-radio-player--fixed');
		if (fixedPlayer && window.MutationObserver) {
			new window.MutationObserver(queuePopup).observe(fixedPlayer, { attributes: true, attributeFilter: ['class'] });
		}
		window.setInterval(function () {
			if (!document.hidden) {
				Object.keys(offsets).forEach(function (format) {
					offsets[format] = (offsets[format] + 1) % Math.max(1, catalog[format].length);
				});
				renderBanners();
			}
		}, rotationInterval);
		refreshCatalog();
	});
}());
