/* Prevents one visible barcode from producing repeated scans. */
(function (root, factory) {
    var CameraScanGate = factory();

    if (typeof module === "object" && module.exports) module.exports = CameraScanGate;
    if (root) root.CameraScanGate = CameraScanGate;
})(typeof window !== "undefined" ? window : globalThis, function () {
    "use strict";

    function CameraScanGate(releaseAfterMilliseconds) {
        this.releaseAfterMilliseconds = releaseAfterMilliseconds || 600;
        this.reset();
    }

    CameraScanGate.prototype.detect = function (value, processing, timestamp) {
        var now = typeof timestamp === "number" ? timestamp : Date.now();

        if (value === this.lockedCode) {
            this.lastSeenAt = now;
            return false;
        }
        if (processing) return false;

        this.lockedCode = value;
        this.lastSeenAt = now;

        return true;
    };

    CameraScanGate.prototype.emptyFrame = function (timestamp) {
        var now = typeof timestamp === "number" ? timestamp : Date.now();
        if (this.lockedCode && now - this.lastSeenAt >= this.releaseAfterMilliseconds) {
            this.reset();
            return true;
        }

        return false;
    };

    CameraScanGate.prototype.reset = function () {
        this.lockedCode = "";
        this.lastSeenAt = 0;
    };

    return CameraScanGate;
});
