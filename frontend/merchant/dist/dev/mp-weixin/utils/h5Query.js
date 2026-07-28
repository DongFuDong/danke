"use strict";
function readSearchParams() {
  var _a;
  if (typeof globalThis === "undefined" || !((_a = globalThis.location) == null ? void 0 : _a.search)) {
    return null;
  }
  try {
    return new URLSearchParams(globalThis.location.search);
  } catch {
    return null;
  }
}
function readH5QueryValue(key) {
  const params = readSearchParams();
  const value = (params == null ? void 0 : params.get(key)) || "";
  return value.trim();
}
exports.readH5QueryValue = readH5QueryValue;
