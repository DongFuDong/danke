"use strict";
function navigateTo(url) {
  var _a;
  const runtime = globalThis.uni;
  (_a = runtime == null ? void 0 : runtime.navigateTo) == null ? void 0 : _a.call(runtime, { url });
}
function switchTab(url) {
  var _a;
  const runtime = globalThis.uni;
  (_a = runtime == null ? void 0 : runtime.switchTab) == null ? void 0 : _a.call(runtime, { url });
}
function relaunch(url) {
  var _a;
  const runtime = globalThis.uni;
  (_a = runtime == null ? void 0 : runtime.reLaunch) == null ? void 0 : _a.call(runtime, { url });
}
function showToast(title) {
  var _a;
  const runtime = globalThis.uni;
  (_a = runtime == null ? void 0 : runtime.showToast) == null ? void 0 : _a.call(runtime, {
    title,
    icon: "none"
  });
}
function navigateBack(delta = 1) {
  var _a;
  const runtime = globalThis.uni;
  (_a = runtime == null ? void 0 : runtime.navigateBack) == null ? void 0 : _a.call(runtime, { delta });
}
function showConfirm(title, content) {
  const runtime = globalThis.uni;
  if (!(runtime == null ? void 0 : runtime.showModal)) {
    return Promise.resolve(true);
  }
  return new Promise((resolve) => {
    var _a;
    (_a = runtime.showModal) == null ? void 0 : _a.call(runtime, {
      title,
      content,
      success: (result) => resolve(Boolean(result.confirm)),
      fail: () => resolve(false)
    });
  });
}
exports.navigateBack = navigateBack;
exports.navigateTo = navigateTo;
exports.relaunch = relaunch;
exports.showConfirm = showConfirm;
exports.showToast = showToast;
exports.switchTab = switchTab;
