"use strict";
const common_vendor = require("../common/vendor.js");
const utils_storage = require("../utils/storage.js");
const PAYMENT_DRAFT_STORAGE_KEY = "supereggshell-user-payment-draft";
const defaultState = {
  scene: "",
  resourceType: "",
  resourceNo: "",
  reservationNo: "",
  orderNo: "",
  selectedChannel: "wechat",
  paymentIntent: null,
  payStatus: "idle",
  lastError: "",
  resultScene: "",
  idempotencyKey: "",
  polling: false
};
const usePaymentDraftStore = common_vendor.defineStore("user-payment-draft", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(PAYMENT_DRAFT_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setDraft(payload) {
      Object.assign(this, payload);
      this.persist();
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      utils_storage.writeStorage(PAYMENT_DRAFT_STORAGE_KEY, {
        scene: this.scene,
        resourceType: this.resourceType,
        resourceNo: this.resourceNo,
        reservationNo: this.reservationNo,
        orderNo: this.orderNo,
        selectedChannel: this.selectedChannel,
        paymentIntent: this.paymentIntent,
        payStatus: this.payStatus,
        lastError: this.lastError,
        resultScene: this.resultScene,
        idempotencyKey: this.idempotencyKey,
        polling: this.polling
      });
    }
  }
});
exports.usePaymentDraftStore = usePaymentDraftStore;
