import { defineStore } from 'pinia';
import { readStorage, writeStorage } from '@/utils/storage';

const PAYMENT_DRAFT_STORAGE_KEY = 'supereggshell-user-payment-draft';

interface PaymentDraftState {
  scene: string;
  resourceType: string;
  resourceNo: string;
  reservationNo: string;
  orderNo: string;
  selectedChannel: string;
  paymentIntent: Record<string, unknown> | null;
  payStatus: 'idle' | 'success' | 'failed' | 'cancelled';
  lastError: string;
  resultScene: string;
  idempotencyKey: string;
  polling: boolean;
}

const defaultState: PaymentDraftState = {
  scene: '',
  resourceType: '',
  resourceNo: '',
  reservationNo: '',
  orderNo: '',
  selectedChannel: 'wechat',
  paymentIntent: null,
  payStatus: 'idle',
  lastError: '',
  resultScene: '',
  idempotencyKey: '',
  polling: false,
};

export const usePaymentDraftStore = defineStore('user-payment-draft', {
  state: (): PaymentDraftState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<PaymentDraftState>(PAYMENT_DRAFT_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setDraft(payload: Partial<PaymentDraftState>) {
      Object.assign(this, payload);
      this.persist();
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
    persist() {
      writeStorage(PAYMENT_DRAFT_STORAGE_KEY, {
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
        polling: this.polling,
      });
    },
  },
});
