"use strict";
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value.trim();
  }
  return "";
}
function readStringValue(value, fallback = "") {
  return typeof value === "string" && value.trim() !== "" ? value.trim() : fallback;
}
function readNullableString(value, fallback = "") {
  if (value === null || value === void 0) {
    return fallback;
  }
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  return readStringValue(value, fallback);
}
function readNumberValue(value, fallback = 0) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return value;
  }
  if (typeof value === "string" && value.trim() !== "") {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric : fallback;
  }
  return fallback;
}
function summarizeList(items, emptyText = "无") {
  const filtered = items.map((item) => item.trim()).filter(Boolean);
  return filtered.length > 0 ? filtered.join(" / ") : emptyText;
}
function toDateTimeText(value, fallback = "-") {
  const text = readStringValue(value, fallback);
  return text === fallback ? fallback : text.replace("T", " ").slice(0, 16);
}
exports.readNullableString = readNullableString;
exports.readNumberValue = readNumberValue;
exports.readStringValue = readStringValue;
exports.stringifyId = stringifyId;
exports.summarizeList = summarizeList;
exports.toDateTimeText = toDateTimeText;
