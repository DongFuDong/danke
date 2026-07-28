import { createPinia, setActivePinia } from 'pinia';
import { clearCachedUserProfile, clearUserSession, saveCachedUserProfile, saveUserSession } from '../api';
import {
  useAuthStore,
  useBookingDraftStore,
  useLocationStore,
  useMemberAssetStore,
  useOrderQueryStore,
  usePaymentDraftStore,
  useStoreContextStore,
} from './index';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const storage = new Map<string, unknown>();

(globalThis as { uni?: unknown }).uni = {
  getStorageSync(key: string) {
    return storage.get(key);
  },
  setStorageSync(key: string, value: unknown) {
    storage.set(key, value);
  },
  removeStorageSync(key: string) {
    storage.delete(key);
  },
};

function resetState(): void {
  storage.clear();
  clearUserSession();
  clearCachedUserProfile();
  setActivePinia(createPinia());
}

function run(): void {
  resetState();

  saveUserSession({
    token: 'token-1',
    refreshToken: 'refresh-1',
    requires_bind_mobile: false,
  });
  saveCachedUserProfile({
    nickname: 'Tester',
    headimg: '/avatar.png',
    coupon_num: 2,
    integral: 8,
    balance: 9.9,
    total_money: 30,
  });

  const authStore = useAuthStore();
  authStore.hydrate();
  assert(authStore.isLoggedIn, 'Auth store hydrate failed.');
  assert(authStore.profile?.nickname === 'Tester', 'Auth store profile hydrate failed.');

  const locationStore = useLocationStore();
  locationStore.setLocation({
    cityCode: '310000',
    cityName: '上海',
    latitude: 31.23,
    longitude: 121.47,
  });
  const locationStoreReloaded = useLocationStore();
  locationStoreReloaded.hydrate();
  assert(locationStoreReloaded.cityName === '上海', 'Location store persistence failed.');

  const storeContextStore = useStoreContextStore();
  storeContextStore.setCurrentCity({
    cityCode: '310000',
    cityName: '上海',
  });
  storeContextStore.setCurrentStore({
    id: 100,
    storeName: '人民广场店',
    store_name: '人民广场店',
    address: '黄浦区',
    distanceText: '1.2km',
    cover: '',
    pics: [],
    mapPics: [],
    businessStatus: 'OPEN',
    images: [],
    authList: ['可预约'],
    legacy: {
      store_name: '人民广场店',
      authList: ['可预约'],
    },
  });
  const storeContextReloaded = useStoreContextStore();
  storeContextReloaded.hydrate();
  assert(storeContextReloaded.currentStoreId === '100', 'Store context persistence failed.');
  assert(storeContextReloaded.currentCityName === '上海', 'Store city persistence failed.');

  const bookingDraftStore = useBookingDraftStore();
  bookingDraftStore.setDraft({
    storeId: '100',
    storeName: '人民广场店',
    roomId: '200',
    roomName: 'A1',
    bookingDate: '2026-06-10',
    startAt: '2026-06-10 10:00:00',
    endAt: '2026-06-10 12:00:00',
    slotValue: '2026-06-10 10:00:00',
    slotStatus: 'AVAILABLE',
    pricePreview: {
      title: '日间价',
      totalAmount: 100,
      payableAmount: 88,
      depositAmount: 20,
      durationMinutes: 120,
      status: 'AVAILABLE',
      statusText: '可预约',
      summaryText: '￥88.00 / 120 分钟',
    },
    selectedCouponIds: ['C1'],
    memberCardId: 'M1',
    walletAmount: '20.00',
    shareToken: 'share-1',
    shareContext: {
      source: 'spec',
    },
  });
  bookingDraftStore.patchDraft({
    walletAmount: '30.00',
  });
  const bookingDraftReloaded = useBookingDraftStore();
  bookingDraftReloaded.hydrate();
  assert(bookingDraftReloaded.draft?.roomId === '200', 'Booking draft persistence failed.');
  assert(bookingDraftReloaded.draft?.walletAmount === '30.00', 'Booking draft patch failed.');

  const paymentDraftStore = usePaymentDraftStore();
  paymentDraftStore.setDraft({
    scene: 'reservation',
    resourceType: 'booking',
    resourceNo: 'BK-001',
    reservationNo: 'BK-001',
    orderNo: 'ORDER-001',
    selectedChannel: 'wechat',
    paymentIntent: {
      id: 'PAY-001',
    },
    payStatus: 'success',
    lastError: '',
    resultScene: 'success',
    idempotencyKey: 'idem-1',
    polling: true,
  });
  const paymentDraftReloaded = usePaymentDraftStore();
  paymentDraftReloaded.hydrate();
  assert(paymentDraftReloaded.idempotencyKey === 'idem-1', 'Payment draft persistence failed.');
  assert(paymentDraftReloaded.orderNo === 'ORDER-001', 'Payment draft orderNo persistence failed.');

  const orderQueryStore = useOrderQueryStore();
  orderQueryStore.setQuery({
    status: 'PAID',
    keyword: 'BK-001',
  });
  orderQueryStore.rememberOrder('BK-001');
  const orderQueryReloaded = useOrderQueryStore();
  orderQueryReloaded.hydrate();
  assert(orderQueryReloaded.recentOrderNos[0] === 'BK-001', 'Order query persistence failed.');

  const memberAssetStore = useMemberAssetStore();
  memberAssetStore.applyProfile(authStore.profile);
  assert(memberAssetStore.summary.nickname === 'Tester', 'Member asset sync failed.');
}

run();
