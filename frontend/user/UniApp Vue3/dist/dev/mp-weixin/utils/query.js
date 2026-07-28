"use strict";
function readQueryValue(query, key) {
  const value = query[key];
  if (typeof value === "string" && value.trim() !== "") {
    return value.trim();
  }
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  return "";
}
exports.readQueryValue = readQueryValue;
