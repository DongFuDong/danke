import type { BookingPricePreview, BookingRoomCard, BookingSlotItem } from '@/api/types/booking';
import type {
  Coupon,
  MemberCard,
  PointsTransaction,
  RechargeOrder,
  RechargePlan,
  UserProfile,
  WalletTransaction,
} from '@/api/types/member';
import type { OrderAmountInfo, OrderDetailResource, OrderSummaryResource, OrderTimelineEntry } from '@/api/types/order';
import type { Room, Store } from '@/api/types/storeRoom';
import { getBookingStatusText, getOrderStatusText, getRoomStatusText } from '@/utils/orderStatus';

export interface StoreCard {
  id: string;
  title: string;
  address: string;
  distanceText: string;
  cover: string;
  businessStatus: string;
  businessStatusText: string;
  authTags: string[];
  wifiName?: string;
  wifiPassword?: string;
  imageList?: string[];
  memberHint?: string;
  routeHint?: string;
}

export interface RoomCard {
  id: string;
  title: string;
  subtitle: string;
  features: string[];
  priceText: string;
  status: string;
  statusText: string;
  cover: string;
  capacityText?: string;
  highlightText?: string;
}

export interface TimeSlot {
  value: string;
  label: string;
  startAt: string;
  endAt: string;
  status: string;
  statusText: string;
  clickable: boolean;
  nextDay: boolean;
  reason: string;
}

export interface BookingDraft {
  storeId: string;
  storeName: string;
  roomId: string;
  roomName: string;
  bookingMode?: 'package' | 'custom' | string;
  packagePlanId?: string;
  bookingDate: string;
  slotValue: string;
  slotStatus: string;
  startAt: string;
  endAt: string;
  pricePreview: PriceTrialResult | null;
  selectedCouponIds: string[];
  memberCardId: string;
  walletAmount: string;
  thirdPartyCouponContext?: ThirdPartyCouponContext | null;
  shareToken: string | null;
  shareContext: Record<string, unknown> | null;
}

export interface ThirdPartyCouponContext {
  voucherCode: string;
  channelType: string;
  verifyId: string;
  title: string;
  amountText: string;
  applicableStoreIds: string[];
  applicableRoomTypeIds: string[];
  applicableBusinessTypes: string[];
  applicableDateRanges: Array<Record<string, unknown>>;
  applicableTimeRanges: Array<Record<string, unknown>>;
  supportReservation: boolean;
  precheckSnapshot: Record<string, unknown>;
  precheckStatus: string;
  precheckMessage: string;
}

export interface PriceTrialResult {
  title: string;
  totalAmount: number;
  payableAmount: number;
  depositAmount: number;
  durationMinutes: number;
  status: string;
  statusText: string;
  summaryText: string;
}

export interface OrderSummaryView {
  orderNo: string;
  title: string;
  subtitle: string;
  timeText: string;
  amountText: string;
  status: string;
  statusText: string;
  availableActions: string[];
}

export interface OrderDetailTimelineItem {
  key: string;
  title: string;
  occurredAt: string;
}

export interface OrderDetailView {
  orderNo: string;
  title: string;
  storeId: string;
  roomId: string;
  storeName: string;
  roomName: string;
  status: string;
  statusText: string;
  summaryAmount: string;
  startAt: string | null;
  endAt: string | null;
  bookingTimeText: string;
  paymentMethodText: string;
  timeline: OrderDetailTimelineItem[];
  availableActions: string[];
  thirdPartyCoupon: ThirdPartyCouponContext | null;
  amountDetailRows: Array<{ label: string; value: string }>;
  actionChips: Array<{ key: string; label: string }>;
  shareVisitorCount: number;
  shareRecordCount: number;
  latestShareCode: string;
  renewalCount: number;
  canRenew: boolean;
  canFinishEarly: boolean;
  canOpenDoor: boolean;
  contactMobile: string;
}

export interface MemberAssetCard {
  nickname: string;
  avatar: string;
  couponCount: number;
  points: number;
  balanceText: string;
  levelName: string;
  memberCardCount: number;
}

export interface CouponCard {
  id: string;
  title: string;
  type: string;
  expireText: string;
  freeTimeText: string;
  status: string;
  statusText: string;
  storeName: string;
}

