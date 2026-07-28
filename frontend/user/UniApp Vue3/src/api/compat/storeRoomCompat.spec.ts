import {
  adaptLegacyBusinessHourValidationQuery,
  adaptLegacyPricePreviewQuery,
  adaptLegacyRoomListQuery,
  adaptLegacyStoreListQuery,
  normalizeAuthList,
  normalizeBusinessHoursValidation,
  normalizePriceRule,
  normalizeRoom,
  normalizeRoomCategory,
  normalizeStore,
} from './storeRoomCompat';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const store = normalizeStore({
    id: 8,
    store_name: 'Alpha Store',
    authList: [1, '11'],
    pics: ['/cover.png'],
    mapPics: ['/map.png'],
    effective_status: 'OPEN',
  });

  assert(store.storeName === 'Alpha Store', 'Store name compatibility failed.');
  assert(store.store_name === 'Alpha Store', 'Legacy store_name compatibility failed.');
  assert(store.authList.length === 2, 'Store authList compatibility failed.');
  assert(store.legacy.authList[0] === '1', 'Store authList normalization failed.');

  const category = normalizeRoomCategory({
    carport_cate_id: 6,
    cate_name: 'Billiards',
    carport_num: 12,
    free_num: 5,
  });

  assert(category.categoryName === 'Billiards', 'Room category name compatibility failed.');
  assert(category.cate_name === 'Billiards', 'Legacy cate_name compatibility failed.');
  assert(category.roomCount === 12, 'Room category count compatibility failed.');

  const room = normalizeRoom({
    carport_id: 18,
    carport_name: 'A08',
    carport_cate_name: 'VIP Room',
    status: 'idle',
    price: '58.5',
    booked_times: [{ start: '12:00', end: '13:00' }],
  });

  assert(room.roomName === 'A08', 'Room name compatibility failed.');
  assert(room.carport_name === 'A08', 'Legacy carport_name compatibility failed.');
  assert(room.category_name === 'VIP Room', 'Room category compatibility failed.');
  assert(room.currentPrice === 58.5, 'Room current price compatibility failed.');
  assert(room.reservationSlots.length === 1, 'Room reservation slot compatibility failed.');

  const priceRule = normalizePriceRule({
    rule_name: 'Default Rule',
    current_price: '66',
    segments: [
      {
        start: '00:00:00',
        end: '12:00:00',
        price: '66',
        deposit_amount: '100',
        minimum_charge_amount: '30',
        minimum_charge_duration_seconds: 3600,
      },
    ],
  });

  assert(priceRule.ruleName === 'Default Rule', 'Price rule name compatibility failed.');
  assert(priceRule.segments[0].depositAmount === 100, 'Price segment deposit compatibility failed.');

  const validation = normalizeBusinessHoursValidation({
    valid: 1,
    next_open_at: '2026-06-04 10:00:00',
  });

  assert(validation.valid === true, 'Business hour validation compatibility failed.');
  assert(validation.nextOpenAt === '2026-06-04 10:00:00', 'Business hour next open compatibility failed.');

  const storeQuery = adaptLegacyStoreListQuery({
    store_name: 'Alpha',
    lat: '30.1',
    lng: '120.2',
    typeTab: 1,
    pageSize: 20,
  });

  assert(storeQuery.keyword === 'Alpha', 'Legacy store list keyword adaptation failed.');
  assert(storeQuery.latitude === '30.1', 'Legacy store list latitude adaptation failed.');
  assert(storeQuery.business_type === '1', 'Legacy store list business type adaptation failed.');

  const roomQuery = adaptLegacyRoomListQuery({
    carport_cate_id: 6,
    status: 'idle',
  });

  assert(roomQuery.category_id === 6, 'Legacy room list category adaptation failed.');
  assert(roomQuery.room_state === 'idle', 'Legacy room list state adaptation failed.');

  const pricePreviewQuery = adaptLegacyPricePreviewQuery({
    startTime: '2026-06-04 12:00:00',
    play_time: 60,
    planId: 9,
  });

  assert(pricePreviewQuery.start_at === '2026-06-04 12:00:00', 'Legacy price preview start adaptation failed.');
  assert(pricePreviewQuery.duration_minutes === 60, 'Legacy price preview duration adaptation failed.');
  assert(pricePreviewQuery.package_plan_id === 9, 'Legacy price preview plan adaptation failed.');

  const businessHourQuery = adaptLegacyBusinessHourValidationQuery({
    typeTab: 2,
    startAt: '2026-06-04 12:00:00',
  });

  assert(businessHourQuery.business_type === '2', 'Legacy business hour business_type adaptation failed.');
  assert(businessHourQuery.occurred_at === '2026-06-04 12:00:00', 'Legacy business hour occurred_at adaptation failed.');

  const authList = normalizeAuthList({
    auth_list: ['24', 25, '26'],
  });

  assert(authList.join(',') === '24,25,26', 'Auth list normalization failed.');
}

run();
