import { hasActionPermission, hasMenuPermission, hasPagePermission } from './merchantPermissions';
import { MERCHANT_APP_ROUTES } from './merchantRoutes';

export interface MerchantOperationEntry {
  key: string;
  title: string;
  description: string;
  route: string;
  sectionKey: string;
  pagePermission?: string;
  menuPermission?: string;
  menuPermissionAny?: string[];
  actionPermissionAny?: string[];
}

export interface MerchantOperationSection {
  key: string;
  title: string;
  description: string;
  entries: MerchantOperationEntry[];
}

interface BuildSectionsOptions {
  menuPermissions: string[];
  pagePermissions: string[];
  actionPermissions: string[];
  includeCore?: boolean;
}

interface OperationSectionDefinition {
  key: string;
  title: string;
  description: string;
}

const SECTION_CATALOG: OperationSectionDefinition[] = [
  {
    key: 'core',
    title: '核心运营',
    description: '工作台、房态、订单和个人中心构成商户最高频的主入口。',
  },
  {
    key: 'store',
    title: '门店管理',
    description: '门店资料、营业状态、房间与价格规则统一从这里进入。',
  },
  {
    key: 'device',
    title: '设备控制',
    description: '公共设备、监控和门禁相关能力统一从设备域进入。',
  },
  {
    key: 'finance',
    title: '财务统计',
    description: '钱包、提现、流水和经营报表都跟随当前门店上下文。',
  },
  {
    key: 'collab',
    title: '协同任务',
    description: '保洁、员工协同、访客维护与提醒设置统一归档。',
  },
];

const ENTRY_CATALOG: MerchantOperationEntry[] = [
  {
    key: 'home',
    title: '工作台',
    description: '查看经营摘要和快捷入口。',
    route: MERCHANT_APP_ROUTES.home,
    sectionKey: 'core',
    pagePermission: 'page.home',
  },
  {
    key: 'board',
    title: '房态看板',
    description: '按门店查看房间状态和现场动作。',
    route: MERCHANT_APP_ROUTES.board,
    sectionKey: 'core',
    pagePermission: 'page.board',
  },
  {
    key: 'order',
    title: '订单管理',
    description: '查看订单列表、详情和处理动作。',
    route: MERCHANT_APP_ROUTES.order,
    sectionKey: 'core',
    pagePermission: 'page.order',
  },
  {
    key: 'me',
    title: '个人中心',
    description: '查看账号、门店和常用入口。',
    route: MERCHANT_APP_ROUTES.me,
    sectionKey: 'core',
    pagePermission: 'page.me',
  },
  {
    key: 'store-index',
    title: '门店配置',
    description: '查看门店配置总览。',
    route: MERCHANT_APP_ROUTES.storeIndex,
    sectionKey: 'store',
    pagePermission: 'page.store',
    menuPermission: 'merchant.menu.store.config',
  },
  {
    key: 'store-profile',
    title: '门店资料',
    description: '维护门店资料和展示信息。',
    route: MERCHANT_APP_ROUTES.storeProfile,
    sectionKey: 'store',
    pagePermission: 'page.store',
    menuPermission: 'merchant.menu.store.config',
  },
  {
    key: 'store-business',
    title: '营业状态',
    description: '维护营业状态和营业时间。',
    route: MERCHANT_APP_ROUTES.storeBusiness,
    sectionKey: 'store',
    pagePermission: 'page.store',
    menuPermission: 'merchant.menu.store.config',
  },
  {
    key: 'store-rooms',
    title: '房间列表',
    description: '查看房型、房间和基础状态。',
    route: MERCHANT_APP_ROUTES.storeRooms,
    sectionKey: 'store',
    pagePermission: 'page.store',
    menuPermission: 'merchant.menu.store.config',
  },
  {
    key: 'store-pricing',
    title: '价格规则',
    description: '查看套餐价和分时规则摘要。',
    route: MERCHANT_APP_ROUTES.storePricing,
    sectionKey: 'store',
    pagePermission: 'page.store',
    menuPermissionAny: ['merchant.menu.store.config', 'merchant.menu.pricing.rules'],
  },
  {
    key: 'device-index',
    title: '设备管理',
    description: '查看设备状态、异常和统一入口。',
    route: MERCHANT_APP_ROUTES.device,
    sectionKey: 'device',
    pagePermission: 'page.device',
  },
  {
    key: 'device-public',
    title: '公共设备',
    description: '绑定和维护公共设备。',
    route: MERCHANT_APP_ROUTES.devicePublic,
    sectionKey: 'device',
    pagePermission: 'page.device',
    menuPermission: 'merchant.menu.device.public',
  },
  {
    key: 'device-video',
    title: '监控设备',
    description: '查看监控设备和播放入口。',
    route: MERCHANT_APP_ROUTES.deviceVideo,
    sectionKey: 'device',
    pagePermission: 'page.device',
    menuPermission: 'merchant.menu.device.video',
  },
  {
    key: 'device-access',
    title: '门禁设备',
    description: '查看门禁、柜门和相关配置。',
    route: MERCHANT_APP_ROUTES.deviceAccess,
    sectionKey: 'device',
    pagePermission: 'page.device',
    menuPermissionAny: ['merchant.menu.device.access', 'merchant.menu.device.cupboard'],
  },
  {
    key: 'wallet-index',
    title: '余额管理',
    description: '查看余额、可提现金额和财务入口。',
    route: MERCHANT_APP_ROUTES.wallet,
    sectionKey: 'finance',
    pagePermission: 'page.wallet',
  },
  {
    key: 'wallet-withdraw',
    title: '提现申请',
    description: '发起门店提现申请。',
    route: MERCHANT_APP_ROUTES.walletWithdraw,
    sectionKey: 'finance',
    pagePermission: 'page.wallet',
    actionPermissionAny: ['finance.withdraw.create', 'wallet.withdraw.create', 'store.update'],
  },
  {
    key: 'wallet-ledger',
    title: '余额流水',
    description: '查看余额变动和分页记录。',
    route: MERCHANT_APP_ROUTES.walletLedger,
    sectionKey: 'finance',
    pagePermission: 'page.wallet',
  },
  {
    key: 'wallet-withdraw-records',
    title: '提现记录',
    description: '查看提现申请记录和状态。',
    route: MERCHANT_APP_ROUTES.walletWithdrawRecords,
    sectionKey: 'finance',
    pagePermission: 'page.wallet',
  },
  {
    key: 'statistic-index',
    title: '营收报表',
    description: '查看营收摘要、图表和排行。',
    route: MERCHANT_APP_ROUTES.statistic,
    sectionKey: 'finance',
    pagePermission: 'page.statistic',
    menuPermission: 'merchant.menu.dashboard.stats',
  },
  {
    key: 'statistic-orders',
    title: '订单统计',
    description: '查看订单统计和趋势。',
    route: MERCHANT_APP_ROUTES.statisticOrders,
    sectionKey: 'finance',
    pagePermission: 'page.statistic',
    menuPermission: 'merchant.menu.dashboard.stats',
  },
  {
    key: 'statistic-store-ranking',
    title: '门店排行',
    description: '查看门店排行和经营对比。',
    route: MERCHANT_APP_ROUTES.statisticStoreRanking,
    sectionKey: 'finance',
    pagePermission: 'page.statistic',
    menuPermission: 'merchant.menu.dashboard.stats',
  },
  {
    key: 'cleaning-index',
    title: '保洁管理',
    description: '处理待清洁、清洁中和其他保洁任务。',
    route: MERCHANT_APP_ROUTES.cleaning,
    sectionKey: 'collab',
    pagePermission: 'page.cleaning',
    menuPermission: 'merchant.menu.cleaning.manage',
  },
  {
    key: 'collab-staff',
    title: '员工协同',
    description: '查看员工账号和协同入口。',
    route: MERCHANT_APP_ROUTES.collabStaff,
    sectionKey: 'collab',
    pagePermission: 'page.member',
    actionPermissionAny: ['member.view', 'member.update'],
  },
  {
    key: 'collab-visitors',
    title: '访客维护',
    description: '维护私域客户和访客信息。',
    route: MERCHANT_APP_ROUTES.collabVisitors,
    sectionKey: 'collab',
    pagePermission: 'page.member',
    actionPermissionAny: ['visitor.view', 'visitor.update', 'member.view', 'member.update'],
  },
  {
    key: 'collab-reminders',
    title: '提醒设置',
    description: '配置包厢提醒和超阈值处理。',
    route: MERCHANT_APP_ROUTES.collabReminders,
    sectionKey: 'collab',
    pagePermission: 'page.member',
  },
];