export interface BalanceFlowItem {
  id: string;
  title: string;
  subtitle: string;
  amountText: string;
  direction: string;
  directionText: string;
  createdAtText: string;
}

export interface PointsFlowItem {
  id: string;
  title: string;
  subtitle: string;
  pointsText: string;
  direction: string;
  directionText: string;
  createdAtText: string;
}

export interface RechargePlanCard {
  id: string;
  title: string;
  amountText: string;
  bonusText: string;
}

export interface RechargeOrderCard {
  id: string;
  orderNo: string;
  amountText: string;
  bonusText: string;
  status: string;
  statusText: string;
}

export interface ContentShortcutCard {
  key: string;
  title: string;
  description: string;
  route: string;
  badge?: string;
}

export interface MessageListItem {
  id: string;
  title: string;
  content: string;
  createdAtText: string;
  readText: string;
  isRead: boolean;
}

export interface MediaEntryCard {
  key: string;
  title: string;
  description: string;
  route: string;
  badge?: string;
}

function readRecord(value: unknown): Record<string, unknown> {
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : {};
}

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }

    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
  }

  return '';
}

function readNullableString(...values: unknown[]): string | null {
  const value = readString(...values);
  return value === '' ? null : value;
}

function isDefaultRoomCategory(value: string): boolean {
  return ['默认房型', '默认类型', '默认房间类型', 'default', 'default room type'].includes(value.trim().toLowerCase());
}

function readNumber(...values: unknown[]): number {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const parsed = Number(value);
      if (Number.isFinite(parsed)) {
        return parsed;
      }
    }
  }

  return 0;
}

function normalizeStatus(value: string): string {
  return value.trim().toUpperCase();
}

function getStoreStatusText(status?: string | null): string {
  const map: Record<string, string> = {
    OPEN: '营业中',
    PAUSED: '暂停营业',
    CLOSED: '已关店',
    STOPPED: '已停用',
    MAINTENANCE_UPGRADE: '维护中',
  };

  return map[normalizeStatus(status || '')] || '状态待确认';
}

function getPaymentMethodText(method?: string | null): string {
  const map: Record<string, string> = {
    WECHAT: '微信支付',
    BALANCE: '余额支付',
    CASH: '现金支付',
    MIXED: '组合支付',
  };

  return map[normalizeStatus(method || '')] || method || '支付方式待确认';
}

export function formatAmount(amount: number): string {
  return `¥${amount.toFixed(2)}`;
}

export function formatDateTime(value: string | null | undefined, fallback = '待确认'): string {
  if (!value) {
    return fallback;
  }

  return value.replace('T', ' ').replace(/\.\d+Z?$/, '').replace(/Z$/, '').slice(0, 16);
}

function formatTimeRange(startAt?: string | null, endAt?: string | null): string {
  if (!startAt && !endAt) {
    return '待确认';
  }

  if (startAt && endAt) {
    return `${formatDateTime(startAt)} - ${formatDateTime(endAt)}`;
  }

  return formatDateTime(startAt || endAt || '');
}

function readSummaryAmount(amountInfo: OrderAmountInfo | null | undefined): number {
  if (!amountInfo) {
    return 0;
  }

  return readNumber(
    amountInfo.summary_amount,
    amountInfo.paid_amount,
    amountInfo.final_amount,
    amountInfo.payable_amount,
    amountInfo.channel_paid_amount,
  );
}

export function getCouponStatusText(status?: string): string {
  const map: Record<string, string> = {
    ACTIVE: '可使用',
    USED: '已使用',
    EXPIRED: '已过期',
    DISABLED: '不可用',
  };

  return map[normalizeStatus(status || '')] || '待确认';
}

export function getFlowDirectionText(direction?: string): string {
  const map: Record<string, string> = {
    IN: '收入',
    OUT: '支出',
    CREDIT: '增加',
    DEBIT: '扣减',
  };

  return map[normalizeStatus(direction || '')] || '变动';
}

export function getRechargeOrderStatusText(status?: string): string {
  const map: Record<string, string> = {
    PENDING: '待支付',
    PAID: '已完成',
    CANCELLED: '已取消',
    FAILED: '已失败',
  };

  return map[normalizeStatus(status || '')] || '待确认';
}

