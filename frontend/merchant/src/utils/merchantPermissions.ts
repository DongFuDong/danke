export interface PermissionRecord {
  code: string;
  label?: string;
  category?: string;
  scope?: string;
  source?: string;
  legacyCode?: string | number;
}

export interface RoleMenuItem {
  key: string;
  title: string;
  route: string;
  permissionCode?: string;
  pagePermission?: string;
  children?: RoleMenuItem[];
}

const MENU_CATALOG: RoleMenuItem[] = [
  {
    key: 'home',
    title: '工作台',
    route: '/pages/home/index',
    permissionCode: 'merchant.menu.dashboard.stats',
    pagePermission: 'page.home',
  },
  {
    key: 'board',
    title: '房态看板',
    route: '/pages/board/index',
    pagePermission: 'page.board',
  },
  {
    key: 'orders',
    title: '订单管理',
    route: '/pages/order/index',
    pagePermission: 'page.order',
  },
  {
    key: 'store-config',
    title: '门店配置',
    route: '/pages/store/index',
    permissionCode: 'merchant.menu.store.config',
    pagePermission: 'page.store',
  },
  {
    key: 'statistic',
    title: '经营统计',
    route: '/pages/statistic/index',
    permissionCode: 'merchant.menu.dashboard.stats',
    pagePermission: 'page.statistic',
  },
  {
    key: 'members',
    title: '员工协同',
    route: '/pages/collab/staff',
    permissionCode: 'merchant.menu.member.manage',
    pagePermission: 'page.member',
  },
  {
    key: 'cleaning',
    title: '保洁任务',
    route: '/pages/cleaning/index',
    permissionCode: 'merchant.menu.cleaning.manage',
    pagePermission: 'page.cleaning',
  },
  {
    key: 'device',
    title: '设备管理',
    route: '/pages/device/index',
    pagePermission: 'page.device',
  },
  {
    key: 'wallet',
    title: '钱包',
    route: '/pages/wallet/index',
    pagePermission: 'page.wallet',
  },
];

function dedupe(items: string[]): string[] {
  return Array.from(new Set(items.filter((item) => item.trim() !== '')));
}

function inferPagePermissions(permissionCodes: string[]): string[] {
  const pages = new Set<string>(['page.home', 'page.board', 'page.order', 'page.me']);

  if (permissionCodes.includes('merchant.menu.store.config') || permissionCodes.includes('store.view')) {
    pages.add('page.store');
  }

  if (
    permissionCodes.includes('merchant.menu.pricing.rules')
    || permissionCodes.includes('pricing.rule.view')
  ) {
    pages.add('page.pricing');
  }

  if (
    permissionCodes.includes('merchant.menu.dashboard.stats')
    || permissionCodes.includes('dashboard.stats.view')
    || permissionCodes.some((item) => item.startsWith('statistic.'))
    || permissionCodes.some((item) => item.startsWith('finance.'))
  ) {
    pages.add('page.statistic');
  }

  if (
    permissionCodes.includes('merchant.menu.member.manage')
    || permissionCodes.includes('member.view')
    || permissionCodes.includes('visitor.view')
  ) {
    pages.add('page.member');
  }

  if (permissionCodes.includes('merchant.menu.cleaning.manage') || permissionCodes.includes('cleaning.task.view')) {
    pages.add('page.cleaning');
  }

  if (
    permissionCodes.some((item) => item.startsWith('wallet.'))
    || permissionCodes.some((item) => item.startsWith('finance.'))
    || permissionCodes.includes('merchant.menu.wallet')
    || permissionCodes.includes('merchant.menu.finance.wallet')
    || permissionCodes.includes('merchant.menu.dashboard.stats')
    || permissionCodes.includes('dashboard.stats.view')
  ) {
    pages.add('page.wallet');
  }

  if (
    permissionCodes.some((item) => item.startsWith('merchant.menu.device.'))
    || permissionCodes.some((item) => item.startsWith('device.'))
  ) {
    pages.add('page.device');
  }

  return Array.from(pages);
}

export function normalizeMerchantPermissions(payload: unknown): PermissionRecord[] {
  if (!Array.isArray(payload)) {
    return [];
  }

  const normalized: PermissionRecord[] = [];

  payload.forEach((item) => {
    if (typeof item === 'string') {
      const code = item.trim();
      if (code) {
        normalized.push({ code, source: 'string' });
      }
      return;
    }

    if (typeof item === 'object' && item !== null) {
      const record = item as Record<string, unknown>;
      const code = typeof record.code === 'string' ? record.code.trim() : '';
      if (!code) {
        return;
      }

      normalized.push({
        code,
        label: typeof record.label === 'string' ? record.label : undefined,
        category: typeof record.category === 'string' ? record.category : undefined,
        scope: typeof record.scope === 'string' ? record.scope : undefined,
        source: typeof record.source === 'string' ? record.source : 'record',
        legacyCode: record.legacyCode as string | number | undefined,
      });
    }
  });

  return normalized;
}

export function splitPermissionCodes(permissionCodes: string[]) {
  const codes = dedupe(permissionCodes);
  const menuPermissions = codes.filter((item) => item.startsWith('merchant.menu.'));
  const actionPermissions = codes.filter((item) => !item.startsWith('merchant.menu.'));
  const pagePermissions = inferPagePermissions(codes);

  return {
    permissionCodes: codes,
    menuPermissions,
    actionPermissions,
    pagePermissions,
  };
}

export function hasMenuPermission(menuPermissions: string[], permissionCode?: string): boolean {
  if (!permissionCode) {
    return true;
  }
  return menuPermissions.includes(permissionCode) || menuPermissions.includes('merchant.super');
}

export function hasPagePermission(pagePermissions: string[], permissionCode?: string): boolean {
  if (!permissionCode) {
    return true;
  }
  return pagePermissions.includes(permissionCode);
}

export function hasActionPermission(actionPermissions: string[], permissionCode?: string): boolean {
  if (!permissionCode) {
    return true;
  }
  return actionPermissions.includes(permissionCode) || actionPermissions.includes('merchant.super');
}

export function buildRoleMenus(menuPermissions: string[], pagePermissions: string[]): RoleMenuItem[] {
  return MENU_CATALOG.filter(
    (item) => hasMenuPermission(menuPermissions, item.permissionCode) && hasPagePermission(pagePermissions, item.pagePermission),
  );
}