function hasAnyMenuPermission(menuPermissions: string[], permissionCodes?: string[]): boolean {
  if (!permissionCodes || permissionCodes.length === 0) {
    return true;
  }

  return permissionCodes.some((permissionCode) => hasMenuPermission(menuPermissions, permissionCode));
}

function hasAnyActionPermission(actionPermissions: string[], permissionCodes?: string[]): boolean {
  if (!permissionCodes || permissionCodes.length === 0) {
    return true;
  }

  return permissionCodes.some((permissionCode) => hasActionPermission(actionPermissions, permissionCode));
}

function canAccessEntry(
  entry: MerchantOperationEntry,
  menuPermissions: string[],
  pagePermissions: string[],
  actionPermissions: string[],
): boolean {
  if (!hasPagePermission(pagePermissions, entry.pagePermission)) {
    return false;
  }
  if (entry.menuPermission && !hasMenuPermission(menuPermissions, entry.menuPermission)) {
    return false;
  }
  if (!hasAnyMenuPermission(menuPermissions, entry.menuPermissionAny)) {
    return false;
  }
  if (!hasAnyActionPermission(actionPermissions, entry.actionPermissionAny)) {
    return false;
  }

  return true;
}

export function buildMerchantOperationSections(options: BuildSectionsOptions): MerchantOperationSection[] {
  const includeCore = options.includeCore ?? true;

  return SECTION_CATALOG
    .filter((section) => includeCore || section.key !== 'core')
    .map((section) => ({
      ...section,
      entries: ENTRY_CATALOG.filter(
        (entry) =>
          entry.sectionKey === section.key
          && canAccessEntry(entry, options.menuPermissions, options.pagePermissions, options.actionPermissions),
      ),
    }))
    .filter((section) => section.entries.length > 0);
}
