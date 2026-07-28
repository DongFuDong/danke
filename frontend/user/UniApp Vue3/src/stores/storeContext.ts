import { defineStore } from 'pinia';
import type { Store } from '@/api';
import { toStoreCard, type StoreCard } from '@/types';
import { readStorage, writeStorage } from '@/utils/storage';

const STORE_CONTEXT_STORAGE_KEY = 'supereggshell-user-store-context';
const LEGACY_LAST_STORE_KEY = 'wx_last_store_id';

interface PersistedStoreContext {
  currentStoreId: string;
  currentStoreName: string;
  recentStoreIds: string[];
  currentCityCode: string;
  currentCityName: string;
}

interface StoreContextState extends PersistedStoreContext {
  currentStore: StoreCard | null;
}

const defaultState: StoreContextState = {
  currentStoreId: '',
  currentStoreName: '',
  recentStoreIds: [],
  currentCityCode: '',
  currentCityName: '',
  currentStore: null,
};

export const useStoreContextStore = defineStore('user-store-context', {
  state: (): StoreContextState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<PersistedStoreContext>(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: '',
        currentStoreName: '',
        recentStoreIds: [],
        currentCityCode: '',
        currentCityName: '',
      });
      const legacyStoreId = readStorage<string>(LEGACY_LAST_STORE_KEY, '');

      this.currentStoreId = persisted.currentStoreId || legacyStoreId;
      this.currentStoreName = persisted.currentStoreName;
      this.recentStoreIds = Array.isArray(persisted.recentStoreIds) ? persisted.recentStoreIds : [];
      this.currentCityCode = persisted.currentCityCode || '';
      this.currentCityName = persisted.currentCityName || '';
    },
    setCurrentCity(payload: { cityCode?: string; cityName?: string }) {
      this.currentCityCode = payload.cityCode || '';
      this.currentCityName = payload.cityName || '';
      this.persist();
    },
    setCurrentStore(store: Store | StoreCard | null) {
      if (!store) {
        this.currentStore = null;
        this.currentStoreId = '';
        this.currentStoreName = '';
        this.persist();
        return;
      }

      const normalized = 'title' in store && 'businessStatusText' in store ? store : toStoreCard(store as Store);

      this.currentStore = normalized;
      this.currentStoreId = normalized.id;
      this.currentStoreName = normalized.title;
      this.recentStoreIds = [normalized.id, ...this.recentStoreIds.filter((item) => item !== normalized.id)].slice(0, 10);
      this.persist();
    },
    persist() {
      const payload: PersistedStoreContext = {
        currentStoreId: this.currentStoreId,
        currentStoreName: this.currentStoreName,
        recentStoreIds: this.recentStoreIds,
        currentCityCode: this.currentCityCode,
        currentCityName: this.currentCityName,
      };

      writeStorage(STORE_CONTEXT_STORAGE_KEY, payload);
      writeStorage(LEGACY_LAST_STORE_KEY, this.currentStoreId);
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    },
  },
});
