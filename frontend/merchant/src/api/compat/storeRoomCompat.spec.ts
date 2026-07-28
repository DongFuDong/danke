import {
  adaptLegacyBusinessHourValidationQuery,
  adaptLegacyPriceRulePayload,
  adaptLegacyRoomCategoryPayload,
  adaptLegacyRoomPayload,
  adaptLegacyRoomQuery,
  adaptLegacyStorePayload,
  normalizeAuthList,
  normalizeDashboard,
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
    store_name: 'Merchant Store',
    authList: [24, '25'],
    effective_status: 'OPEN',
  });

  assert(store.storeName === 'Merchant Store', 'Merchant store name compatibility failed.');
  assert(store.legacy.authList.join(',') === '24,25', 'Merchant authList normalization failed.');

  const roomCategory = normalizeRoomCategory({
    carport_cate_id: 3,
    cate_name: '棋牌',
    carport_num: 6,
  });

  assert(roomCategory.categoryName === '棋牌', 'Merchant room category name compatibility failed.');

  const room = normalizeRoom({
    room: {
      carport_id: 12,
      carport_name: 'Q01',
      carport_cate_name: '棋牌包间',
      status: 'locked',
    },
    available_actions: ['unlock_room'],
  });

  assert(room.roomName === 'Q01', 'Merchant room name compatibility failed.');
  assert(room.roomState === 'locked', 'Merchant room state compatibility failed.');
  assert(room.availableActions[0] === 'unlock_room', 'Merchant room available actions compatibility failed.');

  const priceRule = normalizePriceRule({
    rule_name: 'Default',
    segments: [
      {
        start: '00:00:00',
        end: '12:00:00',
        price: '68',
        deposit_amount: '100',
        minimum_charge_amount: '30',
        minimum_charge_duration_seconds: 3600,
      },
    ],
  });

  assert(priceRule.segments[0].price === 68, 'Merchant price rule normalization failed.');

  const dashboard = normalizeDashboard({
    stat: {
      total: 10,
      idle: 4,
      in_use: 3,
      cleaning: 2,
      maintenance: 1,
    },
  });

  assert(dashboard.inUse === 3, 'Merchant dashboard normalization failed.');

  const storePayload = adaptLegacyStorePayload({
    storeName: 'Merchant Store',
    phone: '13800138000',
    authList: ['24', '25'],
  });

  assert(storePayload.store_name === 'Merchant Store', 'Merchant legacy store payload adaptation failed.');
  assert((storePayload.auth_list as string[]).length === 2, 'Merchant legacy auth_list adaptation failed.');

  const roomQuery = adaptLegacyRoomQuery({
    carport_cate_id: 5,
    status: 'idle',
  });

  assert(roomQuery.category_id === 5, 'Merchant legacy room query category adaptation failed.');
  assert(roomQuery.room_state === 'idle', 'Merchant legacy room query state adaptation failed.');

  const roomPayload = adaptLegacyRoomPayload({
    carport_name: 'A08',
    carport_cate_id: 5,
  });

  assert(roomPayload.room_name === 'A08', 'Merchant legacy room payload room_name adaptation failed.');
  assert(roomPayload.category_id === 5, 'Merchant legacy room payload category adaptation failed.');

  const categoryPayload = adaptLegacyRoomCategoryPayload({
    cate_name: '台球大厅',
  });

  assert(categoryPayload.category_name === '台球大厅', 'Merchant legacy room category payload adaptation failed.');

  const pricePayload = adaptLegacyPriceRulePayload({
    ruleName: 'Night Rule',
    segments: [{ start: '00:00:00', end: '12:00:00' }],
  });

  assert(pricePayload.rule_name === 'Night Rule', 'Merchant legacy price rule payload adaptation failed.');

  const businessHourQuery = adaptLegacyBusinessHourValidationQuery({
    typeTab: 1,
    startAt: '2026-06-04 12:00:00',
  });

  assert(businessHourQuery.business_type === '1', 'Merchant business hour query business_type adaptation failed.');
  assert(businessHourQuery.occurred_at === '2026-06-04 12:00:00', 'Merchant business hour query occurred_at adaptation failed.');

  const authList = normalizeAuthList({
    auth_list: [24, '25', 26],
  });

  assert(authList.join(',') === '24,25,26', 'Merchant authList helper normalization failed.');
}

run();
