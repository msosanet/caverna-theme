(function () {
	'use strict';

	var nowPlayingTimer = null;
	var latestNowPlaying = null;
	var masterAudio = null;
	var masterReady = false;
	var playerState = 'paused';
	var volumeStorageKey = 'cavernaRadioVolume';
	var visibilityReady = false;
	var fixedCollapsed = false;
	var trackObserver = window.ResizeObserver ? new window.ResizeObserver(function (entries) {
		entries.forEach(function (entry) {
			sizeTrack(entry.target.closest('[data-radio-track]'));
		});
	}) : null;

	function sizeTrack(track) {
		var text = track && track.querySelector('.caverna-radio-player__track-text');
		if (!text || !track.clientWidth) {
			return;
		}

		var distance = text.offsetWidth - track.clientWidth;
		var overflows = distance > 1;
		track.classList.toggle('has-track-overflow', overflows);
		if (overflows) {
			track.tabIndex = 0;
			track.style.setProperty('--radio-track-distance', -distance + 'px');
			track.style.setProperty('--radio-track-duration', Math.max(4, distance / 24 + 2) + 's');
		} else {
			track.removeAttribute('tabindex');
		}
	}

	function measureTracks() {
		document.querySelectorAll('[data-radio-track]').forEach(sizeTrack);
	}

	function observeTracks() {
		if (!trackObserver) {
			measureTracks();
			return;
		}

		trackObserver.disconnect();
		document.querySelectorAll('[data-radio-track]').forEach(function (track) {
			var text = track.querySelector('.caverna-radio-player__track-text');
			if (text) {
				trackObserver.observe(track);
				trackObserver.observe(text);
			}
		});
	}

	function updateNowPlaying(data) {
		var players = document.querySelectorAll('.caverna-radio-player');

		if (!data || !players.length) {
			return;
		}

		players.forEach(function (player) {
			var title = player.querySelector('[data-radio-title]');
			var track = player.querySelector('[data-radio-track]');
			var program = player.querySelector('[data-radio-program]');
			var category = player.querySelector('[data-radio-category]');
			var artwork = player.querySelector('[data-radio-artwork]');

			if (title && data.title) {
				title.textContent = data.title;
			}

			if (track && typeof data.track === 'string') {
				var text = track.querySelector('.caverna-radio-player__track-text') || track;
				var trackText = data.track || track.dataset.radioTrackEmpty;

				if (text.textContent !== trackText) {
					if (track.getAnimations) {
						track.getAnimations().forEach(function (animation) {
							animation.cancel();
						});
					}
					track.classList.remove('has-track-overflow');
					track.scrollLeft = 0;
					text.textContent = trackText;
					track.title = trackText;
					sizeTrack(track);
					if (data.track && track.animate && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
						track.animate([
							{ opacity: 0.55, transform: 'translateY(0.18em)' },
							{ opacity: 1, transform: 'translateY(0)' },
						], { duration: 420, easing: 'ease-out' });
					}
				}
			}

			if (program && data.program) {
				program.textContent = data.program;
			}

			if (category && data.category) {
				category.textContent = data.category;
			}

			if (artwork) {
				var artworkImage = artwork.querySelector('img');
				if (data.artwork) {
					if (!artworkImage) {
						artworkImage = document.createElement('img');
						artworkImage.alt = '';
						artworkImage.loading = 'lazy';
						artwork.appendChild(artworkImage);
					}
					if (artworkImage.getAttribute('src') !== data.artwork) {
						artworkImage.src = data.artwork;
					}
					artwork.hidden = false;
				} else {
					if (artworkImage) {
						artworkImage.remove();
					}
					artwork.hidden = true;
				}
			}
		});
	}

	function refreshNowPlaying() {
		if (!window.cavernaRadio || !window.cavernaRadio.ajaxUrl) {
			return;
		}

		fetch(window.cavernaRadio.ajaxUrl + '?action=caverna_now_playing', {
			credentials: 'same-origin',
		}).then(function (response) {
			return response.json();
		}).then(function (payload) {
			if (payload && payload.success) {
				latestNowPlaying = payload.data;
				updateNowPlaying(latestNowPlaying);
			}
		}).catch(function () {
			return;
		});
	}

	function initRadioPlayers() {
		var players = document.querySelectorAll('.caverna-radio-player');

		if (!players.length) {
			return;
		}

		function getPlayers() {
			return Array.prototype.slice.call(document.querySelectorAll('.caverna-radio-player'));
		}

		function getStoredVolume() {
			var storedVolume;

			try {
				storedVolume = window.localStorage.getItem(volumeStorageKey);
			} catch (error) {
				storedVolume = null;
			}

			if (storedVolume === null) {
				return 80;
			}
			storedVolume = Number(storedVolume);

			if (Number.isNaN(storedVolume)) {
				return 80;
			}

			return Math.max(0, Math.min(100, storedVolume));
		}

		function storeVolume(volume) {
			try {
				window.localStorage.setItem(volumeStorageKey, String(volume));
			} catch (error) {
				return;
			}
		}

		function stateText(state) {
			if ('playing' === state) {
				return 'Reproduciendo';
			}

			if ('loading' === state) {
				return 'Cargando...';
			}

			if ('error' === state) {
				return 'No se pudo reproducir';
			}

			return 'Pausado';
		}

		function stateLabel(state) {
			if ('playing' === state) {
				return 'Pausar Caverna Radio';
			}

			if ('loading' === state) {
				return 'Cargando Caverna Radio';
			}

			return 'Reproducir Caverna Radio';
		}

		function setState(player, state) {
			var button = player.querySelector('.caverna-radio-player__button');
			var status = player.querySelector('.caverna-radio-player__status');

			player.classList.toggle('is-playing', 'playing' === state);
			player.classList.toggle('is-loading', 'loading' === state);
			player.classList.toggle('has-error', 'error' === state);

			var nextStatus = stateText(state);
			if (status && status.textContent !== nextStatus) {
				status.textContent = nextStatus;
			}

			if (button) {
				button.setAttribute('aria-label', stateLabel(state));
			}
		}

		function syncState(state) {
			playerState = state;
			updateFixedVisibility();
			getPlayers().forEach(function (player) {
				setState(player, state);
			});
		}

		function applyVolume(player, volume) {
			var audio = player.querySelector('.caverna-radio-player__audio');
			var volumeRange = player.querySelector('.caverna-radio-player__volume-range');
			var volumeValue = player.querySelector('.caverna-radio-player__volume-value');

			if (audio) {
				audio.volume = volume / 100;
			}

			if (volumeRange) {
				volumeRange.value = String(volume);
			}

			if (volumeValue) {
				volumeValue.textContent = volume + '%';
			}
		}

		function syncVolume(volume) {
			getPlayers().forEach(function (player) {
				applyVolume(player, volume);
			});
		}

		function getMasterAudio() {
			var fixedAudio = document.querySelector('.caverna-radio-player--fixed .caverna-radio-player__audio');
			var firstAudio = document.querySelector('.caverna-radio-player__audio');

			return fixedAudio || firstAudio;
		}

		function updateFixedVisibility() {
			var fixedPlayer = document.querySelector('.caverna-radio-player--fixed');
			if (!fixedPlayer) {
				return;
			}
			var mainPlayers = getPlayers().filter(function (player) {
				return !player.classList.contains('caverna-radio-player--fixed');
			});
			var hasVisibleMain = mainPlayers.some(function (player) {
				var rect = player.getBoundingClientRect();

				return rect.bottom > 80 && rect.top < window.innerHeight - 80;
			});
			var shouldShow = fixedPlayer.contains(document.activeElement) ||
				(mainPlayers.length ? !hasVisibleMain : 'playing' === playerState || 'loading' === playerState);
			var shouldShowBubble = shouldShow && fixedCollapsed;

			if (!shouldShow && fixedCollapsed) {
				fixedCollapsed = false;
			}

			var fixedTrack = fixedPlayer.querySelector('[data-radio-track]');
			var fixedStatus = fixedPlayer.querySelector('.caverna-radio-player__status');
			var expandButton = fixedPlayer.querySelector('[data-radio-expand]');
			var live = shouldShow && !fixedCollapsed && !mainPlayers.length ? 'polite' : 'off';
			fixedTrack.setAttribute('aria-live', live);
			fixedStatus.setAttribute('aria-live', live);
			expandButton.setAttribute('aria-expanded', String(shouldShow && !fixedCollapsed));

			fixedPlayer.classList.toggle('is-visible', shouldShow && !fixedCollapsed);
			fixedPlayer.classList.toggle('is-bubble-visible', shouldShowBubble);
			document.body.classList.toggle('caverna-fixed-player-visible', shouldShow);
			if (!trackObserver && shouldShow && !fixedCollapsed) {
				sizeTrack(fixedTrack);
			}
		}

		function bindMasterAudio() {
			if (masterReady) {
				return;
			}

			masterAudio = getMasterAudio();

			if (!masterAudio) {
				return;
			}

			masterReady = true;
			masterAudio.addEventListener('playing', function () {
				syncState('playing');
			});

			masterAudio.addEventListener('pause', function () {
				syncState('paused');
			});

			masterAudio.addEventListener('waiting', function () {
				syncState('loading');
			});

			masterAudio.addEventListener('error', function () {
				syncState('error');
			});
		}

		function togglePlayback() {
			masterAudio = masterAudio || getMasterAudio();

			if (!masterAudio) {
				return;
			}

			if (masterAudio.paused) {
				syncState('loading');
				masterAudio.play().then(function () {
					syncState('playing');
					document.dispatchEvent(new Event('caverna:radio-start'));
				}).catch(function (error) {
					syncState('error');

					if (window.console && window.console.error) {
						window.console.error('Error al reproducir Caverna Radio:', error);
					}
				});

				return;
			}

			masterAudio.pause();
			syncState('paused');
		}

		bindMasterAudio();

		getPlayers().forEach(function (player) {
			var button = player.querySelector('.caverna-radio-player__button');
			var volumeRange = player.querySelector('.caverna-radio-player__volume-range');
			var collapseButton = player.querySelector('[data-radio-collapse]');
			var expandButton = player.querySelector('[data-radio-expand]');

			if (player.dataset.cavernaRadioReady) {
				return;
			}

			if (!button) {
				return;
			}

			player.dataset.cavernaRadioReady = 'true';
			applyVolume(player, getStoredVolume());

			if (volumeRange) {
				volumeRange.addEventListener('input', function () {
					var volume = Number(volumeRange.value);

					storeVolume(volume);
					syncVolume(volume);
				});
			}

			button.addEventListener('click', togglePlayback);

			if (collapseButton) {
				collapseButton.addEventListener('click', function () {
					var moveFocus = document.activeElement === collapseButton;
					fixedCollapsed = true;
					updateFixedVisibility();
					if (moveFocus && expandButton) {
						expandButton.focus({ preventScroll: true });
					}
				});
			}

			if (expandButton) {
				player.addEventListener('focusout', function () {
					window.requestAnimationFrame(updateFixedVisibility);
				});
				expandButton.addEventListener('click', function () {
					var moveFocus = document.activeElement === expandButton;
					fixedCollapsed = false;
					updateFixedVisibility();
					if (moveFocus && collapseButton) {
						collapseButton.focus({ preventScroll: true });
					}
				});
			}
		});

		syncVolume(getStoredVolume());
		syncState(playerState);

		if (!visibilityReady) {
			visibilityReady = true;
			window.addEventListener('scroll', updateFixedVisibility, { passive: true });
			window.addEventListener('resize', updateFixedVisibility);
			document.addEventListener('caverna:page-load', updateFixedVisibility);
			if (!trackObserver) {
				window.addEventListener('resize', measureTracks);
				if (document.fonts) {
					document.fonts.ready.then(measureTracks);
				}
			}
		}

		if (latestNowPlaying || (window.cavernaRadio && window.cavernaRadio.nowPlaying)) {
			updateNowPlaying(latestNowPlaying || window.cavernaRadio.nowPlaying);
		}
		observeTracks();

		if (!nowPlayingTimer) {
			refreshNowPlaying();
			nowPlayingTimer = window.setInterval(refreshNowPlaying, 20000);
		}
	}

	window.cavernaRadioPlayerInit = initRadioPlayers;
	document.addEventListener('DOMContentLoaded', initRadioPlayers);
}());
