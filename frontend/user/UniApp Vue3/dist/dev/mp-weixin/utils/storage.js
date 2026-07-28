"use strict";
function getRuntime() {
  const runtime = globalThis;
  if (runtime.uni) {
    return runtime.uni;
  }
  if (runtime.wx) {
    return runtime.wx;
  }
  return void 0;
}
function readStorage(key, fallback) {
  const runtime = getRuntime();
  if (runtime == null ? void 0 : runtime.getStorageSync) {
    try {
      const value = runtime.getStorageSync(key);
      return value ?? fallback;
    } catch (error) {
      console.warn(`读取存储失败: ${key}`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      const raw = globalThis.localStorage.getItem(key);
      if (!raw) {
        return fallback;
      }
      return JSON.parse(raw);
    } catch (error) {
      console.warn(`读取 localStorage 失败: ${key}`, error);
    }
  }
  return fallback;
}
function writeStorage(key, value) {
  const runtime = getRuntime();
  if (runtime == null ? void 0 : runtime.setStorageSync) {
    try {
      runtime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`写入存储失败: ${key}`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      globalThis.localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
      console.warn(`写入 localStorage 失败: ${key}`, error);
    }
  }
}
function removeStorage(key) {
  const runtime = getRuntime();
  if (runtime == null ? void 0 : runtime.removeStorageSync) {
    try {
      runtime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`删除存储失败: ${key}`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`删除 localStorage 失败: ${key}`, error);
    }
  }
}
exports.readStorage = readStorage;
exports.removeStorage = removeStorage;
exports.writeStorage = writeStorage;
