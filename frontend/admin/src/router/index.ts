import { createRouter, createWebHistory } from 'vue-router';
import { ElMessage } from 'element-plus';
import { configureAdminApiHooks } from '@/api/http';
import { ADMIN_MENUS } from '@/config/menu';
import { pinia } from '@/stores';
import { useAuthStore } from '@/stores/auth';

const reservationDetailRoutes = [
  {
    path: 'reservations/transfer-records',
    name: 'reservation-transfer-records',
    component: () => import('@/views/reservations/ReservationTransferRecordsView.vue'),
    meta: {
      title: '转单记录',
      description: '查看预约转单记录和失败追踪。',
      requiresAuth: true,
      permission: 'page.order',
    },
  },
  {
    path: 'reservations/:reservationNo',
    name: 'reservation-detail',
    component: () => import('@/views/reservations/ReservationDetailView.vue'),
    meta: {
      title: '预约详情',
      description: '查看预约资料、状态时间线和关联数据流。',
      requiresAuth: true,
      permission: 'page.order',
    },
  },
  {
    path: 'reservations/:reservationNo/cancel',
    name: 'reservation-cancel',
    component: () => import('@/views/reservations/ReservationCancelView.vue'),
    meta: {
      title: '取消预约',
      description: '处理预约取消与退款说明。',
      requiresAuth: true,
      permission: 'action.order.exception',
    },
  },
  {
    path: 'reservations/:reservationNo/refund-status',
    name: 'reservation-refund-status',
    component: () => import('@/views/reservations/ReservationRefundStatusView.vue'),
    meta: {
      title: '退款状态',
      description: '查看退款进度和对账状态。',
      requiresAuth: true,
      permission: ['page.order', 'action.refund.review'],
    },
  },
  {
    path: 'reservations/:reservationNo/reschedule-records',
    name: 'reservation-reschedule-records',
    component: () => import('@/views/reservations/ReservationRescheduleRecordsView.vue'),
    meta: {
      title: '改期记录',
      description: '查看预约改期尝试和确认历史。',
      requiresAuth: true,
      permission: 'page.order',
    },
  },
  {
    path: 'reservations/:reservationNo/device-command-records',
    name: 'reservation-device-command-records',
    component: () => import('@/views/reservations/ReservationDeviceCommandRecordsView.vue'),
    meta: {
      title: '设备指令记录',
      description: '查看开门和续时相关指令链路。',
      requiresAuth: true,
      permission: ['page.order', 'page.device'],
    },
  },
];

const orderDetailRoutes = [
  {
    path: 'orders/:orderNo',
    name: 'order-detail',
    component: () => import('@/views/orders/OrderDetailView.vue'),
    meta: {
      title: '订单详情',
      description: '查看订单基础信息、金额、状态流转、退款和设备动作。',
      requiresAuth: true,
      permission: 'page.order',
    },
  },
];

const franchiseeRoutes = [
  {
    path: 'franchisees/create',
    name: 'franchisee-create',
    component: () => import('@/views/franchisees/FranchiseeFormView.vue'),
    meta: {
      title: '新增加盟商',
      description: '创建加盟商主体、联系人和基础结算归属资料。',
      requiresAuth: true,
      permission: 'action.store.update',
    },
  },
  {
    path: 'franchisees/:franchiseeId',
    name: 'franchisee-detail',
    component: () => import('@/views/franchisees/FranchiseeDetailView.vue'),
    meta: {
      title: '加盟商详情',
      description: '查看加盟商主体资料、门店数量、累计营收和可提现金额。',
      requiresAuth: true,
      permission: 'page.franchisee',
    },
  },
  {
    path: 'franchisees/:franchiseeId/edit',
    name: 'franchisee-edit',
    component: () => import('@/views/franchisees/FranchiseeFormView.vue'),
    meta: {
      title: '编辑加盟商',
      description: '更新加盟商基础资料，为后续门店和财务扩展预留入口。',
      requiresAuth: true,
      permission: 'action.store.update',
    },
  },
];

const userRoutes = [
  {
    path: 'users/:userId',
    name: 'user-detail',
    component: () => import('@/views/users/UserDetailView.vue'),
    meta: {
      title: '用户详情',
      description: '查看用户资料、会员资产、消费轨迹、门店备注和禁用开台规则。',
      requiresAuth: true,
      permission: 'page.user',
    },
  },
];

