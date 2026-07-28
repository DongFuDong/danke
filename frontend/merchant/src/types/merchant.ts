import type { MerchantRole } from '@/utils/merchantRoles';

export interface RoleMenu {
  key: string;
  title: string;
  route: string;
  permissionCode?: string;
  pagePermission?: string;
}

export interface MerchantSession {
  token: string;
  sessionId: string;
  currentRole: MerchantRole;
  roleSet: MerchantRole[];
  permissionCodes: string[];
  menuPermissions: string[];
  actionPermissions: string[];
  pagePermissions: string[];
  legacyAuthList: string[];
  accountName: string;
  phone: string;
}

export interface CurrentStoreContext {
  storeId: string;
  storeName: string;
  storeStatus: string;
  visibleStoreCount: number;
}

export interface RevenueSummaryCard {
  key: string;
  title: string;
  value: string;
  subtitle: string;
  trend?: string;
  tone?: 'primary' | 'success' | 'warning' | 'danger';
}

export interface BoardRoomCard {
  id: string;
  roomName: string;
  categoryName: string;
  roomState: string;
  roomStateText: string;
  roomStateTone: 'success' | 'warning' | 'danger' | 'primary';
  availableActions: string[];
  currentOrderText: string;
  currentOrderNo: string;
  detailRoute: string;
  actionFlags: {
    canOpenDoor: boolean;
    canLock: boolean;
    canUnlock: boolean;
    canQueueCleaning: boolean;
    canResume: boolean;
    canFinishOrder: boolean;
    canRenew: boolean;
    canChangeRoom: boolean;
  };
}

export interface MerchantOrderCard {
  orderNo: string;
  orderId: string;
  reservationNo: string;
  prebookId: string;
  orderTypeText: string;
  statusText: string;
  statusTone: 'success' | 'warning' | 'danger' | 'primary';
  roomName: string;
  storeName: string;
  amountText: string;
  createdAt: string;
  paymentStatusText: string;
  refundStatusText: string;
  detailRoute: string;
  availableActions: string[];
  canCancelReservation: boolean;
  canRenew: boolean;
  canChangeRoom: boolean;
  canFinish: boolean;
}

export interface WalletFlowItem {
  id: string;
  amountText: string;
  typeText: string;
  remark: string;
  createdAt: string;
}

export interface WorkbenchOverviewView {
  revenueText: string;
  orderCountText: string;
  inUseRoomCountText: string;
  pendingCountText: string;
  cards: RevenueSummaryCard[];
}

export interface MerchantOrderDetailMetric {
  key: string;
  label: string;
  value: string;
}

export interface MerchantOrderDetailAction {
  key: 'renew' | 'change-room' | 'finish' | 'cancel-reservation' | 'view-refunds';
  label: string;
  enabled: boolean;
}

export interface MerchantOrderDetailView {
  orderNo: string;
  statusText: string;
  statusTone: 'success' | 'warning' | 'danger' | 'primary';
  orderTypeText: string;
  paymentMethodText: string;
  basicInfo: Array<{ label: string; value: string }>;
  amountCards: MerchantOrderDetailMetric[];
  paymentStatusText: string;
  refundStatusText: string;
  refundSummaryText: string;
  timeline: Array<{
    key: string;
    title: string;
    statusText: string;
    occurredAt: string;
    operatorName: string;
    note: string;
  }>;
  renewals: Array<{ key: string; title: string; timeRange: string; amountText: string; statusText: string }>;
  refunds: Array<{ key: string; amountText: string; statusText: string; requestedAt: string; reason: string }>;
  actions: MerchantOrderDetailAction[];
}

export interface StatisticChartDTO {
  key: string;
  title: string;
  unit: string;
  summaryText: string;
  points: Array<{
    label: string;
    value: number;
    valueText: string;
  }>;
}

export interface StoreProfileView {
  storeId: string;
  storeName: string;
  businessStatusText: string;
  address: string;
  contactPhone: string;
  imageUrls: string[];
  authSummaryText: string;
}

