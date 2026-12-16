/**
 * Shared City / Place of Birth Autocomplete with Google Places + OpenStreetMap fallback.
 *
 * When Google Maps API fails (e.g. invalid/missing billing key causing gm_authFailure
 * and disabling inputs with an exclamation icon), this helper unlocks the input
 * and provides live city suggestions via OpenStreetMap Photon / Nominatim.
 */
(function (global) {
    'use strict';

    var registry = [];
    var googleFailed = false;

    function estimateTimezoneOffset(lat, lon, countryCode) {
        if (countryCode && countryCode.toUpperCase() === 'IN') {
            return 5.5;
        }
        if (lat >= 6.5 && lat <= 37.5 && lon >= 68.0 && lon <= 97.5) {
            return 5.5;
        }
        return Math.round((lon / 15) * 2) / 2;
    }

    function unlockInput(input) {
        if (!input) return;
        input.disabled = false;
        input.readOnly = false;
        input.classList.remove('gm-err-autocomplete');
        input.style.backgroundImage = 'none';
        if (!input.placeholder || input.placeholder.toLowerCase().indexOf('oops') !== -1) {
            input.placeholder = 'Enter City (e.g. Delhi, Mumbai)';
        }
    }

    async function searchPlaces(query) {
        try {
            var res = await fetch('https://photon.komoot.io/api/?limit=6&q=' + encodeURIComponent(query));
            if (res.ok) {
                var data = await res.json();
                if (data && Array.isArray(data.features) && data.features.length > 0) {
                    return data.features.map(function (f) {
                        var p = f.properties || {};
                        var coords = (f.geometry && f.geometry.coordinates) || [0, 0];
                        var parts = [p.name, p.city, p.state, p.country].filter(function (v, i, arr) {
                            return v && arr.indexOf(v) === i;
                        });
                        return {
                            label: parts.join(', '),
                            lat: parseFloat(coords[1]),
                            lon: parseFloat(coords[0]),
                            countryCode: p.countrycode || ''
                        };
                    });
                }
            }
        } catch (e) {
            // Fallback to Nominatim below
        }

        try {
            var nomRes = await fetch('https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=6&q=' + encodeURIComponent(query));
            if (nomRes.ok) {
                var nomData = await nomRes.json();
                return (nomData || []).map(function (item) {
                    return {
                        label: item.display_name,
                        lat: parseFloat(item.lat),
                        lon: parseFloat(item.lon),
                        countryCode: (item.address && item.address.country_code) || ''
                    };
                });
            }
        } catch (e2) {
            // Ignore network failure
        }
        return [];
    }

    function attachFallbackAutocomplete(cfg) {
        var input = document.getElementById(cfg.inputId);
        var latEl = document.getElementById(cfg.latId);
        var lonEl = document.getElementById(cfg.lonId);
        var tzEl = cfg.tzId ? document.getElementById(cfg.tzId) : null;
        if (!input || input.dataset.osmBound === '1') return;

        input.dataset.osmBound = '1';
        unlockInput(input);

        var parent = input.parentNode;
        if (parent && getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }

        var menu = document.createElement('div');
        menu.className = 'osm-autocomplete-menu';
        menu.style.cssText = 'position:absolute;top:100%;left:0;right:0;z-index:9999;background:#fff;color:#222;border:1px solid #ddd;border-radius:6px;max-height:220px;overflow-y:auto;box-shadow:0 6px 18px rgba(0,0,0,.15);display:none;';
        parent.appendChild(menu);

        var timer = null;

        function applyPlace(item) {
            input.value = item.label;
            if (latEl) latEl.value = item.lat;
            if (lonEl) lonEl.value = item.lon;
            if (tzEl) tzEl.value = estimateTimezoneOffset(item.lat, item.lon, item.countryCode);
            menu.style.display = 'none';
        }

        input.addEventListener('input', function () {
            if (latEl) latEl.value = '';
            if (lonEl) lonEl.value = '';
            var val = input.value.trim();
            clearTimeout(timer);
            if (val.length < 2) {
                menu.style.display = 'none';
                return;
            }
            timer = setTimeout(async function () {
                var results = await searchPlaces(val);
                menu.innerHTML = '';
                if (!results.length) {
                    menu.style.display = 'none';
                    return;
                }
                results.forEach(function (item) {
                    var row = document.createElement('div');
                    row.textContent = item.label;
                    row.style.cssText = 'padding:8px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f1f1f1;';
                    row.addEventListener('mouseenter', function () { row.style.background = '#f8f0f2'; });
                    row.addEventListener('mouseleave', function () { row.style.background = '#fff'; });
                    row.addEventListener('mousedown', function (ev) {
                        ev.preventDefault();
                        applyPlace(item);
                    });
                    menu.appendChild(row);
                });
                menu.style.display = 'block';
            }, 300);
        });

        document.addEventListener('click', function (ev) {
            if (ev.target !== input && !menu.contains(ev.target)) {
                menu.style.display = 'none';
            }
        });
    }

    function activateAllFallbacks() {
        googleFailed = true;
        registry.forEach(function (cfg) {
            attachFallbackAutocomplete(cfg);
        });
    }

    var previousAuthFailure = global.gm_authFailure;
    global.gm_authFailure = function () {
        if (typeof previousAuthFailure === 'function') {
            try { previousAuthFailure(); } catch (e) {}
        }
        activateAllFallbacks();
    };

    function initPlaceAutocomplete(cfg) {
        registry.push(cfg);
        var input = document.getElementById(cfg.inputId);
        var latEl = document.getElementById(cfg.latId);
        var lonEl = document.getElementById(cfg.lonId);
        var tzEl = cfg.tzId ? document.getElementById(cfg.tzId) : null;
        if (!input) return null;

        // Always keep fallback ready if Google Maps script didn't load or failed
        if (googleFailed || !global.google || !global.google.maps || !global.google.maps.places) {
            attachFallbackAutocomplete(cfg);
            return null;
        }

        // Watch for Google injecting gm-err-autocomplete / disabled asynchronously
        var observer = new MutationObserver(function () {
            if (input.disabled || input.classList.contains('gm-err-autocomplete')) {
                observer.disconnect();
                activateAllFallbacks();
            }
        });
        observer.observe(input, { attributes: true, attributeFilter: ['disabled', 'class', 'placeholder'] });

        var autocomplete = new google.maps.places.Autocomplete(input);
        autocomplete.addListener('place_changed', function () {
            var place = autocomplete.getPlace();
            if (place && place.geometry && place.geometry.location) {
                if (latEl) latEl.value = place.geometry.location.lat();
                if (lonEl) lonEl.value = place.geometry.location.lng();
                if (typeof cfg.onPlaceSelected === 'function') {
                    cfg.onPlaceSelected(place.geometry.location.lat(), place.geometry.location.lng());
                } else if (tzEl) {
                    tzEl.value = estimateTimezoneOffset(place.geometry.location.lat(), place.geometry.location.lng(), '');
                }
            }
        });

        // Clear stale coords when user edits text manually
        input.addEventListener('input', function () {
            if (!googleFailed) {
                if (latEl) latEl.value = '';
                if (lonEl) lonEl.value = '';
            }
        });

        return autocomplete;
    }

    async function ensurePlaceCoordinates(inputId, latId, lonId, tzId) {
        var input = document.getElementById(inputId);
        var latEl = document.getElementById(latId);
        var lonEl = document.getElementById(lonId);
        var tzEl = tzId ? document.getElementById(tzId) : null;

        if (latEl && lonEl && latEl.value && lonEl.value) {
            return true;
        }
        if (!input || !input.value.trim()) {
            return false;
        }

        var results = await searchPlaces(input.value.trim());
        if (results.length > 0) {
            var best = results[0];
            input.value = best.label;
            if (latEl) latEl.value = best.lat;
            if (lonEl) lonEl.value = best.lon;
            if (tzEl && !tzEl.value) {
                tzEl.value = estimateTimezoneOffset(best.lat, best.lon, best.countryCode);
            }
            return true;
        }
        return false;
    }

    global.initPlaceAutocomplete = initPlaceAutocomplete;
    global.ensurePlaceCoordinates = ensurePlaceCoordinates;
})(window);
