import { createPinia } from 'pinia';

export const pinia = createPinia();

export { bootstrapMerchantApp } from './bootstrap';
export { useBoardStateStore } from './boardState';
export { useMerchantOrderStateStore } from './merchantOrderState';
export { useMerchantSessionStore } from './merchantSession';
export { useMerchantStoreContextStore } from './storeContext';
export { useStoreConfigStateStore } from './storeConfigState';
export { useDeviceStateStore } from './deviceState';
export { useWalletStateStore } from './walletState';
export { useStatisticStateStore } from './statisticState';
export { useCleaningStateStore } from './cleaningState';
export { useCollabStateStore } from './collabState';