export function toStoreCard(record: Store): StoreCard {
  const status = readString(record.effectiveStatus, record.businessStatus, record.manualStatus);
  const tags = Array.isArray(record.authList) ? record.authList.filter(Boolean).map(String) : [];
  const imageList = [
    readString(record.cover, ''),
    ...(Array.isArray(record.images)
      ? record.images.map((item) => readString(readRecord(item).url)).filter(Boolean)
      : []),
    ...(Array.isArray(record.pics) ? record.pics.filter(Boolean).map(String) : []),
  ].filter((item, index, list) => item !== '' && list.indexOf(item) === index);

  return {
    id: readString(record.id, record.storeId, record.store_id),
    title: readString(record.storeName, record.store_name, '未命名门店'),
    address: readString(record.address, '暂无地址'),
    distanceText: readString(record.distanceText, record.distance ? `${record.distance}m` : '', '距离待确认'),
    cover: readString(record.cover, record.pics?.[0], ''),
    businessStatus: status,
    businessStatusText: getStoreStatusText(status),
    authTags: tags.length > 0 ? tags : ['可预约', '包间娱乐'],
    wifiName: readString(record.wifiName),
    wifiPassword: readString(record.wifiPassword),
    imageList,
    memberHint: '会员价、储值抵扣和卡券优惠在确认页统一核算',
    routeHint: '支持到店导航、WiFi 查询和门店权益查看',
  };
}

export function toRoomCard(record: Room | BookingRoomCard): RoomCard {
  const room = record as Room & BookingRoomCard;
  const status = readString(room.roomState, room.room_state);
  const currentPrice = readNumber(room.currentPrice);
  const categoryName = readString(room.categoryName, room.category_name, room.cateName, room.cate_name);
  const subtitle = isDefaultRoomCategory(categoryName) ? '' : categoryName;
  const features = Array.isArray(room.features) ? room.features.filter(Boolean).map(String) : [];
  const roomName = readString(room.roomName, room.room_name, room.carportName, room.carport_name, '未命名房间');
  const capacityMatch = roomName.match(/(\d+)\s*人/);
  const capacityText = capacityMatch ? `${capacityMatch[1]} 人包间` : '';
  const highlightText = features.length > 0 ? features.slice(0, 2).join(' / ') : (subtitle || '支持预约');

  return {
    id: readString(room.id, room.roomId, room.room_id),
    title: roomName,
    subtitle,
    features,
    priceText: currentPrice > 0 ? `${formatAmount(currentPrice)} 起` : '价格待确认',
    status,
    statusText: getRoomStatusText(status),
    cover: readString(room.cover, ''),
    capacityText,
    highlightText,
  };
}

export function toTimeSlot(slot: BookingSlotItem): TimeSlot {
  const status = readString(slot.status, 'available');

  return {
    value: readString(slot.value, slot.display),
    label: readString(slot.display, slot.value, formatDateTime(slot.startAt || slot.start_at)),
    startAt: readString(slot.startAt, slot.start_at),
    endAt: readString(slot.endAt, slot.end_at),
    status,
    statusText: getBookingStatusText(status),
    clickable: Boolean(slot.clickable),
    nextDay: Boolean(slot.nextDay),
    reason: readString(slot.reason, ''),
  };
}

export function toPriceTrialResult(preview: BookingPricePreview): PriceTrialResult {
  const totalAmount = readNumber(preview.totalAmount, preview.total_amount);
  const payableAmount = readNumber(preview.actualPayment, preview.actual_payment, totalAmount);
  const durationMinutes = readNumber(preview.durationMinutes, preview.duration_minutes);
  const status = readString(preview.status, 'AVAILABLE');

  return {
    title: readString(preview.ruleName, '价格试算'),
    totalAmount,
    payableAmount,
    depositAmount: readNumber(preview.depositAmount, preview.deposit_amount),
    durationMinutes,
    status,
    statusText: readString(preview.statusText, preview.status_text, getBookingStatusText(status)),
    summaryText: `${formatAmount(payableAmount)} / ${durationMinutes || 0} 分钟`,
  };
}

