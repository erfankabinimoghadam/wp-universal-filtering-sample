(function (global) {
	'use strict';

	function toArray(value) {
		if (Array.isArray(value)) {
			return value.map(String);
		}
		return value === null || value === undefined || value === ''
			? []
			: [String(value)];
	}

	function normalizeMonth(value) {
		return typeof value === 'string' && /^\d{4}-(0[1-9]|1[0-2])$/.test(value)
			? value
			: '';
	}

	function normalizeMonthState(filter, value) {
		let month = normalizeMonth(value) || normalizeMonth(filter.default);
		if (!month) {
			const now = new Date();
			month = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
		}

		let minimum = normalizeMonth(filter.min_month);
		let maximum = normalizeMonth(filter.max_month);
		if (minimum && maximum && minimum > maximum) {
			minimum = '';
			maximum = '';
		}
		if (minimum && month < minimum) return minimum;
		if (maximum && month > maximum) return maximum;
		return month;
	}

	function normalizeStateValue(filter, value) {
		if (filter.type === 'checkbox') return toArray(value);
		if (filter.type === 'month') return normalizeMonthState(filter, value);
		return value === null || value === undefined ? '' : String(value);
	}

	function urlKey(filter, prefix) {
		const key = filter.url || filter.key;
		return prefix ? `${prefix}_${key}` : key;
	}

	function readURLState(filters, prefix, search = global.location.search) {
		const params = new URLSearchParams(search);
		const state = {};

		filters.forEach((filter) => {
			const values = params.getAll(urlKey(filter, prefix))
				.flatMap((value) => value.split(','))
				.map((value) => value.trim())
				.filter(Boolean);
			if (!values.length) return;
			state[filter.key] = filter.type === 'checkbox' ? values : values[0];
		});

		return state;
	}

	function buildInitialState(filters, urlState) {
		const state = {};
		filters.forEach((filter) => {
			if (filter.locked) {
				state[filter.key] = normalizeStateValue(filter, filter.value);
			} else if (Object.prototype.hasOwnProperty.call(urlState, filter.key)) {
				state[filter.key] = normalizeStateValue(filter, urlState[filter.key]);
			} else if (filter.value !== null && filter.value !== undefined) {
				state[filter.key] = normalizeStateValue(filter, filter.value);
			} else {
				state[filter.key] = normalizeStateValue(filter, filter.default);
			}
		});
		return state;
	}

	function mergeControlState(current, incoming, filters) {
		const state = { ...current, ...incoming };
		filters.forEach((filter) => {
			if (filter.locked) {
				state[filter.key] = normalizeStateValue(filter, filter.value);
			}
		});
		return state;
	}

	function buildResetState(filters) {
		const state = {};
		filters.forEach((filter) => {
			if (filter.locked) {
				state[filter.key] = normalizeStateValue(filter, filter.value);
			} else if (filter.type === 'sort' || filter.type === 'range' || filter.type === 'month') {
				state[filter.key] = normalizeStateValue(filter, filter.default);
			} else if (filter.type === 'checkbox') {
				state[filter.key] = [];
			} else {
				state[filter.key] = '';
			}
		});
		return state;
	}

	function updateURL(filters, state, prefix, currentURL = global.location.href) {
		const url = new URL(currentURL);
		filters.forEach((filter) => {
			const key = urlKey(filter, prefix);
			url.searchParams.delete(key);
			if (filter.locked) return;

			const value = state[filter.key];
			if (filter.type === 'checkbox') {
				toArray(value).forEach((entry) => url.searchParams.append(key, entry));
			} else if (value !== null && value !== undefined && value !== '') {
				url.searchParams.set(key, value);
			}
		});

		global.history.replaceState({}, '', url.toString());
		return url;
	}

	function matchesFilter(filter, stateValue, itemValues) {
		if (filter.type === 'sort' || filter.type === 'month') return true;
		if (
			stateValue === ''
			|| stateValue === null
			|| stateValue === undefined
			|| (Array.isArray(stateValue) && stateValue.length === 0)
		) {
			return true;
		}

		const itemValue = itemValues[filter.source || filter.key];
		if (filter.type === 'search') {
			return String(itemValue || '').toLowerCase().includes(String(stateValue).trim().toLowerCase());
		}

		const values = toArray(itemValue);
		if (filter.type === 'checkbox') {
			return toArray(stateValue).some((selected) => values.includes(selected));
		}

		if (filter.type === 'range') {
			const selected = Number(stateValue);
			const itemNumber = Number(itemValue);
			if (!Number.isFinite(selected) || !Number.isFinite(itemNumber)) return true;
			return filter.comparison === 'lte' ? itemNumber <= selected : itemNumber >= selected;
		}

		return values.includes(String(stateValue));
	}

	function itemMatches(filters, state, itemValues) {
		return filters.every((filter) => matchesFilter(filter, state[filter.key], itemValues));
	}

	global.SampleFilterState = Object.freeze({
		buildInitialState,
		buildResetState,
		itemMatches,
		mergeControlState,
		readURLState,
		updateURL,
	});
})(window);
