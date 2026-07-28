import type { MerchantContextResource } from '@/api';

const MOCK_AUTH_LIST = ['1', '21', '24', '31', '32', '33', '34', '38', '41', '42', '43'];

const MOCK_PERMISSION_CODES = [
  'merchant.menu.dashboard.stats',
  'merchant.menu.store.config',
  'merchant.menu.cleaning.manage',
  'merchant.menu.device.public',
  'merchant.menu.device.video',
  'merchant.menu.device.access',
  'merchant.menu.device.debug',
  'merchant.menu.order.manage',
  'merchant.menu.wallet.view',
  'page.home',
  'page.board',
  'page.order',
  'page.wallet',
  'dashboard.stats.view',
  'store.view',
  'store.update',
  'cleaning.task.view',
  'room.view',
  'room.open',
  'order.view',
  'order.detail.view',
  'wallet.view',
  'device.public.view',
  'device.public.update',
  'device.public.operate',
  'device.video.view',
  'device.video.update',
  'device.access.view',
  'device.access.update',
  'device.debug.view',
  'device.debug.manage',
];

function buildMockStore() {
  return {
    id: 17,
    storeId: 17,
    store_id: 17,
    storeName: '兰州兰资环店',
    store_name: '兰州兰资环店',
    businessStatus: 'CLOSED',
    business_status: 'CLOSED',
    effectiveStatus: 'CLOSED',
    effective_status: 'CLOSED',
    status: 'paused',
    authList: MOCK_AUTH_LIST,
    auth_list: MOCK_AUTH_LIST,
    images: [],
    contact_mobile: '17352290053',
    service_phone: '17352290053',
    address: '甘肃省兰州市榆中县资源环境职业技术大学(校本部)甘肃应急管理学院东北侧110米 白记美食3楼',
    legacy: {
      store_name: '兰州兰资环店',
      authList: MOCK_AUTH_LIST,
    },
  };
}

export function createMockMerchantContext(account: string): MerchantContextResource {
  const store = buildMockStore();

  return {
    account: {
      id: 'mock-merchant-user',
      account,
      nickname: '联调演示账号',
      displayName: '联调演示账号',
      mobile: '13800138000',
      accountType: 5,
      roles: ['franchisee'],
    },
    currentStore: store,
    currentStoreId: 17,
    membership: {
      id: 'mock-membership',
      membershipId: 'mock-membership',
      visibleStores: [store],
    },
    permissionSummary: {
      auth: 1,
      authList: MOCK_AUTH_LIST,
      permissionCodes: MOCK_PERMISSION_CODES,
    },
    session: {
      token: 'mock-merchant-token',
      accessToken: 'mock-merchant-token',
      sessionId: 'mock-session-id',
    },
    legacy: {
      franchiseeData: {
        auth: 1,
        authList: MOCK_AUTH_LIST,
        storeId: 17,
        storeName: '兰州兰资环店',
        storeStatus: 'CLOSED',
        accountType: 5,
        nickname: '联调演示账号',
        phone: '13800138000',
      },
    },
  };
}
