import { createPinia } from 'pinia';

export const pinia = createPinia();

export { bootstrapUserApp } from './bootstrap';
export { useAuthStore } from './auth';
export { useLocationStore } from './location';
export { useStoreContextStore } from './storeContext';
export { useBookingDraftStore } from './bookingDraft';
export { usePaymentDraftStore } from './paymentDraft';
export { useOrderQueryStore } from './orderQuery';
export { useMemberAssetStore } from './memberAsset';
