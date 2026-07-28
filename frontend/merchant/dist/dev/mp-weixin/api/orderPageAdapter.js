"use strict";
const api_orderDisplay = require("./orderDisplay.js");
function normalizeAmountCards(amountInfo) {
  const amounts = amountInfo || {};
  return [
    { key: "original", label: "原价", value: api_orderDisplay.formatOrderMoney(amounts.original_amount) },
    { key: "discount", label: "优惠", value: api_orderDisplay.formatOrderMoney(amounts.discount_amount) },
    { key: "payable", label: "应付", value: api_orderDisplay.formatOrderMoney(amounts.payable_amount) },
    { key: "paid", label: "实付", value: api_orderDisplay.formatOrderMoney(amounts.paid_amount) },
    { key: "refund", label: "退款", value: api_orderDisplay.formatOrderMoney(amounts.refund_amount) }
  ];
}
function createMerchantOrderListPageState(filters = {}) {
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
      ...filters
    },
    columns: ["order_no", "order_type", "status", "store_name", "room_name", "payable_amount", "created_at"]
  };
}
function createMerchantOrderDetailPageState(detail) {
  const basicInfo = detail.basic_info || {};
  return {
    orderNo: detail.order_no,
    statusText: detail.status_text || api_orderDisplay.getOrderStatusText(detail.status),
    orderTypeText: api_orderDisplay.getOrderTypeText(detail.order_type),
    paymentMethodText: api_orderDisplay.getPaymentMethodText(
      typeof basicInfo.payment_method === "string" ? basicInfo.payment_method : null
    ),
    amountCards: normalizeAmountCards(detail.amount_info),
    timeline: api_orderDisplay.convertOrderTimeline(detail.status_timeline),
    renewals: detail.renewal_records || [],
    refunds: detail.refund_records || [],
    events: detail.event_records || [],
    deviceActions: detail.device_actions || [],
    shareVisitors: detail.share_visitors || [],
    shareRecords: detail.share_records || []
  };
}
exports.createMerchantOrderDetailPageState = createMerchantOrderDetailPageState;
exports.createMerchantOrderListPageState = createMerchantOrderListPageState;
