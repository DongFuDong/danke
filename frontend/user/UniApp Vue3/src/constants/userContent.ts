import { USER_APP_ROUTES } from '@/utils/appRoutes';
import type { ContentShortcutCard, MediaEntryCard } from '@/types';

export interface ContentArticleEntry {
  id: string;
  title: string;
  summary: string;
  category: string;
  publishedAt: string;
  badge: string;
}

export interface ContentActivityEntry {
  id: string;
  title: string;
  summary: string;
  scene: string;
  period: string;
  actionText: string;
}

export interface FaqEntry {
  id: string;
  category: string;
  question: string;
  answer: string;
}

export interface ShowcaseVideoEntry {
  id: string;
  title: string;
  summary: string;
  sceneTag: string;
  durationText: string;
}

export interface ValueAddedServiceEntry {
  id: string;
  title: string;
  summary: string;
  actionText: string;
  statusText: string;
}

export const CONTENT_SHORTCUTS: ContentShortcutCard[] = [
  {
    key: 'articles',
    title: '文章公告',
    description: '查看平台通知、活动说明和内容专题。',
    route: USER_APP_ROUTES.contentArticle,
    badge: '内容',
  },
  {
    key: 'activities',
    title: '活动中心',
    description: '查看门店活动、充值福利和品牌专题。',
    route: USER_APP_ROUTES.contentActivity,
    badge: '活动',
  },
  {
    key: 'faq',
    title: '常见问题',
    description: '预约、支付、退款和会员问题集中查看。',
    route: USER_APP_ROUTES.contentFaq,
    badge: '帮助',
  },
  {
    key: 'messages',
    title: '消息中心',
    description: '查看系统通知、服务提醒和订单消息。',
    route: USER_APP_ROUTES.contentMessages,
    badge: '消息',
  },
];

export const MEDIA_ENTRY_CARDS: MediaEntryCard[] = [
  {
    key: 'share-visitors',
    title: '分享访客',
    description: '查看访客分享记录、授权状态和到店结果。',
    route: USER_APP_ROUTES.mediaShareVisitors,
    badge: '分享',
  },
];

export const CONTENT_ARTICLE_ENTRIES: ContentArticleEntry[] = [
  {
    id: 'notice-001',
    title: '预约到店前请先确认门店营业状态',
    summary: '出发前建议先查看门店营业信息、订单状态和到店时间窗口，避免提前到店后无法开始使用。',
    category: '预约提醒',
    publishedAt: '2026-06-12 09:30',
    badge: '公告',
  },
  {
    id: 'notice-002',
    title: '会员卡与优惠券使用说明',
    summary: '会员卡、优惠券和团购券在下单前均可查看适用门店、适用时段与有效期，请以下单页实际提示为准。',
    category: '卡券说明',
    publishedAt: '2026-06-11 14:00',
    badge: '指引',
  },
  {
    id: 'notice-003',
    title: '订单异常时的处理建议',
    summary: '遇到支付失败、到店失败或订单状态未刷新时，可先返回订单页重试，再联系门店或客服协助处理。',
    category: '订单帮助',
    publishedAt: '2026-06-10 18:20',
    badge: '帮助',
  },
];

export const CONTENT_ACTIVITY_ENTRIES: ContentActivityEntry[] = [
  {
    id: 'activity-001',
    title: '会员充值礼遇月',
    summary: '充值中心展示的活动方案以当前门店可售规则为准，到账金额、赠送金额和适用范围会随方案同步更新。',
    scene: '充值活动',
    period: '2026-06-15 - 2026-07-15',
    actionText: '查看充值',
  },
  {
    id: 'activity-002',
    title: '门店预约指引专题',
    summary: '集中查看预约、到店、续时和分享访客等高频操作说明，帮助新用户快速完成第一次下单。',
    scene: '新手活动',
    period: '2026-06-12 - 2026-06-30',
    actionText: '查看说明',
  },
];

export const FAQ_ENTRIES: FaqEntry[] = [
  {
    id: 'faq-001',
    category: '预约',
    question: '为什么有的时间段不能预约？',
    answer: '预约页只展示后端返回的可约时段。若某个时段已被占用、停售或不符合当前房态规则，就不会开放预约。',
  },
  {
    id: 'faq-002',
    category: '支付',
    question: '支付成功后在哪里看订单？',
    answer: '支付成功后会自动跳到订单详情页，也可以从底部“订单”页查看待到店、使用中、已完成和已取消订单。',
  },
  {
    id: 'faq-003',
    category: '卡券',
    question: '卡券、会员卡和余额会一起抵扣吗？',
    answer: '以确认下单页返回的试算结果为准。前端不再自行计算抵扣规则，所有金额和可用资产均以后端试算结果展示。',
  },
];
