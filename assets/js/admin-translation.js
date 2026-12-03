(function () {
    'use strict';

    function translateTextNode(node, map) {
        var value = node.nodeValue;
        if (!value || !value.trim()) { return; }
        var key = value.trim();
        if (!Object.prototype.hasOwnProperty.call(map, key)) { return; }
        var leading = value.match(/^\s*/)[0];
        var trailing = value.match(/\s*$/)[0];
        node.nodeValue = leading + map[key] + trailing;
    }

    function translateElement(element, map) {
        if (!element || element.nodeType !== 1) { return; }
        var tag = element.tagName.toLowerCase();
        if (/^(script|style|textarea|code|pre)$/.test(tag) || element.isContentEditable) { return; }
        var walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                var parent = node.parentElement;
                if (!parent || /^(script|style|textarea|code|pre)$/.test(parent.tagName.toLowerCase()) || parent.isContentEditable) {
                    return NodeFilter.FILTER_REJECT;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        var nodes = [];
        while (walker.nextNode()) { nodes.push(walker.currentNode); }
        nodes.forEach(function (node) { translateTextNode(node, map); });
        var attributes = ['value', 'placeholder', 'title', 'aria-label'];
        element.querySelectorAll('input,button,textarea,select,[title],[placeholder],[aria-label]').forEach(function (item) {
            attributes.forEach(function (attribute) {
                if (!item.hasAttribute(attribute)) { return; }
                var current = item.getAttribute(attribute);
                var key = current ? current.trim() : '';
                if (key && Object.prototype.hasOwnProperty.call(map, key)) {
                    item.setAttribute(attribute, map[key]);
                }
            });
        });
    }

    function start() {
        var map = window.PixToArticleLegacyTranslationMap;
        if (!map || typeof map !== 'object') { return; }
        translateElement(document.body, map);
        // Legacy admin screens may add content after initial rendering.
        if (window.MutationObserver) {
            var observer = new MutationObserver(function (records) {
                records.forEach(function (record) {
                    record.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) { translateElement(node, map); }
                        else if (node.nodeType === 3) { translateTextNode(node, map); }
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