function resolveMenuComponent(name: string) {
  const componentMap: Record<string, () => Promise<unknown>> = {
    'operations-dashboard': () => import('@/views/dashboard/OperationsDashboardView.vue'),
    'device-logs': () => import('@/views/devices/DeviceLogsView.vue'),
    'device-alert-workbench': () => import('@/views/devices/DeviceAlertWorkbenchView.vue'),
    'device-health-dashboard': () => import('@/views/devices/DeviceHealthDashboardView.vue'),
    'device-link-detail': () => import('@/views/devices/DeviceLinkDetailView.vue'),
    'device-evidence': () => import('@/views/devices/DeviceEvidenceView.vue'),
    'device-ops-audit': () => import('@/views/devices/DeviceOpsAuditView.vue'),
    reservations: () => import('@/views/reservations/ReservationListView.vue'),
    orders: () => import('@/views/orders/OrderListView.vue'),
    franchisees: () => import('@/views/franchisees/FranchiseeListView.vue'),
    stores: () => import('@/views/stores/StoreListView.vue'),
    rooms: () => import('@/views/rooms/RoomListView.vue'),
    devices: () => import('@/views/devices/DeviceAssetListView.vue'),
    finance: () => import('@/views/finance/FinanceCenterView.vue'),
    'finance-pricing': () => import('@/views/finance/PriceConfigView.vue'),
    'payment-troubleshooting': () => import('@/views/finance/PaymentTroubleshootingView.vue'),
    'store-group-buying': () => import('@/views/operations/StoreGroupBuyingView.vue'),
    users: () => import('@/views/users/UserListView.vue'),
    'merchant-collaboration': () => import('@/views/merchant-collaboration/MerchantCollaborationView.vue'),
    'benefit-rules': () => import('@/views/marketing/BenefitRuleCenterView.vue'),
    'third-party-platforms': () => import('@/views/third-party/ThirdPartyPlatformCenterView.vue'),
    content: () => import('@/views/content/ContentCenterView.vue'),
    'data-center': () => import('@/views/data-center/DataCenterView.vue'),
    'system-config': () => import('@/views/system/SystemConfigCenterView.vue'),
    'wechat-notification-logs': () => import('@/views/system/WechatNotificationLogsView.vue'),
    'operation-logs': () => import('@/views/audit/AuditCenterView.vue'),
  };

  return componentMap[name] ?? (() => import('@/views/placeholder/PlaceholderView.vue'));
}

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: {
        title: '登录',
      },
    },
    {
      path: '/',
      component: () => import('@/layouts/AdminLayout.vue'),
      meta: {
        requiresAuth: true,
      },
      children: [
        {
          path: '',
          redirect: {
            name: 'operations-dashboard',
          },
        },
        {
          path: '403',
          name: 'forbidden',
          component: () => import('@/views/state/ForbiddenView.vue'),
          meta: {
            title: '无权限',
            description: '当前账号暂时没有访问权限。',
            requiresAuth: true,
          },
        },
        {
          path: 'api-error',
          name: 'api-error',
          component: () => import('@/views/state/ApiErrorView.vue'),
          meta: {
            title: '接口异常',
            description: '接口请求失败或网络不可用。',
            requiresAuth: true,
          },
        },
        ...franchiseeRoutes,
        ...userRoutes,
        ...reservationDetailRoutes,
        ...orderDetailRoutes,
        ...ADMIN_MENUS.map((item) => ({
          path: item.path.replace(/^\//, ''),
          name: item.name,
          component: resolveMenuComponent(item.name),
          meta: {
            title: item.label,
            description: item.description,
            requiresAuth: true,
            permission: item.permission,
            menuPermission: item.menuPermission,
          },
        })),
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/state/NotFoundView.vue'),
      meta: {
        title: '页面不存在',
      },
    },
  ],
});

configureAdminApiHooks({
  onTokenExpired: () => {
    const authStore = useAuthStore(pinia);
    authStore.logout();
    ElMessage.warning('登录已失效，请重新登录。');
    if (router.currentRoute.value.name !== 'login') {
      void router.replace({
        name: 'login',
        query: {
          redirect: router.currentRoute.value.fullPath,
        },
      });
    }
  },
  onForbidden: (error) => {
    ElMessage.warning(error.message || '当前账号没有访问权限。');
  },
  onNotFound: () => {
    ElMessage.warning('请求的资源不存在或接口路径尚未开放。');
  },
  onServerError: (error) => {
    void router.push({
      name: 'api-error',
      query: {
        message: error.message,
        traceId: error.traceId || '',
      },
    });
  },
  onNetworkError: (error) => {
    ElMessage.error(error.message || '网络不可用，请检查连接后重试。');
  },
});

router.beforeEach((to) => {
  const authStore = useAuthStore(pinia);
  authStore.hydrate();

  if (to.name === 'login' && authStore.isAuthenticated) {
    return {
      name: 'operations-dashboard',
    };
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return {
      name: 'login',
      query: {
        redirect: to.fullPath,
      },
    };
  }

  if (to.name !== 'forbidden' && to.meta.permission && !authStore.hasPermission(to.meta.permission)) {
    return {
      name: 'forbidden',
      query: {
        redirect: to.fullPath,
        permission: Array.isArray(to.meta.permission) ? to.meta.permission.join(',') : to.meta.permission,
      },
    };
  }

  return true;
});

router.afterEach((to) => {
  const title = String(to.meta.title || '管理后台');
  document.title = `${title} - 超级蛋壳管理后台`;
});

export default router;
