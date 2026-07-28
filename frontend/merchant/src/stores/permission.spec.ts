import { buildRoleMenus, hasActionPermission, hasMenuPermission, hasPagePermission, splitPermissionCodes } from '@/utils/merchantPermissions';
import { toMerchantOrderCard, toMerchantOrderDetailView } from '@/types';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const split = splitPermissionCodes([
    'merchant.menu.store.config',
    'store.view',
    'store.update',
    'room.open',
    'merchant.menu.dashboard.stats',
    'dashboard.stats.view',
    'merchant.menu.cleaning.manage',
  ]);

  assert(hasMenuPermission(split.menuPermissions, 'merchant.menu.store.config'), 'Menu permission failed.');
  assert(hasActionPermission(split.actionPermissions, 'room.open'), 'Action permission failed.');
  assert(hasPagePermission(split.pagePermissions, 'page.store'), 'Page permission failed.');
  assert(hasPagePermission(split.pagePermissions, 'page.statistic'), 'Statistic page permission failed.');

  const menus = buildRoleMenus(split.menuPermissions, split.pagePermissions);
  assert(menus.some((item) => item.key === 'store-config'), 'Role menu build failed.');
  assert(menus.some((item) => item.key === 'statistic'), 'Statistic menu build failed.');

  const noWalletSplit = splitPermissionCodes(['room.open']);
  assert(!hasPagePermission(noWalletSplit.pagePermissions, 'page.wallet'), 'Wallet page should not be open by default.');
  assert(!hasPagePermission(noWalletSplit.pagePermissions, 'page.statistic'), 'Statistic page should not be open by default.');

  const legacyWalletSplit = splitPermissionCodes(['dashboard.stats.view']);
  assert(hasPagePermission(legacyWalletSplit.pagePermissions, 'page.wallet'), 'Legacy wallet permission projection failed.');
  assert(hasPagePermission(legacyWalletSplit.pagePermissions, 'page.statistic'), 'Legacy statistic permission projection failed.');

  const semanticWalletSplit = splitPermissionCodes(['merchant.menu.finance.wallet']);
  assert(hasPagePermission(semanticWalletSplit.pagePermissions, 'page.wallet'), 'Semantic wallet permission projection failed.');

  const storeEditSplit = splitPermissionCodes(['store.update']);
  assert(hasActionPermission(storeEditSplit.actionPermissions, 'store.update'), 'Store update permission should be available for editable store pages.');

  const orderCard = toMerchantOrderCard({
    order_no: 'ORDER-1',
    order_type: 'ROOM',
    status: 'WAIT_USE',
    room_name: 'A01',
    store_name: 'Test Store',
    amounts: {
      payable_amount: '88.00',
    },
    available_actions: ['change_room'],
    legacy: {
      paymentAmount: '88.00',
      totalMoney: '88.00',
    },
  } as never);

  assert(!orderCard.canRenew, 'Order card should honor available_actions first when renew is absent.');
  assert(orderCard.canChangeRoom, 'Order card should enable change room from available_actions.');

  const orderDetail = toMerchantOrderDetailView({
    order_no: 'ORDER-2',
    order_type: 'ROOM',
    status: 'WAIT_USE',
    basic_info: {
      room_name: 'A02',
      store_name: 'Test Store',
      reservation_no: 'RES-2',
    },
    amount_info: {},
    status_timeline: [],
    renewal_records: [],
    refund_records: [],
    event_records: [],
    device_actions: [],
    share_visitors: [],
    share_records: [],
    available_actions: ['cancel_reservation'],
  } as never);

  assert(orderDetail.actions.find((item) => item.key === 'cancel-reservation')?.enabled, 'Order detail should enable cancel reservation from available_actions.');
  assert(orderDetail.actions.find((item) => item.key === 'renew')?.enabled === false, 'Order detail should not enable renew when action is absent.');
}

run();
