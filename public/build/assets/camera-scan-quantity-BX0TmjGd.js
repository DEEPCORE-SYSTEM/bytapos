/* Shared quantity rule for products repeatedly scanned in POS and purchases. */
(function (root, factory) {
    var CameraScanQuantity = factory();

    if (typeof module === "object" && module.exports) module.exports = CameraScanQuantity;
    if (root) root.CameraScanQuantity = CameraScanQuantity;
})(typeof window !== "undefined" ? window : globalThis, function () {
    "use strict";

    function next(current, maximum) {
        var currentNumber = Number(current);
        var maximumNumber = maximum === null || typeof maximum === "undefined" || maximum === ""
            ? null
            : Number(maximum);
        var value = (Number.isFinite(currentNumber) ? currentNumber : 0) + 1;

        if (maximumNumber !== null && Number.isFinite(maximumNumber) && value > maximumNumber) {
            return null;
        }

        return value;
    }

    return { next: next };
});
