"use strict";
const common_vendor = require("../common/vendor.js");
const utils_storage = require("../utils/storage.js");
const LOCATION_STORAGE_KEY = "supereggshell-user-location";
const defaultState = {
  cityCode: "",
  cityName: "",
  latitude: null,
  longitude: null
};
const useLocationStore = common_vendor.defineStore("user-location", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(LOCATION_STORAGE_KEY, defaultState);
      Object.assign(this, persisted);
    },
    setLocation(payload) {
      Object.assign(this, payload);
      utils_storage.writeStorage(LOCATION_STORAGE_KEY, {
        cityCode: this.cityCode,
        cityName: this.cityName,
        latitude: this.latitude,
        longitude: this.longitude
      });
    },
    clear() {
      Object.assign(this, defaultState);
      utils_storage.writeStorage(LOCATION_STORAGE_KEY, defaultState);
    }
  }
});
exports.useLocationStore = useLocationStore;
