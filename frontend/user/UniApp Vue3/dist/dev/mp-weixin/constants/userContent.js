"use strict";
const utils_appRoutes = require("../utils/appRoutes.js");
const CONTENT_SHORTCUTS = [
  {
    key: "articles",
    title: "文章公告",
    description: "查看平台通知、活动说明和内容专题。",
    route: utils_appRoutes.USER_APP_ROUTES.contentArticle,
    badge: "内容"
  },
  {
    key: "activities",
    title: "活动中心",
    description: "查看门店活动、充值福利和品牌专题。",
    route: utils_appRoutes.USER_APP_ROUTES.contentActivity,
    badge: "活动"
  },
  {
    key: "faq",
    title: "常见问题",
    description: "预约、支付、退款和会员问题集中查看。",
    route: utils_appRoutes.USER_APP_ROUTES.contentFaq,
    badge: "帮助"
  },
  {
    key: "messages",
    title: "消息中心",
    description: "查看系统通知、服务提醒和订单消息。",
    route: utils_appRoutes.USER_APP_ROUTES.contentMessages,
    badge: "消息"
  }
];
const MEDIA_ENTRY_CARDS = [
  {
    key: "share-visitors",
    title: "分享访客",
    description: "查看访客分享记录、授权状态和到店结果。",
    route: utils_appRoutes.USER_APP_ROUTES.mediaShareVisitors,
    badge: "分享"
  }
];
exports.CONTENT_SHORTCUTS = CONTENT_SHORTCUTS;
exports.MEDIA_ENTRY_CARDS = MEDIA_ENTRY_CARDS;