export function toOrderSummaryView(record: OrderSummaryResource & Record<string, unknown>): OrderSummaryView {
  const amountInfo = readRecord(record.amounts);
  const storeName = readString(record.store_name, record.storeName);
  const roomName = readString(record.room_name, record.roomName, record.carportName);
  const status = readString(record.status);
  const amount = readNumber(
    amountInfo.paid_amount,
    amountInfo.final_amount,
    amountInfo.summary_amount,
    amountInfo.payable_amount,
  );

  return {
    orderNo: readString(record.order_no, record.orderNo),
    title: roomName || '订单房间待确认',
    subtitle: storeName || '门店待确认',
    timeText: formatTimeRange(readNullableString(record.started_at, record.created_at), readNullableString(record.completed_at)),
    amountText: formatAmount(amount),
    status,
    statusText: readString(record.status_text, record.statusText, getOrderStatusText(status)),
    availableActions: Array.isArray(record.available_actions)
      ? record.available_actions.filter((item): item is string => typeof item === 'string')
      : [],
  };
}

function toOrderTimelineItem(entry: OrderTimelineEntry, index: number): OrderDetailTimelineItem {
  const rawTitle = readString(entry.title, entry.status_text, entry.status, '状态变更');
  const titleMap: Record<string, string> = {
    create_order: '创建订单',
    create_booking_order: '创建预约订单',
    mark_paid: '支付完成',
    start_order: '开始使用',
    confirm_finish: '确认结束',
    complete_order: '订单完成',
    cancel_order: '订单取消',
    request_refund: '申请退款',
    refund_order: '退款完成',
    rollback_start_failure: '开始失败已回退',
    PENDING_PAYMENT: '待支付',
    PAID: '已支付',
    WAIT_USE: '待到店',
    IN_USE: '使用中',
    WAIT_FINAL_PAYMENT: '待尾款',
    COMPLETED: '已完成',
    CANCELLED: '已取消',
    REFUNDING: '退款中',
    REFUNDED: '已退款',
  };

  const normalizedRawTitle = normalizeStatus(rawTitle);

  return {
    key: readString(entry.key, index + 1),
    title: titleMap[rawTitle] || titleMap[normalizedRawTitle] || rawTitle,
    occurredAt: formatDateTime(readNullableString(entry.occurred_at), '时间待确认'),
  };
}

