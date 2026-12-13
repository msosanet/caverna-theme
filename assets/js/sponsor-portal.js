(function () {
	'use strict';

	var panel = document.querySelector('[data-sponsor-panel]');
	if (!panel) {
		return;
	}

	var filters = panel.querySelector('[data-sponsor-filters]');
	var choice = panel.querySelector('[data-sponsor-choice]');
	var sponsors = filters.elements.sponsor;
	var status = panel.querySelector('[data-sponsor-status]');
	var report = panel.querySelector('[data-sponsor-report]');
	var login = panel.querySelector('[data-sponsor-login]');
	var loadingText = status.textContent;
	var sequence = 0;

	function loadReport() {
		var request = ++sequence;
		var body = new URLSearchParams(new FormData(filters));
		body.set('action', 'caverna_sponsor_report');
		status.textContent = loadingText;
		login.hidden = true;
		report.hidden = true;

		fetch(panel.dataset.endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: body }).then(function (response) {
			if (request !== sequence) {
				return null;
			}
			if (response.status === 401) {
				status.textContent = '';
				login.hidden = false;
				filters.hidden = true;
				return null;
			}
			if (response.status === 403) {
				status.textContent = panel.dataset.unassigned;
				return null;
			}
			if (!response.ok) {
				throw new Error('Sponsor report unavailable');
			}
			return response.json();
		}).then(function (payload) {
			if (request !== sequence || !payload) {
				return;
			}
			if (!payload.success) {
				throw new Error('Sponsor report unavailable');
			}
			var data = payload.data;
			sponsors.textContent = '';
			data.choices.forEach(function (item) {
				var option = document.createElement('option');
				option.value = item.id;
				option.textContent = item.name;
				sponsors.appendChild(option);
			});
			sponsors.value = data.sponsor;
			choice.hidden = data.choices.length < 2;
			filters.hidden = false;
			report.innerHTML = data.html;
			report.hidden = false;
			status.textContent = '';
		}).catch(function () {
			if (request === sequence) {
				status.textContent = panel.dataset.error;
			}
		});
	}

	filters.addEventListener('change', loadReport);
	filters.addEventListener('submit', function (event) {
		event.preventDefault();
		loadReport();
	});
	loadReport();
}());
