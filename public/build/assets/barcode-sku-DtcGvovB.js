(function (root) {
    "use strict";

    function create(prefixes) {
        function normalize(raw) {
            var value = String(raw == null ? "" : raw).replace(/^[ \t\r\n]+|[ \t\r\n]+$/g, "");
            return value.length > 3 && prefixes.includes(value.slice(0, 3)) ? value.slice(3) : value;
        }

        // The incoming scan is already normalized. Only compare complete variation codes.
        function match(products, code) {
            var matches = (products || []).filter(function (item) {
                var sku = String(item.sub_sku || item.sku || "");
                return [sku, normalize(sku)].some(function (value) {
                    return value.toLowerCase() === code.toLowerCase();
                });
            });
            return matches.length === 1 ? matches[0] : null;
        }

        return { normalize: normalize, match: match };
    }

    if (typeof module === "object") module.exports = create;
    else root.BarcodeSku = create(JSON.parse(document.currentScript.dataset.prefixes));
})(typeof window === "undefined" ? globalThis : window);