export function toOrderDetailView(record: OrderDetailResource): OrderDetailView {
  const basicInfo = readRecord(record.basic_info);
  const firstItem = Array.isArray(record.items) && record.items.length > 0 ? readRecord(record.items[0]) : {};
  const amountInfo = record.amount_info || {};
  const storeName = readString(basicInfo.store_name, basicInfo.storeName, record.store_name, record.storeName);
  const roomName = readString(
    basicInfo.room_name,
    basicInfo.roomName,
    basicInfo.carport_name,
    basicInfo.carportName,
    record.room_name,
    record.roomName,
  );
  const startAt = readNullableString(
    basicInfo.start_at,
    basicInfo.startAt,
    firstItem.start_at,
    firstItem.startAt,
    basicInfo.started_at,
    basicInfo.startedAt,
  );
  const endAt = readNullableString(
    basicInfo.end_at,
    basicInfo.endAt,
    firstItem.end_at,
    firstItem.endAt,
    basicInfo.completed_at,
    basicInfo.completedAt,
  );
  const status = readString(record.status);
  const timeline = Array.isArray(record.status_timeline) ? record.status_timeline.map(toOrderTimelineItem) : [];
  const thirdPartyCoupon = toThirdPartyCouponContext(readRecord(record.third_party_coupon));
  const availableActions = Array.isArray(record.available_actions)
    ? record.available_actions.filter((item): item is string => typeof item === 'string')
    : [];
  const shareRecords = Array.isArray(record.share_records) ? record.share_records : [];
  const shareVisitors = Array.isArray(record.share_visitors) ? record.share_visitors : [];
  const renewalRecords = Array.isArray(record.renewal_records) ? record.renewal_records : [];
  const latestShareCode = shareRecords.length > 0 ? readString(readRecord(shareRecords[0]).share_code) : '';
  const contactMobile = readString(
    basicInfo.contact_mobile,
    basicInfo.contactMobile,
    basicInfo.store_mobile,
    basicInfo.storeMobile,
  );
  const actionLabelMap: Record<string, string> = {
    detail: '查看订单',
    renew: '续时',
    renewal: '续时',
    create_order_renewal: '续时',
    finish: '提前离店',
    confirm_finish: '提前离店',
    open_door: '开门',
    share: '分享访客',
    share_visitors: '分享访客',
    refund: '申请退款',
  };
  const actionKeys = new Set(['renew', 'renewal', 'create_order_renewal', 'finish', 'confirm_finish', 'open_door', 'share', 'share_visitors']);
  const actionChips = Array.from(
    new Set(
      availableActions
        .filter((item) => actionKeys.has(item))
        .map((item) => ({
          key: item,
          label: actionLabelMap[item] || item,
        })),
    ),
  );
  const amountDetailRows = [
    { label: '订单总额', value: formatAmount(readNumber(amountInfo.original_amount, amountInfo.list_price_amount, amountInfo.summary_amount)) },
    { label: '优惠抵扣', value: formatAmount(readNumber(amountInfo.discount_amount, amountInfo.coupon_amount, amountInfo.benefit_writeoff_amount)) },
    { label: '余额支付', value: formatAmount(readNumber(amountInfo.wallet_principal_amount) + readNumber(amountInfo.wallet_gift_amount)) },
    { label: '实付金额', value: formatAmount(readSummaryAmount(amountInfo)) },
  ].filter((item, index) => index === 3 || item.value !== '¥0.00');

  return {
    orderNo: readString(record.order_no),
    title: [storeName, roomName].filter(Boolean).join(' / ') || '订单详情',
    storeId: readString(basicInfo.store_id, basicInfo.storeId, record.store_id, record.storeId),
    roomId: readString(basicInfo.room_id, basicInfo.roomId, basicInfo.carport_id, basicInfo.carportId, record.room_id, record.roomId),
    storeName: storeName || '门店待确认',
    roomName: roomName || '房间待确认',
    status,
    statusText: readString(record.status_text, getOrderStatusText(status)),
    summaryAmount: formatAmount(readSummaryAmount(amountInfo)),
    startAt,
    endAt,
    bookingTimeText: formatTimeRange(startAt, endAt),
    paymentMethodText: getPaymentMethodText(readNullableString(basicInfo.payment_method, basicInfo.paymentMethod)),
    timeline,
    availableActions,
    thirdPartyCoupon,
    amountDetailRows,
    actionChips,
    shareVisitorCount: shareVisitors.length,
    shareRecordCount: shareRecords.length,
    latestShareCode,
    renewalCount: renewalRecords.length,
    canRenew: availableActions.some((item) => ['renew', 'renewal', 'create_order_renewal'].includes(item)),
    canFinishEarly: availableActions.some((item) => ['finish', 'confirm_finish'].includes(item)),
    canOpenDoor: availableActions.includes('open_door'),
    contactMobile,
  };
}

export function toThirdPartyCouponContext(record: Record<string, unknown>): ThirdPartyCouponContext | null {
  if (Object.keys(record).length === 0) {
    return null;
  }

  const voucherCode = readString(record.voucher_code, record.voucherCode);
  const channelType = readString(record.channel_type, record.channelType);

  if (!voucherCode || !channelType) {
    return null;
  }

  return {
    voucherCode,
    channelType,
    verifyId: readString(record.verify_id, record.verifyId),
    title: readString(record.title, '第三方团购券'),
    amountText: formatAmount(readNumber(record.consume_amount, record.amount)),
    applicableStoreIds: Array.isArray(record.applicable_store_ids) ? record.applicable_store_ids.map(String) : [],
    applicableRoomTypeIds: Array.isArray(record.applicable_room_type_ids) ? record.applicable_room_type_ids.map(String) : [],
    applicableBusinessTypes: Array.isArray(record.applicable_business_types)
      ? record.applicable_business_types.map((item) => String(item).toUpperCase())
      : [],
    applicableDateRanges: Array.isArray(record.applicable_date_ranges) ? (record.applicable_date_ranges as Array<Record<string, unknown>>) : [],
    applicableTimeRanges: Array.isArray(record.applicable_time_ranges) ? (record.applicable_time_ranges as Array<Record<string, unknown>>) : [],
    supportReservation: Boolean(record.support_reservation ?? true),
    precheckSnapshot: readRecord(record.precheck_snapshot || record.precheckSnapshot || record.raw_snapshot),
    precheckStatus: readString(record.precheck_status, record.consume_status, 'SUCCESS'),
    precheckMessage: readString(record.precheck_message, record.message, '团购券可用'),
  };
}

