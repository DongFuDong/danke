import { attachLegacyMerchantOrderCompat, type CompatibleMerchantOrder } from './compat/orderCompat';
import {
  convertOrderTimeline,
  formatOrderMoney,
  getOrderStatusText,
  getOrderTypeText,
  getPaymentMethodText,
  type TimelineViewItem,
} from './orderDisplay';
import type {
  MerchantOrderFilterModel,
  OrderAmountInfo,
  OrderDetailResource,
  OrderDeviceActionRecord,
  OrderEventRecord,
  OrderRefundRecord,
  OrderRenewalRecord,
  OrderShareRecord,
  OrderShareVisitorRecord,
  OrderSummaryResource,
} from './types/order';

export interface MerchantOrderListPageState {
  filters: MerchantOrderFilterModel;
  columns: string[];
}

export interface MerchantOrderDetailPageState {
  orderNo: string;
  statusText: string;
  orderTypeText: string;
  paymentMethodText: string;
  amountCards: Array<{ key: string; label: string; value: string }>;
  timeline: TimelineViewItem[];
  renewals: OrderRenewalRecord[];
  refunds: OrderRefundRecord[];
  events: OrderEventRecord[];
  deviceActions: OrderDeviceActionRecord[];
  shareVisitors: OrderShareVisitorRecord[];
  shareRecords: OrderShareRecord[];
}

function normalizeAmountCards(amountInfo: OrderAmountInfo | undefined): Array<{ key: string; label: string; value: string }> {
  const amounts = amountInfo || {};

  return [
    { key: 'original', label: '原价', value: formatOrderMoney(amounts.original_amount) },
    { key: 'discount', label: '优惠', value: formatOrderMoney(amounts.discount_amount) },
    { key: 'payable', label: '应付', value: formatOrderMoney(amounts.payable_amount) },
    { key: 'paid', label: '实付', value: formatOrderMoney(amounts.paid_amount) },
    { key: 'refund', label: '退款', value: formatOrderMoney(amounts.refund_amount) },
  ];
}

export function createMerchantOrderListPageState(filters: MerchantOrderFilterModel = {}): MerchantOrderListPageState {
  return {
    filters: {
      page: 1,
      page_size: 20,
      order_type: null,
      order_status: null,
      store_id: null,
      room_id: null,
      payment_method: null,
      date_from: null,
      date_to: null,
      exception_status: null,
      ...filters,
    },
    columns: ['order_no', 'order_type', 'status', 'store_name', 'room_name', 'payable_amount', 'created_at'],
  };
}

export function adaptMerchantOrderListItem<T extends OrderSummaryResource>(order: T): CompatibleMerchantOrder<T> {
  return attachLegacyMerchantOrderCompat({
    ...order,
    status_text: order.status_text || getOrderStatusText(order.status),
  });
}

export function createMerchantOrderDetailPageState(detail: OrderDetailResource): MerchantOrderDetailPageState {
  const basicInfo = detail.basic_info || {};

  return {
    orderNo: detail.order_no,
    statusText: detail.status_text || getOrderStatusText(detail.status),
    orderTypeText: getOrderTypeText(detail.order_type),
    paymentMethodText: getPaymentMethodText(
      typeof basicInfo.payment_method === 'string' ? basicInfo.payment_method : null,
    ),
    amountCards: normalizeAmountCards(detail.amount_info),
    timeline: convertOrderTimeline(detail.status_timeline),
    renewals: detail.renewal_records || [],
    refunds: detail.refund_records || [],
    events: detail.event_records || [],
    deviceActions: detail.device_actions || [],
    shareVisitors: detail.share_visitors || [],
    shareRecords: detail.share_records || [],
  };
}
