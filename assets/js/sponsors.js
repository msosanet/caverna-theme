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
	var displayed = new WeakMap();
	var lastFetch = 0;
	var lastRequest = 0;
	var fetching = false;
	var serverOffset = 0;
	var expirationTimer;
	var popupTimer;
	var popupFrame;
	var shownPopup = null;
	var activeCampaign = null;
	var popupOccurrence = null;
	var popupState = { until: 0, previous: 0 };

	var metrics = window.cavernaSponsorMetrics;

	function inSchedule(campaign) {
		return !campaign.end || Date.now() + serverOffset < campaign.end * 1000;
	}

	function availableCreative(format, campaign) {
		return campaign && catalog[format].some(function (candidate) {
			return candidate.id === campaign.id && candidate.src === campaign.src && inSchedule(candidate);
		});
	}

	function watchExpiration() {
		window.clearTimeout(expirationTimer);
		var now = Date.now() + serverOffset;
		var next = Infinity;
		Object.keys(offsets).concat('popup').forEach(function (format) {
			catalog[format].forEach(function (campaign) {
				var end = campaign.end * 1000;
				if (end > now) {
					next = Math.min(next, end);
				}
			});
		});
		if (Number.isFinite(next)) {
			expirationTimer = window.setTimeout(function () {
				renderBanners();
				queuePopup();
				watchExpiration();
			}, Math.min(next - now + 30, 2147483647));
		}
	}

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

	function showCreative(link, campaign, preload, format, occurrence, reveal) {
		var image = link.querySelector('img');
		if (pending.get(link) === campaign) {
			if (metrics && !preload) {
				metrics.mount(link, format, campaign, occurrence);
			}
			return;
		}
		pending.set(link, campaign);

		function update() {
			if (pending.get(link) !== campaign || !availableCreative(format, campaign)) {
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
			displayed.set(link, campaign);
			if (reveal) {
				reveal();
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

	function showFallback(slot) {
		var link = slot.querySelector('a');
		var placement = slot.closest('[data-sponsor-placement]');
		pending.delete(link);
		displayed.delete(link);
		if (metrics) {
			metrics.unmount(link);
		}
		slot.hidden = true;
		if (placement) {
			var fallback = placement.querySelector('[data-sponsor-fallback]');
			fallback.hidden = false;
			placement.hidden = !fallback.hasChildNodes();
			if (metrics && metrics.updateHouse) {
				metrics.updateHouse(fallback);
			}
		}
	}

	function renderBanners() {
		if (!lastFetch) {
			return;
		}
		var used = { horizontal: 0, vertical: 0 };
		document.querySelectorAll('[data-sponsor-slot]').forEach(function (slot) {
			var format = slot.dataset.sponsorSlot;
			var placement = slot.closest('[data-sponsor-placement]');
			var link = slot.querySelector('a');
			var pool = (catalog[format] || []).filter(inSchedule);
			var current = displayed.get(link);
			if (current && !availableCreative(format, current)) {
				showFallback(slot);
			}
			if (!pool.length) {
				showFallback(slot);
				return;
			}
			if (placement && !placement.hidden && !placement.getClientRects().length) {
				return;
			}
			if (slot.contains(document.activeElement)) {
				return;
			}
			var index = (offsets[format] + used[format]) % pool.length;
			used[format] += 1;
			showCreative(link, pool[index], true, format, null, function () {
				slot.hidden = false;
				if (placement) {
					var fallback = placement.querySelector('[data-sponsor-fallback]');
					fallback.hidden = true;
					placement.hidden = false;
					if (metrics && metrics.updateHouse) {
						metrics.updateHouse(fallback);
					}
				}
			});
		});
	}

	function hidePopup() {
		if (shownPopup) {
			var player = shownPopup.closest('.caverna-radio-player');
			var play = player.querySelector('.caverna-radio-player__button');
			var restoreFocus = shownPopup.contains(document.activeElement);
			if (metrics) {
				metrics.unmount(shownPopup.querySelector('a'));
			}
			shownPopup.hidden = true;
			player.classList.remove('has-sponsor-popup');
			shownPopup = null;
			if (restoreFocus && play && play.getClientRects().length && window.getComputedStyle(play).visibility === 'visible') {
				play.focus({ preventScroll: true });
			}
		}
	}

	function findPopup() {
		var anchors = document.querySelectorAll('[data-sponsor-anchor]');
		for (var index = 0; index < anchors.length; index++) {
			var anchor = anchors[index];
			var rect = anchor.getBoundingClientRect();
			var popupHeight = Math.min(rect.width, 320) / 2 + 58;
			var popup = anchor.querySelector('[data-sponsor-popup]');
			if (!popup || (anchor.contains(document.activeElement) && !popup.contains(document.activeElement))) {
				continue;
			}
			if (rect.width > 0 && rect.top >= 0 && rect.bottom <= window.innerHeight && rect.bottom >= popupHeight && window.getComputedStyle(anchor).visibility === 'visible') {
				return popup;
			}
		}
		return null;
	}

	function updatePopup() {
		popupFrame = null;
		window.clearTimeout(popupTimer);

		var available = catalog.popup.filter(inSchedule);
		if (activeCampaign && !availableCreative('popup', activeCampaign)) {
			activeCampaign = null;
			hidePopup();
		}
		if (!available.length || document.hidden) {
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
			var pool = available.filter(function (campaign) { return campaign.id !== popupState.previous; });
			if (!pool.length) {
				pool = available;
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
		if (metrics) {
			metrics.interact(shownPopup.querySelector('a'), 'dismiss');
		}
		savePopupCooldown(activeCampaign.id);
		activeCampaign = null;
		hidePopup();
		queuePopup();
	}

	function refreshCatalog() {
		if (fetching || Date.now() - lastRequest < rotationInterval - 1000) {
			return;
		}
		fetching = true;
		lastRequest = Date.now();
		var controller = new AbortController();
		var timeout = window.setTimeout(function () { controller.abort(); }, 8000);
		fetch(window.cavernaSponsors.endpoint, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal }).then(function (response) {
			if (!response.ok) {
				throw new Error('Sponsor request failed');
			}
			return response.json();
		}).then(function (payload) {
			if (!payload || !payload.success || !payload.data) {
				throw new Error('Sponsor catalog unavailable');
			}
			var firstLoad = !lastFetch;
			lastFetch = Date.now();
			catalog = payload.data;
			if (Number.isFinite(payload.data.serverTime)) {
				serverOffset = payload.data.serverTime * 1000 - lastFetch;
			}
			if (metrics) {
				metrics.configure(window.cavernaSponsors.collector, payload.data.siteToken, payload.data.houseTokens);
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
			watchExpiration();
		}).catch(function () {
			if (lastFetch && Date.now() - lastFetch >= 3 * rotationInterval) {
				catalog = { horizontal: [], vertical: [], popup: [] };
				renderBanners();
				queuePopup();
				watchExpiration();
			}
		}).then(function () {
			window.clearTimeout(timeout);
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
				event.preventDefault();
				dismissPopup();
			}
		});
		document.addEventListener('focusout', function (event) {
			if (event.target.closest('[data-sponsor-anchor]')) {
				queuePopup();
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
				refreshCatalog();
				Object.keys(offsets).forEach(function (format) {
					offsets[format] = (offsets[format] + 1) % Math.max(1, catalog[format].length);
				});
				renderBanners();
			}
		}, rotationInterval);
		refreshCatalog();
	});
}());
