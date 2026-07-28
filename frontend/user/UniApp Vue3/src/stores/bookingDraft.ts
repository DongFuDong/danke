import { defineStore } from 'pinia';
import type { BookingDraft, PriceTrialResult } from '@/types';
import { readStorage, writeStorage } from '@/utils/storage';

const BOOKING_DRAFT_STORAGE_KEY = 'supereggshell-user-booking-draft';

interface BookingDraftState {
  draft: BookingDraft | null;
  selectedRoomId: string;
  selectedSlotValue: string;
  lastPreview: PriceTrialResult | null;
  shareToken: string | null;
}

const defaultState: BookingDraftState = {
  draft: null,
  selectedRoomId: '',
  selectedSlotValue: '',
  lastPreview: null,
  shareToken: null,
};

export const useBookingDraftStore = defineStore('user-booking-draft', {
  state: (): BookingDraftState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<BookingDraftState>(BOOKING_DRAFT_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setDraft(draft: BookingDraft | null) {
      this.draft = draft;
      this.selectedRoomId = draft?.roomId || '';
      this.selectedSlotValue = draft?.slotValue || '';
      this.lastPreview = draft?.pricePreview || null;
      this.shareToken = draft?.shareToken || null;
      this.persist();
    },
    patchDraft(payload: Partial<BookingDraft>) {
      if (!this.draft) {
        return;
      }

      this.setDraft({
        ...this.draft,
        ...payload,
      });
    },
    setShareToken(shareToken: string | null) {
      this.shareToken = shareToken;
      this.persist();
    },
    setLastPreview(preview: PriceTrialResult | null) {
      this.lastPreview = preview;
      if (this.draft) {
        this.draft = {
          ...this.draft,
          pricePreview: preview,
        };
      }
      this.persist();
    },
    setThirdPartyCouponContext(payload: BookingDraft['thirdPartyCouponContext']) {
      if (!this.draft) {
        this.draft = {
          storeId: '',
          storeName: '',
          roomId: '',
          roomName: '',
          bookingDate: '',
          slotValue: '',
          slotStatus: '',
          startAt: '',
          endAt: '',
          pricePreview: null,
          selectedCouponIds: [],
          memberCardId: '',
          walletAmount: '',
          thirdPartyCouponContext: payload || null,
          shareToken: this.shareToken,
          shareContext: null,
        };
      } else {
        this.draft = {
          ...this.draft,
          thirdPartyCouponContext: payload || null,
        };
      }
      this.persist();
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      writeStorage(BOOKING_DRAFT_STORAGE_KEY, {
        draft: this.draft,
        selectedRoomId: this.selectedRoomId,
        selectedSlotValue: this.selectedSlotValue,
        lastPreview: this.lastPreview,
        shareToken: this.shareToken,
      });
    },
  },
});
