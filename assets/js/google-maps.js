(function () {
    'use strict';

    function initializeMap(element) {
        if (!element || element.dataset.mapInitialized === '1') {
            return;
        }
        var latitude = Number(element.dataset.lat);
        var longitude = Number(element.dataset.lng);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
            return;
        }
        var map = new window.google.maps.Map(element, {
            center: { lat: latitude, lng: longitude },
            zoom: 12,
            mapTypeId: window.google.maps.MapTypeId.ROADMAP
        });
        new window.google.maps.Marker({
            position: { lat: latitude, lng: longitude },
            map: map
        });
        element.dataset.mapInitialized = '1';
    }

    function loadMaps() {
        var elements = document.querySelectorAll('.AUPTAP-google-map');
        if (!elements.length || !window.google || !window.google.maps) {
            return false;
        }
        elements.forEach(initializeMap);
        return true;
    }

    function start() {
        var elements = document.querySelectorAll('.AUPTAP-google-map');
        if (!elements.length) {
            return;
        }
        if (loadMaps()) {
            return;
        }
        var mapConfig = window.AUPTAPGoogleMaps || {};
        var apiKey = typeof mapConfig.apiKey === 'string' ? mapConfig.apiKey : '';
        if (!apiKey) {
            return;
        }
        var callbackName = 'AUPTAP_InitializeGoogleMaps';
        window[callbackName] = loadMaps;
        var script = document.createElement('script');
        script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey) + '&callback=' + callbackName;
        script.async = true;
        script.defer = true;
        script.onerror = function () {
            delete window[callbackName];
        };
        document.head.appendChild(script);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
