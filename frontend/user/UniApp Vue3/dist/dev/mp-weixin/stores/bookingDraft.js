"use strict";
const common_vendor = require("../common/vendor.js");
const utils_storage = require("../utils/storage.js");
const BOOKING_DRAFT_STORAGE_KEY = "supereggshell-user-booking-draft";
const defaultState = {
  draft: null,
  selectedRoomId: "",
  selectedSlotValue: "",
  lastPreview: null,
  shareToken: null
};
const useBookingDraftStore = common_vendor.defineStore("user-booking-draft", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(BOOKING_DRAFT_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setDraft(draft) {
      this.draft = draft;
      this.selectedRoomId = (draft == null ? void 0 : draft.roomId) || "";
      this.selectedSlotValue = (draft == null ? void 0 : draft.slotValue) || "";
      this.lastPreview = (draft == null ? void 0 : draft.pricePreview) || null;
      this.shareToken = (draft == null ? void 0 : draft.shareToken) || null;
      this.persist();
    },
    patchDraft(payload) {
      if (!this.draft) {
        return;
      }
      this.setDraft({
        ...this.draft,
        ...payload
      });
    },
    setShareToken(shareToken) {
      this.shareToken = shareToken;
      this.persist();
    },
    setLastPreview(preview) {
      this.lastPreview = preview;
      if (this.draft) {
        this.draft = {
          ...this.draft,
          pricePreview: preview
        };
      }
      this.persist();
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      utils_storage.writeStorage(BOOKING_DRAFT_STORAGE_KEY, {
        draft: this.draft,
        selectedRoomId: this.selectedRoomId,
        selectedSlotValue: this.selectedSlotValue,
        lastPreview: this.lastPreview,
        shareToken: this.shareToken
      });
    }
  }
});
exports.useBookingDraftStore = useBookingDraftStore;