export interface StoreRoomListItem {
  roomId: string;
  roomName: string;
  categoryName: string;
  roomStateText: string;
  featureSummary: string;
  availableActions: string[];
}

export interface PriceRuleSegmentItem {
  key: string;
  timeRangeText: string;
  priceText: string;
  depositText: string;
  minimumChargeText: string;
  cadenceText: string;
}

export interface PriceRuleSummaryCard {
  key: string;
  kind: 'package' | 'segment';
  kindText: string;
  title: string;
  amountText: string;
  durationText: string;
  subtitle: string;
  categoryId: string;
  categoryName: string;
  segmentCount: number;
  depositText: string;
  minimumChargeText: string;
  badgeTexts: string[];
  segments: PriceRuleSegmentItem[];
}

export interface DeviceActionItem {
  key: string;
  label: string;
  description?: string;
  tone?: 'primary' | 'success' | 'warning' | 'danger';
  disabled?: boolean;
  permissionCode?: string;
  actionType?: 'execute' | 'navigate' | 'copy';
  route?: string;
  payload?: Record<string, unknown>;
}

export interface DeviceBindingCard {
  id: string;
  name: string;
  roomId: string;
  roomName: string;
  deviceTypeText: string;
  bindScopeText: string;
  statusText: string;
  statusTone: 'success' | 'warning' | 'danger' | 'primary';
  detailText: string;
  actions: DeviceActionItem[];
}

export interface DeviceDebugRoomCard {
  roomId: string;
  roomName: string;
  categoryName: string;
  roomStateText: string;
  roomStateTone: 'success' | 'warning' | 'danger' | 'primary';
  deviceCount: number;
  deviceCountText: string;
  orderText: string;
  lastOrderEndAt: string;
  debugRoute: string;
}

export interface DeviceStatusCard {
  id: string;
  roomId: string;
  roomName: string;
  deviceTypeText: string;
  statusText: string;
  statusTone: 'success' | 'warning' | 'danger' | 'primary';
  operatorHint: string;
  actions: DeviceActionItem[];
}

export interface MonitorStreamView {
  id: string;
  title: string;
  roomName: string;
  streamUrl: string;
  accessToken: string;
  deviceSerial: string;
  channelNo: string;
  providerText: string;
  statusText: string;
}

export interface CleaningTaskCard {
  id: string;
  roomId: string;
  roomName: string;
  roomStatus: string;
  roomStatusText: string;
  categoryName: string;
  durationText: string;
  reminderText: string;
  statusText: string;
  statusTone: 'success' | 'warning' | 'danger' | 'primary';
  lastActionAt: string;
  lightOn: boolean;
  doorOpen: boolean;
  deviceActions: DeviceActionItem[];
  taskActions: DeviceActionItem[];
}

export interface EmployeeAccountCard {
  id: string;
  name: string;
  accountName: string;
  mobile: string;
  roleText: string;
  permissionSummary: string;
  statusText: string;
}

export interface VisitorCard {
  id: string;
  name: string;
  mobile: string;
  note: string;
  adminStatusText: string;
  isAdmin: boolean;
  isBlacklist: boolean;
  isVisitPrompt: boolean;
  recognitionPhoto: string;
  doorName: string;
  lastVisitAt: string;
}

export interface VisitorLogItem {
  key: string;
  occurredAt: string;
  doorName: string;
  visitorName: string;
  note: string;
  isAdmin: boolean;
  isBlacklist: boolean;
  isVisitPrompt: boolean;
  recognitionPhoto: string;
}

export interface ReminderSettingCard {
  key: string;
  storeId: string;
  storeName: string;
  roomId: string;
  roomName: string;
  roomTypeCode: string;
  roomTypeText: string;
  enabled: boolean;
  enabledText: string;
  needsAttention: boolean;
  remindFlag: boolean;
  usedHours: number;
  thresholdHours: number;
  usedHoursText: string;
  thresholdHoursText: string;
  summary: string;
  updatedAt: string;
}