export function toMemberAssetCard(
  profile: UserProfile | null,
  options: {
    balance?: number;
    memberCardCount?: number;
  } = {},
): MemberAssetCard {
  return {
    nickname: readString(profile?.nickname, '未登录用户'),
    avatar: readString(profile?.avatarUrl, profile?.avatar, profile?.headimg),
    couponCount: readNumber(profile?.couponNum, profile?.coupon_num),
    points: readNumber(profile?.points, profile?.integral),
    balanceText: formatAmount(readNumber(options.balance, profile?.balance)),
    levelName: readString(profile?.l?.levelName, profile?.l?.level_name, '普通会员'),
    memberCardCount: readNumber(options.memberCardCount),
  };
}

export function toCouponCard(record: Coupon | MemberCard): CouponCard {
  const status = readString(record.status, 'UNKNOWN');

  return {
    id: readString(record.id, record.memberCardId, record.member_card_id),
    title: readString(record.cardName, record.card_name, '未命名权益'),
    type: readString(record.benefitType, 'benefit'),
    expireText: readString(record.endStr, record.end_str, '有效期待确认'),
    freeTimeText: `${readNumber(record.freeTime, record.free_time)} 分钟`,
    status,
    statusText: getCouponStatusText(status),
    storeName: readString(record.storeName, record.store_name, '全平台'),
  };
}

export function toBalanceFlowItem(record: WalletTransaction): BalanceFlowItem {
  const amount = readNumber(record.amount, record.hxMoney);
  const direction = readString(record.direction, 'UNKNOWN');

  return {
    id: readString(record.id, record.transactionNo),
    title: readString(record.storeName, record.store_name, record.transactionType, '余额变动'),
    subtitle: readString(record.remark, record.storeAddress, record.store_address, '暂无备注'),
    amountText: `${normalizeStatus(direction) === 'OUT' ? '-' : '+'}${formatAmount(Math.abs(amount))}`,
    direction,
    directionText: getFlowDirectionText(direction),
    createdAtText: formatDateTime(readNullableString(record.createTime, record.created_at)),
  };
}

export function toPointsFlowItem(record: PointsTransaction): PointsFlowItem {
  const points = readNumber(record.points);
  const direction = readString(record.direction, 'UNKNOWN');
  const normalizedDirection = normalizeStatus(direction);

  return {
    id: readString(record.id, record.transactionNo),
    title: readString(record.transactionType, '积分变动'),
    subtitle: readString(record.remark, '暂无备注'),
    pointsText: `${normalizedDirection === 'OUT' || normalizedDirection === 'DEBIT' ? '-' : '+'}${points}`,
    direction,
    directionText: getFlowDirectionText(direction),
    createdAtText: formatDateTime(readNullableString(record.createTime)),
  };
}

export function toRechargePlanCard(record: RechargePlan): RechargePlanCard {
  const bonusAmount = readNumber(record.saleMoney);

  return {
    id: readString(record.id),
    title: readString(record.title, '储值方案'),
    amountText: formatAmount(readNumber(record.money)),
    bonusText: bonusAmount > 0 ? `赠送 ${formatAmount(bonusAmount)}` : '无赠送',
  };
}

export function toRechargeOrderCard(record: RechargeOrder): RechargeOrderCard {
  const giftAmount = readNumber(record.giftAmount);

  return {
    id: readString(record.id, record.rechargeOrderNo),
    orderNo: readString(record.rechargeOrderNo, '待确认'),
    amountText: formatAmount(readNumber(record.payableAmount)),
    bonusText: giftAmount > 0 ? `赠送 ${formatAmount(giftAmount)}` : '无赠送',
    status: readString(record.status, 'UNKNOWN'),
    statusText: getRechargeOrderStatusText(readString(record.status)),
  };
}
