import { defineStore } from 'pinia';
import { readStorage, writeStorage } from '@/utils/storage';

const LOCATION_STORAGE_KEY = 'supereggshell-user-location';

export interface UserLocationState {
  cityCode: string;
  cityName: string;
  latitude: number | null;
  longitude: number | null;
}

const defaultState: UserLocationState = {
  cityCode: '',
  cityName: '',
  latitude: null,
  longitude: null,
};

export const useLocationStore = defineStore('user-location', {
  state: (): UserLocationState => ({
    ...defaultState,
  }),
  actions: {
    hydrate() {
      const persisted = readStorage<UserLocationState>(LOCATION_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setLocation(payload: Partial<UserLocationState>) {
      Object.assign(this, payload);
      writeStorage(LOCATION_STORAGE_KEY, {
        cityCode: this.cityCode,
        cityName: this.cityName,
        latitude: this.latitude,
        longitude: this.longitude,
      });
    },
    clear() {
      Object.assign(this, defaultState);
      writeStorage(LOCATION_STORAGE_KEY, defaultState);
    },
  },
});
