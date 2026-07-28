"use strict";
const common_vendor = require("../common/vendor.js");
function usePageState() {
  const loading = common_vendor.ref(false);
  const error = common_vendor.ref("");
  const empty = common_vendor.ref(false);
  return {
    loading: common_vendor.computed(() => loading.value),
    error: common_vendor.computed(() => error.value),
    empty: common_vendor.computed(() => empty.value),
    setLoading(value) {
      loading.value = value;
    },
    setError(message = "") {
      error.value = message;
    },
    setEmpty(value) {
      empty.value = value;
    },
    reset() {
      loading.value = false;
      error.value = "";
      empty.value = false;
    }
  };
}
exports.usePageState = usePageState;
