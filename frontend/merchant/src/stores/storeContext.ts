import { defineStore } from 'pinia';
import type { Store } from '@/api';
import { readStorage, writeStorage } from '@/utils/storage';

const STORE_CONTEXT_STORAGE_KEY = 'supereggshell-merchant-store-context';
const LEGACY_STORE_ID_KEY = 'store_id';

interface PersistedStoreContext {
  currentStoreId: string;
  currentStoreName: string;
  recentStoreIds: string[];
}

interface StoreContextState extends PersistedStoreContext {
  currentStore: Store | null;
  visibleStores: Store[];
}

const defaultState: StoreContextState = {
  currentStoreId: '',
  currentStoreName: '',
  recentStoreIds: [],
  currentStore: null,
  visibleStores: [],
};

function stringifyId(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  return '';
}

export const useMerchantStoreContextStore = defineStore('merchant-store-context', {
  state: (): StoreContextState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<PersistedStoreContext>(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: '',
        currentStoreName: '',
        recentStoreIds: [],
      });
      const legacyStoreId = readStorage<string>(LEGACY_STORE_ID_KEY, '');

      this.currentStoreId = persisted.currentStoreId || legacyStoreId;
      this.currentStoreName = persisted.currentStoreName || '';
      this.recentStoreIds = Array.isArray(persisted.recentStoreIds) ? persisted.recentStoreIds : [];
    },
    setVisibleStores(stores: Store[]) {
      this.visibleStores = Array.isArray(stores) ? stores : [];

      if (!this.currentStore && this.visibleStores.length > 0) {
        this.setCurrentStore(this.visibleStores[0]);
      }
    },
    setCurrentStore(store: Store | null) {
      this.currentStore = store;
      this.currentStoreId = stringifyId(store?.storeId ?? store?.store_id ?? store?.id);
      this.currentStoreName = store?.storeName || store?.store_name || '';
      this.recentStoreIds = [this.currentStoreId, ...this.recentStoreIds.filter((item) => item !== this.currentStoreId)].filter(Boolean).slice(0, 10);
      this.persist();
    },
    persist() {
      writeStorage(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: this.currentStoreId,
        currentStoreName: this.currentStoreName,
        recentStoreIds: this.recentStoreIds,
      } satisfies PersistedStoreContext);
      writeStorage(LEGACY_STORE_ID_KEY, this.currentStoreId);
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
  },
});
