import { createPinia, setActivePinia } from 'pinia';
import { readMerchantSession, saveMerchantSession } from '@/api';
import { normalizeMerchantContext } from '@/api/compat/merchantContextCompat';
import { useMerchantSessionStore } from './merchantSession';
import { useMerchantStoreContextStore } from './storeContext';
import { useCollabStateStore } from './collabState';
import { useCleaningStateStore } from './cleaningState';
import { useStoreConfigStateStore } from './storeConfigState';
import { useStatisticStateStore } from './statisticState';
import { useWalletStateStore } from './walletState';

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

(globalThis as { localStorage?: Storage }).localStorage = {
  getItem(key: string) {
    const value = storage.get(key);
    return typeof value === 'string' ? value : value ? JSON.stringify(value) : null;
  },
  setItem(key: string, value: string) {
    storage.set(key, value);
  },
  removeItem(key: string) {
    storage.delete(key);
  },
  clear() {
    storage.clear();
  },
  key(index: number) {
    return (Array.from(storage.keys())[index] as string) ?? null;
  },
  get length() {
    return storage.size;
  },
} as Storage;

function resetState(): void {
  storage.clear();
  setActivePinia(createPinia());
}

function run(): void {
  resetState();

  saveMerchantSession({
    token: 'merchant-token',
    sessionId: 'session-1',
    current_store_id: 9,
  });

  const sessionStore = useMerchantSessionStore();
  sessionStore.applyContext(
    normalizeMerchantContext({
      account: {
        nickname: '商户测试',
        mobile: '13800138000',
        accountType: 5,
        roles: ['franchisee'],
      },
      currentStore: {
        store_id: 9,
        store_name: '人民广场店',
        business_status: 'OPEN',
        authList: ['41', '43'],
      },
      currentStoreId: 9,
      membership: {
        visibleStores: [
          {
            store_id: 9,
            store_name: '人民广场店',
            business_status: 'OPEN',
            authList: ['41', '43'],
          },
        ],
      },
      permissionSummary: {
        auth: 0,
        authList: ['41', '43', '21'],
        permissionCodes: ['merchant.menu.store.config', 'room.open', 'device.public.operate'],
      },
    }),
  );

  assert(sessionStore.isLoggedIn, 'Merchant session not marked as logged in.');
  assert(sessionStore.currentRole === 'franchisee', 'Merchant role resolution failed.');
  assert(Boolean(sessionStore.session?.accountName), 'Merchant account name was not persisted from login context.');
  assert(sessionStore.session?.phone === '13800138000', 'Merchant account phone was not persisted from login context.');
  assert(sessionStore.session?.sessionId === 'session-1', 'Merchant session id was not recovered.');
  assert(sessionStore.visibleStores.length === 1, 'Visible store recovery failed.');
  assert(sessionStore.menus.some((item) => item.key === 'store-config'), 'Role menu projection failed.');

  const storeContextStore = useMerchantStoreContextStore();
  storeContextStore.hydrate();
  storeContextStore.setVisibleStores(sessionStore.visibleStores);
  storeContextStore.setCurrentStore(sessionStore.currentStore);

  assert(storeContextStore.currentStoreId === '9', 'Current store persistence failed.');
  assert(storeContextStore.currentStoreName === '人民广场店', 'Current store name persistence failed.');
  assert(String(readMerchantSession().current_store_id || '') === '9', 'Merchant session store id was not synchronized.');

  sessionStore.setCurrentStore({
    id: 12,
    storeId: 12,
    store_id: 12,
    storeName: '静安寺店',
    store_name: '静安寺店',
    businessStatus: 'OPEN',
    business_status: 'OPEN',
    authList: [],
    images: [],
    legacy: {
      store_name: '静安寺店',
      authList: [],
    },
  });
  storeContextStore.setCurrentStore(sessionStore.currentStore);

  assert(storeContextStore.currentStoreId === '12', 'Switched store context persistence failed.');
  assert(String(readMerchantSession().current_store_id || '') === '12', 'Switched store id was not written back to merchant session.');

  const walletStore = useWalletStateStore();
  walletStore.setStoreId(storeContextStore.currentStoreId);
  walletStore.resetPages();
  walletStore.setLedgerPage(3);
  walletStore.setWithdrawPage(2);

  assert(walletStore.storeId === '12', 'Wallet store did not follow current store context.');
  assert(walletStore.ledgerPage === 3, 'Wallet ledger page state update failed.');
  assert(walletStore.withdrawPage === 2, 'Wallet withdraw page state update failed.');

  walletStore.resetPages();
  assert(walletStore.ledgerPage === 1 && walletStore.withdrawPage === 1, 'Wallet page reset failed.');

  const statisticStore = useStatisticStateStore();
  statisticStore.setStoreId(storeContextStore.currentStoreId);
  statisticStore.setPreset('this-week');
  assert(statisticStore.storeId === '12', 'Statistic store did not follow current store context.');
  assert(statisticStore.selectedPreset === 'this-week', 'Statistic preset update failed.');
  assert(Boolean(statisticStore.startDate) && Boolean(statisticStore.endDate), 'Statistic preset range resolution failed.');
  assert(statisticStore.rangeText.includes('-'), 'Statistic range text projection failed.');

  const storeConfigStore = useStoreConfigStateStore();
  storeConfigStore.setStoreId(storeContextStore.currentStoreId);
  storeConfigStore.roomCategories = [
    {
      id: 'cate-1',
      categoryId: 'cate-1',
      category_name: '台球包间',
      categoryName: '台球包间',
      cateName: '台球包间',
      cate_name: '台球包间',
      roomCount: 2,
      availableRoomCount: 1,
    },
  ];
  storeConfigStore.rooms = [
    {
      roomId: 'room-101',
      roomName: 'A01',
      categoryName: '台球包间',
      roomStateText: '使用中',
      featureSummary: '4K 屏幕',
      availableActions: ['lock'],
    },
  ];
  assert(storeConfigStore.roomCategories[0]?.categoryName === '台球包间', 'Store config room category persistence failed.');
  assert(storeConfigStore.selectedRoom('room-101')?.roomName === 'A01', 'Store config selected room projection failed.');
  assert(storeConfigStore.roomCountText() === '1', 'Store config room count text failed.');
  storeConfigStore.pricingCards = [
    {
      key: 'package_1',
      kind: 'package',
      kindText: '套餐价',
      title: '畅玩套餐',
      amountText: '￥128.00',
      durationText: '时长 120 分钟',
      subtitle: '门店套餐价格摘要',
      categoryId: '',
      categoryName: '全店通用',
      segmentCount: 0,
      depositText: '',
      minimumChargeText: '',
      badgeTexts: ['套餐时长 120 分钟', '赠送 20 分钟'],
      segments: [],
    },
    {
      key: 'segment_1',
      kind: 'segment',
      kindText: '分时规则',
      title: '工作日白天',
      amountText: '￥58.00',
      durationText: '首段 10:00 - 14:00',
      subtitle: '覆盖 2 个计费时段',
      categoryId: 'cate-1',
      categoryName: '台球包间',
      segmentCount: 2,
      depositText: '押金 ￥50.00',
      minimumChargeText: '低消 ￥100.00',
      badgeTexts: ['台球包间', '2 个时段', '60 分钟起计'],
      segments: [
        {
          key: 'segment_row_1',
          timeRangeText: '10:00 - 14:00',
          priceText: '￥58.00',
          depositText: '押金 ￥50.00',
          minimumChargeText: '低消 ￥100.00',
          cadenceText: '60 分钟起计',
        },
      ],
    },
    {
      key: 'segment_2',
      kind: 'segment',
      kindText: '分时规则',
      title: '工作日晚间',
      amountText: '￥68.00',
      durationText: '首段 18:00 - 22:00',
      subtitle: '覆盖 1 个计费时段',
      categoryId: 'cate-1',
      categoryName: '台球包间',
      segmentCount: 1,
      depositText: '押金 ￥50.00',
      minimumChargeText: '低消 ￥120.00',
      badgeTexts: ['台球包间', '1 个时段', '按时段计费'],
      segments: [],
    },
  ];
  assert(storeConfigStore.packagePricingCards.length === 1, 'Store config package pricing getter failed.');
  assert(storeConfigStore.segmentPricingCards.length === 2, 'Store config segment pricing getter failed.');
  assert(storeConfigStore.pricingCategoryCount === 1, 'Store config pricing category count getter failed.');

  const collabStore = useCollabStateStore();
  collabStore.setStoreId(storeContextStore.currentStoreId);
  collabStore.staffCards = [
    {
      id: '1',
      name: '张三',
      accountName: 'zhangsan',
      mobile: '13800138000',
      roleText: '保洁',
      permissionSummary: '任务处理',
      statusText: '正常',
    },
    {
      id: '2',
      name: '李四',
      accountName: 'lisi',
      mobile: '13800138001',
      roleText: '保洁',
      permissionSummary: '任务处理',
      statusText: '冻结',
    },
  ];
  collabStore.setStaffKeyword('张');
  assert(collabStore.filteredStaffCards.length === 1, 'Collab staff keyword filter failed.');
  collabStore.setStaffKeyword('lisi');
  assert(collabStore.filteredStaffCards.length === 1 && collabStore.filteredStaffCards[0]?.name === '李四', 'Collab staff account keyword filter failed.');
  collabStore.setStaffKeyword('');
  collabStore.setStaffStatus('2');
  assert(collabStore.filteredStaffCards.length === 1 && collabStore.filteredStaffCards[0]?.name === '李四', 'Collab staff status filter failed.');
  collabStore.visitorCards = [
    {
      id: '88',
      name: '王五',
      mobile: '13800138002',
      note: '晚间访客',
      adminStatusText: '普通访客',
      isAdmin: false,
      isBlacklist: false,
      isVisitPrompt: true,
      recognitionPhoto: '',
      doorName: '正门',
      lastVisitAt: '2026-06-13 20:00',
    },
    {
      id: '89',
      name: '赵六',
      mobile: '13800138003',
      note: '黑名单访客',
      adminStatusText: '管理员访客',
      isAdmin: true,
      isBlacklist: true,
      isVisitPrompt: false,
      recognitionPhoto: '',
      doorName: '侧门',
      lastVisitAt: '2026-06-12 09:00',
    },
  ];
  assert(collabStore.visitorCards[0]?.note === '晚间访客', 'Collab visitor card persistence failed.');
  collabStore.setVisitorKeyword('赵');
  assert(collabStore.filteredVisitorCards.length === 1 && collabStore.filteredVisitorCards[0]?.name === '赵六', 'Collab visitor keyword filter failed.');
  collabStore.setVisitorKeyword('');
  collabStore.setVisitorScope('blacklist');
  assert(collabStore.filteredVisitorCards.length === 1 && collabStore.filteredVisitorCards[0]?.isBlacklist, 'Collab visitor blacklist scope filter failed.');
  collabStore.setVisitorScope('all');
  collabStore.selectedVisitorDetail = collabStore.visitorCards[0] || null;
  assert(collabStore.selectedVisitor?.id === '88', 'Collab selected visitor projection failed.');
  collabStore.clearSelectedVisitorDetail();
  assert(collabStore.selectedVisitor === null, 'Collab selected visitor clear failed.');
  assert(collabStore.visitorLogs.length === 0, 'Collab visitor log clear failed.');
  assert(collabStore.visitorLogPage === 1, 'Collab visitor log page clear failed.');
  collabStore.visitorLogs = [
    {
      key: 'log_1',
      occurredAt: '2026-06-13 20:00',
      doorName: '正门',
      visitorName: '王五',
      note: '首次到店',
      isAdmin: false,
      isBlacklist: false,
      isVisitPrompt: true,
      recognitionPhoto: '',
    },
  ];
  collabStore.visitorLogMeta = { current_page: 1, total_pages: 2 };
  collabStore.visitorLogPage = 1;
  collabStore.resetVisitorLogPages();
  assert(collabStore.visitorLogPage === 1, 'Collab visitor log page reset failed.');

  const cleaningStore = useCleaningStateStore();
  cleaningStore.tasks = [
    {
      id: 'room-1',
      roomId: 'room-1',
      roomName: 'A01',
      roomStatus: 'PENDING_CLEANING',
      roomStatusText: '待清洁',
      categoryName: '棋牌包间',
      durationText: '已用 1 小时 / 总计 2 小时',
      reminderText: '待开始清洁',
      statusText: '待清洁',
      statusTone: 'warning',
      lastActionAt: '2026-06-13 10:00',
      lightOn: false,
      doorOpen: false,
      deviceActions: [],
      taskActions: [
        { key: 'start-cleaning', label: '开始清洁', payload: { carport_id: 'room-1' } },
        { key: 'finish-cleaning', label: '完成清洁', payload: { carport_id: 'room-1' }, disabled: true },
      ],
    },
    {
      id: 'room-2',
      roomId: 'room-2',
      roomName: 'A02',
      roomStatus: 'CLEANING',
      roomStatusText: '清洁中',
      categoryName: '大厅',
      durationText: '已用 0 小时 / 总计 1 小时',
      reminderText: '清洁中任务',
      statusText: '清洁中',
      statusTone: 'warning',
      lastActionAt: '2026-06-13 11:00',
      lightOn: true,
      doorOpen: true,
      deviceActions: [],
      taskActions: [
        { key: 'start-cleaning', label: '开始清洁', payload: { carport_id: 'room-2' }, disabled: true },
        { key: 'finish-cleaning', label: '完成清洁', payload: { carport_id: 'room-2' } },
      ],
    },
    {
      id: 'room-3',
      roomId: 'room-3',
      roomName: 'A03',
      roomStatus: 'IDLE',
      roomStatusText: '空闲中',
      categoryName: '大厅',
      durationText: '已用 0 小时 / 总计 0 小时',
      reminderText: '暂无任务',
      statusText: '空闲中',
      statusTone: 'success',
      lastActionAt: '2026-06-13 09:00',
      lightOn: false,
      doorOpen: false,
      deviceActions: [],
      taskActions: [
        { key: 'start-cleaning', label: '开始清洁', payload: { carport_id: 'room-3' }, disabled: true },
        { key: 'finish-cleaning', label: '完成清洁', payload: { carport_id: 'room-3' }, disabled: true },
      ],
    },
  ];
  assert(cleaningStore.pendingTasks.length === 1 && cleaningStore.pendingTasks[0]?.roomId === 'room-1', 'Cleaning pending task grouping failed.');
  assert(cleaningStore.activeTasks.length === 1 && cleaningStore.activeTasks[0]?.roomId === 'room-2', 'Cleaning active task grouping failed.');
  assert(cleaningStore.completedLikeTasks.length === 1 && cleaningStore.completedLikeTasks[0]?.roomId === 'room-3', 'Cleaning completed-like task grouping failed.');

  collabStore.reminderItems = [
    {
      key: 'reminder_1',
      storeId: '12',
      storeName: '静安寺店',
      roomId: '501',
      roomName: 'A01',
      roomTypeCode: '1',
      roomTypeText: '台球桌台',
      enabled: true,
      enabledText: '已启用',
      needsAttention: true,
      remindFlag: true,
      usedHours: 3,
      thresholdHours: 2,
      usedHoursText: '3 小时',
      thresholdHoursText: '2 小时',
      summary: '当前提醒配置已同步',
      updatedAt: '2026-06-14 10:00',
    },
  ];
  collabStore.syncReminderSelection();
  assert(collabStore.reminderItems[0]?.roomName === 'A01', 'Collab reminder room mapping failed.');
  assert(collabStore.reminderItems[0]?.needsAttention === true, 'Collab reminder attention flag failed.');
  assert(collabStore.selectedReminder?.roomId === '501', 'Collab reminder default selection failed.');
  collabStore.selectReminder('501');
  assert(collabStore.selectedReminderRoomId === '501', 'Collab reminder explicit selection failed.');
  collabStore.reminderItems = [
    ...collabStore.reminderItems,
    {
      key: 'reminder_2',
      storeId: '12',
      storeName: '闈欏畨瀵哄簵',
      roomId: '502',
      roomName: 'A02',
      roomTypeCode: '2',
      roomTypeText: '妫嬬墝妗屽彴',
      enabled: false,
      enabledText: '宸插仠鐢?',
      needsAttention: false,
      remindFlag: false,
      usedHours: 1,
      thresholdHours: 4,
      usedHoursText: '1 灏忔椂',
      thresholdHoursText: '4 灏忔椂',
      summary: '绗簩涓彁閱掗」',
      updatedAt: '2026-06-14 12:00',
    },
  ];
  collabStore.syncReminderSelection('502');
  assert(collabStore.selectedReminder?.roomId === '502', 'Collab reminder selection should follow preferred room id.');
  collabStore.clearReminderSelection();
  collabStore.syncReminderSelection();
  assert(collabStore.selectedReminder?.roomId === '501', 'Collab reminder selection should fall back to first item after clearing.');

  resetState();

  saveMerchantSession({
    token: 'merchant-token-multi',
    sessionId: 'session-multi',
    current_store_id: 17,
  });

  const multiSessionStore = useMerchantSessionStore();
  multiSessionStore.applyContext(
    normalizeMerchantContext({
      account: {
        nickname: '多门店账号',
        mobile: '13800138001',
        accountType: 3,
        roles: ['store_manager'],
      },
      currentStore: {
        store_id: 17,
        store_name: '黄江黄牛浦店',
        business_status: 'OPEN',
        authList: ['21', '31'],
      },
      currentStoreId: 17,
      membership: {
        visibleStores: [
          {
            store_id: 4,
            store_name: '樟木头店',
            business_status: 'OPEN',
            authList: ['21', '31'],
          },
        ],
      },
      memberships: [
        {
          visibleStores: [
            {
              store_id: 17,
              store_name: '黄江黄牛浦店',
              business_status: 'OPEN',
              authList: ['21', '31'],
            },
            {
              store_id: 19,
              store_name: '黄江店',
              business_status: 'OPEN',
              authList: ['21', '31'],
            },
          ],
        },
      ],
      permissionSummary: {
        auth: 1,
        authList: ['21', '31'],
        permissionCodes: ['merchant.menu.store.config', 'room.view'],
      },
    }),
  );
  assert(multiSessionStore.visibleStores.length === 3, 'Multi-store visible store aggregation failed.');
  assert(String(multiSessionStore.currentStore?.storeId || multiSessionStore.currentStore?.store_id || '') === '17', 'Persisted current store should win for multi-store accounts.');

  sessionStore.logout();
  assert(!sessionStore.isLoggedIn, 'Logout did not clear merchant session.');
  assert(!readMerchantSession().current_store_id, 'Logout did not clear merchant session store id.');
}

run();
