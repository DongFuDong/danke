"use strict";
const common_vendor = require("../common/vendor.js");
function useRequestStatus() {
  const pendingCount = common_vendor.ref(0);
  const lastError = common_vendor.ref("");
  return {
    pending: common_vendor.computed(() => pendingCount.value > 0),
    lastError: common_vendor.computed(() => lastError.value),
    async wrap(task) {
      pendingCount.value += 1;
      lastError.value = "";
      try {
        return await task();
      } catch (error) {
        lastError.value = error instanceof Error ? error.message : "请求失败";
        throw error;
      } finally {
        pendingCount.value = Math.max(0, pendingCount.value - 1);
      }
    }
  };
}
exports.useRequestStatus = useRequestStatus;
