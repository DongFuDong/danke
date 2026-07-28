<script setup lang="ts">
import { ArrowLeft, EditPen, Key, RefreshRight, Setting, Shop, Switch } from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminFranchiseeApi from '@/api/franchisees';
import adminMerchantAccountApi from '@/api/merchantAccounts';
import type {
  FranchiseeDetailResponse,
  FranchiseeOperationLogRecord,
  FranchiseeRevenueSharingPayload,
} from '@/api/types/franchisee';
import type {
  MerchantAccountSummary,
  MerchantPermissionCatalogItem,
  MerchantRoleTemplate,
} from '@/api/types/merchantAccount';

type DetailTab = 'basic' | 'stores' | 'accounts' | 'finance' | 'revenue' | 'logs';

const route = useRoute();
const router = useRouter();
const loading = ref(false);
const savingRevenueSharing = ref(false);
const detail = ref<FranchiseeDetailResponse | null>(null);
const activeTab = ref<DetailTab>('basic');
const accountsLoading = ref(false);
const accounts = ref<MerchantAccountSummary[]>([]);
const roles = ref<MerchantRoleTemplate[]>([]);
const permissionCatalog = ref<MerchantPermissionCatalogItem[]>([]);

const franchiseeId = computed(() => Number(route.params.franchiseeId));

const revenueSharingForm = reactive<FranchiseeRevenueSharingPayload>({
  rule_name: '',
  description: '',
  settlement_base_mode: 'channel_paid_only',
  include_principal_balance_flag: false,
  include_gift_balance_flag: false,
  include_third_party_subsidy_flag: false,
  platform_rate: '0.0000',
  franchisee_rate: '0.0000',
  agent_rate: '0.0000',
  withdraw_fee_ratio: '0.0000',
  agent_withdraw_fee_ratio: '0.0000',
  operator_user_id: 1,
  remark: '',
});

const financeCards = computed(() => {
  if (!detail.value) {
    return [];
  }

  return [
    {
      label: '可提现余额',
      value: `¥${detail.value.finance_summary.available_balance}`,
      hint: '当前结算钱包可用余额。',
    },
    {
      label: '冻结金额',
      value: `¥${detail.value.finance_summary.frozen_balance}`,
      hint: '待提现或处理中冻结金额。',
    },
    {
      label: '累计入账',
      value: `¥${detail.value.finance_summary.total_posted_amount}`,
      hint: '加盟商历史累计入账金额。',
    },
    {
      label: '累计提现',
      value: `¥${detail.value.finance_summary.total_withdrawn_amount}`,
      hint: '钱包累计已提现金额。',
    },
  ];
});

function hydrateRevenueSharingForm() {
  if (!detail.value) {
    return;
  }

  const config = detail.value.revenue_sharing;
  revenueSharingForm.rule_name = config.rule_name ?? '';
  revenueSharingForm.description = config.description ?? '';
  revenueSharingForm.settlement_base_mode = config.settlement_base_mode;
  revenueSharingForm.include_principal_balance_flag = config.include_principal_balance_flag;
  revenueSharingForm.include_gift_balance_flag = config.include_gift_balance_flag;
  revenueSharingForm.include_third_party_subsidy_flag = config.include_third_party_subsidy_flag;
  revenueSharingForm.platform_rate = config.platform_rate;
  revenueSharingForm.franchisee_rate = config.franchisee_rate;
  revenueSharingForm.agent_rate = config.agent_rate;
  revenueSharingForm.withdraw_fee_ratio = config.withdraw_fee_ratio;
  revenueSharingForm.agent_withdraw_fee_ratio = config.agent_withdraw_fee_ratio;
  revenueSharingForm.operator_user_id = 1;
  revenueSharingForm.remark = '';
}

async function loadDetail() {
  loading.value = true;

  try {
    detail.value = await adminFranchiseeApi.detail(franchiseeId.value);
    hydrateRevenueSharingForm();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '加盟商详情加载失败');
  } finally {
    loading.value = false;
  }
}

async function loadAccountCenter() {
  accountsLoading.value = true;

  try {
    const [accountResponse, permissionResponse] = await Promise.all([
      adminMerchantAccountApi.list({
        franchisee_id: franchiseeId.value,
        page: 1,
        page_size: 50,
      }),
      adminMerchantAccountApi.permissionCenter(),
    ]);

    accounts.value = accountResponse.items;
    roles.value = permissionResponse.roles;
    permissionCatalog.value = permissionResponse.permission_codes;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '商户账号中心加载失败');
  } finally {
    accountsLoading.value = false;
  }
}

function goBack() {
  void router.push({ name: 'franchisees' });
}

function openEdit() {
  void router.push({ name: 'franchisee-edit', params: { franchiseeId: franchiseeId.value } });
}

function openStoresPage() {
  void router.push({
    name: 'stores',
    query: {
      franchisee_id: String(franchiseeId.value),
    },
  });
}

function formatAction(log: FranchiseeOperationLogRecord): string {
  const actionMap: Record<string, string> = {
    created: '创建分润配置',
    updated: '更新分润配置',
    status_changed: '状态切换',
    status_update: '账号状态更新',
    password_reset: '密码重置',
    role_bind: '角色绑定',
    store_scope_bind: '门店范围绑定',
  };

  return actionMap[log.action] || log.action;
}

function formatSnapshot(snapshot: Record<string, unknown> | null | undefined): string {
  if (!snapshot) {
    return '-';
  }

  return Object.entries(snapshot)
    .filter(([, value]) => value !== null && value !== undefined && value !== '')
    .map(([key, value]) => `${key}: ${String(value)}`)
    .join('\n');
}

async function toggleStatus() {
  if (!detail.value) {
    return;
  }

  const nextStatus = detail.value.status === 'active' ? 'frozen' : 'active';
  const actionText = nextStatus === 'active' ? '启用' : '停用';

  try {
    await ElMessageBox.confirm(`确认${actionText}加盟商“${detail.value.name}”吗？该操作会同步写入操作日志。`, `${actionText}加盟商`, {
      type: nextStatus === 'active' ? 'success' : 'warning',
    });

    await adminFranchiseeApi.changeStatus(franchiseeId.value, {
      status: nextStatus,
      reason: `admin ${actionText} from franchisee detail`,
      operator_id: 1,
    });

    ElMessage.success(`${actionText}成功`);
    await loadDetail();
  } catch (error) {
    if (error === 'cancel') {
      return;
    }

    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  }
}

async function toggleAccount(account: MerchantAccountSummary) {
  const nextStatus = account.status === 'active' ? 'disabled' : 'active';
  const actionText = nextStatus === 'active' ? '启用' : '停用';

  try {
    await ElMessageBox.confirm(`确认${actionText}账号“${account.display_name}”吗？`, `${actionText}商户账号`, {
      type: nextStatus === 'active' ? 'success' : 'warning',
    });

    await adminMerchantAccountApi.changeStatus(account.id, {
      status: nextStatus,
      reason: `admin ${actionText} from franchisee detail`,
      operator_user_id: 1,
    });

    ElMessage.success(`${actionText}成功`);
    await loadAccountCenter();
  } catch (error) {
    if (error === 'cancel') {
      return;
    }

    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  }
}

async function resetAccountPassword(account: MerchantAccountSummary) {
  try {
    const result = await ElMessageBox.prompt(`为账号“${account.display_name}”设置新密码`, '重置密码', {
      confirmButtonText: '确认重置',
      cancelButtonText: '取消',
      inputType: 'password',
      inputPlaceholder: '请输入不少于 6 位的新密码',
      inputPattern: /^.{6,64}$/,
      inputErrorMessage: '新密码至少需要 6 位。',
    });

    await adminMerchantAccountApi.resetPassword(account.id, {
      password: result.value,
      operator_user_id: 1,
    });

    ElMessage.success('密码已重置');
    await loadAccountCenter();
  } catch (error) {
    if (error === 'cancel' || error === 'close') {
      return;
    }

    ElMessage.error(error instanceof Error ? error.message : '密码重置失败');
  }
}

async function bindDefaultRole(account: MerchantAccountSummary) {
  const role = roles.value[0];
  if (!role) {
    ElMessage.warning('暂无可绑定的角色模板。');
    return;
  }

  try {
    await adminMerchantAccountApi.bindRoles(account.id, {
      role_ids: [role.id],
      franchisee_id: franchiseeId.value,
      store_id: account.default_store_id ?? null,
      operator_user_id: 1,
    });

    ElMessage.success(`已绑定角色：${role.role_name}`);
    await loadAccountCenter();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '角色绑定失败');
  }
}

async function bindDefaultStoreScope(account: MerchantAccountSummary) {
  try {
    await adminMerchantAccountApi.bindStoreScope(account.id, {
      scope_mode: account.default_store_id ? 'single_store' : 'all_franchisee_stores',
      franchisee_id: franchiseeId.value,
      store_id: account.default_store_id ?? null,
      store_ids: account.default_store_id ? [account.default_store_id] : [],
      operator_user_id: 1,
    });

    ElMessage.success('门店范围已绑定');
    await loadAccountCenter();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店范围绑定失败');
  }
}

async function saveRevenueSharing() {
  savingRevenueSharing.value = true;

  try {
    const response = await adminFranchiseeApi.updateRevenueSharing(franchiseeId.value, revenueSharingForm);

    if (detail.value) {
      detail.value.revenue_sharing = response.config;
      detail.value.operation_logs = await adminFranchiseeApi.getOperationLogs(franchiseeId.value);
    }

    hydrateRevenueSharingForm();
    ElMessage.success('分润配置已更新');
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '分润配置保存失败');
  } finally {
    savingRevenueSharing.value = false;
  }
}

watch(
  () => detail.value?.revenue_sharing,
  () => {
    hydrateRevenueSharingForm();
  },
);

watch(activeTab, (tab) => {
  if (tab === 'accounts' && accounts.value.length === 0 && !accountsLoading.value) {
    void loadAccountCenter();
  }
});

onMounted(() => {
  void loadDetail();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>加盟商详情</h2>
          <p>在一个详情页查看主体资料、合同状态、合作状态、门店资源、商户账号、角色模板、分润配置和操作记录。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="ArrowLeft" @click="goBack">返回列表</el-button>
          <el-button :icon="RefreshRight" @click="loadDetail">刷新</el-button>
          <el-button type="primary" :icon="EditPen" @click="openEdit">编辑</el-button>
          <el-button v-if="detail" :type="detail.status === 'active' ? 'warning' : 'success'" :icon="Switch" @click="toggleStatus">
            {{ detail.status === 'active' ? '停用' : '启用' }}
          </el-button>
        </div>
      </div>

      <el-skeleton :loading="loading && !detail" animated :rows="8">
        <template #default>
          <div v-if="detail" class="detail-grid">
            <div class="metric-grid detail-overview-grid">
              <article class="metric-card">
                <span class="metric-card__label">门店数量</span>
                <strong class="metric-card__value">{{ detail.metrics.store_count }}</strong>
                <span class="metric-card__hint">可从门店视图继续下钻查看名单。</span>
              </article>
              <article class="metric-card">
                <span class="metric-card__label">累计营收</span>
                <strong class="metric-card__value">¥{{ detail.metrics.cumulative_revenue }}</strong>
                <span class="metric-card__hint">当前取自加盟商结算钱包累计入账。</span>
              </article>
              <article class="metric-card">
                <span class="metric-card__label">可提现金额</span>
                <strong class="metric-card__value">¥{{ detail.metrics.withdrawable_amount }}</strong>
                <span class="metric-card__hint">当前取自结算钱包可用余额。</span>
              </article>
              <article class="metric-card">
                <span class="metric-card__label">合作状态</span>
                <strong class="metric-card__value detail-status-text">{{ detail.status_text }}</strong>
                <span class="metric-card__hint">状态变更会进入操作日志。</span>
              </article>
            </div>

            <div class="content-panel detail-tab-panel">
              <el-tabs v-model="activeTab" class="detail-tabs">
                <el-tab-pane label="基础资料" name="basic">
                  <div class="detail-list">
                    <div><span>加盟商名称</span><strong>{{ detail.basic_info.name }}</strong></div>
                    <div><span>合作状态</span><strong>{{ detail.basic_info.status_text }}</strong></div>
                    <div><span>旧系统主体 ID</span><strong>{{ detail.basic_info.legacy_com_id || '-' }}</strong></div>
                    <div><span>上级加盟商</span><strong>{{ detail.basic_info.parent_name || '-' }}</strong></div>
                    <div><span>联系人</span><strong>{{ detail.basic_info.contact_name || '-' }}</strong></div>
                    <div><span>手机号</span><strong>{{ detail.basic_info.contact_mobile || '-' }}</strong></div>
                    <div><span>结算主体</span><strong>{{ detail.basic_info.settlement_subject_name || '-' }}</strong></div>
                    <div><span>创建时间</span><strong>{{ detail.basic_info.created_at || '-' }}</strong></div>
                    <div class="detail-list--full"><span>备注</span><strong>{{ detail.basic_info.remarks || '-' }}</strong></div>
                  </div>

                  <div class="detail-contract">
                    <h3>当前合同</h3>
                    <div v-if="detail.current_contract" class="detail-list">
                      <div><span>合同编号</span><strong>{{ detail.current_contract.contract_no }}</strong></div>
                      <div><span>合同状态</span><strong>{{ detail.current_contract.status }}</strong></div>
                      <div><span>签约时间</span><strong>{{ detail.current_contract.signed_at || '-' }}</strong></div>
                      <div><span>生效时间</span><strong>{{ detail.current_contract.effective_at || '-' }}</strong></div>
                      <div><span>到期时间</span><strong>{{ detail.current_contract.expired_at || '-' }}</strong></div>
                    </div>
                    <el-empty v-else description="当前还没有合同摘要" />
                  </div>
                </el-tab-pane>

                <el-tab-pane label="门店视图" name="stores">
                  <div class="tab-toolbar">
                    <div>
                      <h3>旗下门店</h3>
                      <p>聚合当前加盟商下的门店基础信息，可跳到门店菜单继续查看。</p>
                    </div>
                    <el-button type="primary" :icon="Shop" @click="openStoresPage">查看门店列表</el-button>
                  </div>

                  <el-table :data="detail.stores" border stripe>
                    <el-table-column prop="name" label="门店名称" min-width="180" />
                    <el-table-column prop="code" label="门店编码" min-width="150">
                      <template #default="{ row }">{{ row.code || '-' }}</template>
                    </el-table-column>
                    <el-table-column prop="status" label="档案状态" min-width="120" />
                    <el-table-column prop="open_status" label="营业状态" min-width="120" />
                    <el-table-column prop="primary_business_type" label="主营类型" min-width="120" />
                    <el-table-column prop="contact_name" label="联系人" min-width="120">
                      <template #default="{ row }">{{ row.contact_name || '-' }}</template>
                    </el-table-column>
                    <el-table-column prop="contact_mobile" label="联系电话" min-width="140">
                      <template #default="{ row }">{{ row.contact_mobile || '-' }}</template>
                    </el-table-column>
                  </el-table>
                </el-tab-pane>

                <el-tab-pane label="商户账号" name="accounts">
                  <div class="tab-toolbar">
                    <div>
                      <h3>商户账号中心</h3>
                      <p>账号、角色模板和门店范围在这里统一查看和配置，登录日志与权限日志可追溯到账号主体。</p>
                    </div>
                    <el-button :icon="RefreshRight" :loading="accountsLoading" @click="loadAccountCenter">刷新账号</el-button>
                  </div>

                  <div class="account-role-grid">
                    <article class="account-role-card">
                      <span>角色模板</span>
                      <strong>{{ roles.length }}</strong>
                      <p>首个模板可用于快速绑定，后续可扩展独立角色配置页。</p>
                    </article>
                    <article class="account-role-card">
                      <span>权限码</span>
                      <strong>{{ permissionCatalog.length }}</strong>
                      <p>权限来源于 merchant_permissions 与 PermissionCode 枚举兜底。</p>
                    </article>
                  </div>

                  <el-table :data="accounts" border stripe v-loading="accountsLoading">
                    <el-table-column prop="display_name" label="账号名称" min-width="150" />
                    <el-table-column prop="mobile" label="手机号" min-width="130">
                      <template #default="{ row }">{{ row.mobile || '-' }}</template>
                    </el-table-column>
                    <el-table-column prop="status_text" label="状态" min-width="100">
                      <template #default="{ row }">
                        <el-tag :type="row.status === 'active' ? 'success' : row.status === 'disabled' ? 'warning' : 'info'">
                          {{ row.status_text }}
                        </el-tag>
                      </template>
                    </el-table-column>
                    <el-table-column prop="role_summary" label="角色" min-width="180" />
                    <el-table-column prop="store_scope_summary" label="门店范围" min-width="180" />
                    <el-table-column prop="default_store_name" label="默认门店" min-width="160">
                      <template #default="{ row }">{{ row.default_store_name || '-' }}</template>
                    </el-table-column>
                    <el-table-column prop="last_login_at" label="最近登录" min-width="170">
                      <template #default="{ row }">{{ row.last_login_at || '-' }}</template>
                    </el-table-column>
                    <el-table-column label="操作" min-width="310">
                      <template #default="{ row }">
                        <div class="franchisee-table-actions">
                          <el-button text :type="row.status === 'active' ? 'warning' : 'success'" :icon="Switch" @click="toggleAccount(row)">
                            {{ row.status === 'active' ? '停用' : '启用' }}
                          </el-button>
                          <el-button text type="primary" :icon="Key" @click="resetAccountPassword(row)">重置密码</el-button>
                          <el-button text type="primary" @click="bindDefaultRole(row)">绑定角色</el-button>
                          <el-button text type="primary" @click="bindDefaultStoreScope(row)">绑定门店范围</el-button>
                        </div>
                      </template>
                    </el-table-column>
                  </el-table>
                </el-tab-pane>

                <el-tab-pane label="财务摘要" name="finance">
                  <div class="metric-grid detail-finance-grid">
                    <article v-for="card in financeCards" :key="card.label" class="metric-card">
                      <span class="metric-card__label">{{ card.label }}</span>
                      <strong class="metric-card__value">{{ card.value }}</strong>
                      <span class="metric-card__hint">{{ card.hint }}</span>
                    </article>
                  </div>

                  <div class="detail-list finance-detail-list">
                    <div><span>钱包数量</span><strong>{{ detail.finance_summary.wallet_count }}</strong></div>
                    <div><span>期初余额</span><strong>¥{{ detail.finance_summary.opening_balance }}</strong></div>
                    <div><span>提现申请数</span><strong>{{ detail.finance_summary.withdraw_request_count }}</strong></div>
                    <div><span>待审核提现笔数</span><strong>{{ detail.finance_summary.pending_review_count }}</strong></div>
                    <div><span>待审核提现金额</span><strong>¥{{ detail.finance_summary.pending_review_amount }}</strong></div>
                    <div><span>已审核待出款金额</span><strong>¥{{ detail.finance_summary.approved_amount }}</strong></div>
                    <div><span>已出款金额</span><strong>¥{{ detail.finance_summary.paid_amount }}</strong></div>
                  </div>
                </el-tab-pane>

                <el-tab-pane label="分润配置" name="revenue">
                  <div class="tab-toolbar">
                    <div>
                      <h3>分润配置</h3>
                      <p>配置落在结算模块的规则与版本表中，这里提供加盟商详情页的查看和修改入口。</p>
                    </div>
                    <el-tag :type="detail.revenue_sharing.exists ? 'success' : 'info'">
                      {{ detail.revenue_sharing.exists ? '已生效' : '未创建' }}
                    </el-tag>
                  </div>

                  <el-form label-width="180px" class="revenue-sharing-form">
                    <el-form-item label="规则名称"><el-input v-model="revenueSharingForm.rule_name" maxlength="128" /></el-form-item>
                    <el-form-item label="结算基准">
                      <el-select v-model="revenueSharingForm.settlement_base_mode" style="width: 240px">
                        <el-option label="仅渠道实收" value="channel_paid_only" />
                        <el-option label="总收入口径" value="gross_income" />
                        <el-option label="净收入口径" value="net_income" />
                      </el-select>
                    </el-form-item>
                    <el-form-item label="平台分润比例"><el-input v-model="revenueSharingForm.platform_rate" /></el-form-item>
                    <el-form-item label="加盟商分润比例"><el-input v-model="revenueSharingForm.franchisee_rate" /></el-form-item>
                    <el-form-item label="代理分润比例"><el-input v-model="revenueSharingForm.agent_rate" /></el-form-item>
                    <el-form-item label="加盟商提现费率"><el-input v-model="revenueSharingForm.withdraw_fee_ratio" /></el-form-item>
                    <el-form-item label="代理提现费率"><el-input v-model="revenueSharingForm.agent_withdraw_fee_ratio" /></el-form-item>
                    <el-form-item label="计入本金余额"><el-switch v-model="revenueSharingForm.include_principal_balance_flag" /></el-form-item>
                    <el-form-item label="计入赠送余额"><el-switch v-model="revenueSharingForm.include_gift_balance_flag" /></el-form-item>
                    <el-form-item label="计入第三方补贴"><el-switch v-model="revenueSharingForm.include_third_party_subsidy_flag" /></el-form-item>
                    <el-form-item label="配置说明">
                      <el-input v-model="revenueSharingForm.description" type="textarea" :rows="3" maxlength="1000" show-word-limit />
                    </el-form-item>
                    <el-form-item label="操作备注">
                      <el-input v-model="revenueSharingForm.remark" maxlength="255" placeholder="这次调整的原因或说明" />
                    </el-form-item>
                    <el-form-item>
                      <el-button type="primary" :icon="Setting" :loading="savingRevenueSharing" @click="saveRevenueSharing">
                        保存分润配置
                      </el-button>
                    </el-form-item>
                  </el-form>

                  <div class="detail-list finance-detail-list">
                    <div><span>当前版本</span><strong>{{ detail.revenue_sharing.version_tag || '-' }}</strong></div>
                    <div><span>最近更新时间</span><strong>{{ detail.revenue_sharing.updated_at || '-' }}</strong></div>
                  </div>
                </el-tab-pane>

                <el-tab-pane label="操作日志" name="logs">
                  <el-table :data="detail.operation_logs" border stripe>
                    <el-table-column prop="occurred_at" label="时间" min-width="180" />
                    <el-table-column prop="source" label="来源" min-width="120" />
                    <el-table-column label="动作" min-width="140">
                      <template #default="{ row }">{{ formatAction(row) }}</template>
                    </el-table-column>
                    <el-table-column prop="operator_user_id" label="操作人" min-width="100">
                      <template #default="{ row }">{{ row.operator_user_id || '-' }}</template>
                    </el-table-column>
                    <el-table-column label="修改前" min-width="240">
                      <template #default="{ row }">
                        <pre class="snapshot-block">{{ formatSnapshot(row.before_snapshot as Record<string, unknown> | null) }}</pre>
                      </template>
                    </el-table-column>
                    <el-table-column label="修改后" min-width="240">
                      <template #default="{ row }">
                        <pre class="snapshot-block">{{ formatSnapshot(row.after_snapshot as Record<string, unknown> | null) }}</pre>
                      </template>
                    </el-table-column>
                    <el-table-column prop="remark" label="备注" min-width="180">
                      <template #default="{ row }">{{ row.remark || '-' }}</template>
                    </el-table-column>
                  </el-table>
                </el-tab-pane>
              </el-tabs>
            </div>
          </div>
        </template>
      </el-skeleton>
    </section>
  </div>
</template>

<style scoped>
.detail-grid {
  display: grid;
  gap: 16px;
}

.detail-overview-grid,
.detail-finance-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.detail-status-text {
  font-size: 20px;
}

.detail-tab-panel {
  min-height: auto;
  gap: 16px;
}

.detail-tabs :deep(.el-tabs__content) {
  padding-top: 8px;
}

.detail-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 18px;
}

.detail-list div {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.detail-list span {
  color: #64748b;
  font-size: 13px;
}

.detail-list strong {
  color: #0f172a;
  font-size: 15px;
  line-height: 1.6;
}

.detail-list--full {
  grid-column: 1 / -1;
}

.detail-contract {
  display: grid;
  gap: 14px;
  margin-top: 20px;
}

.tab-toolbar {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.tab-toolbar h3 {
  margin: 0 0 6px;
}

.tab-toolbar p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

.account-role-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.account-role-card {
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.account-role-card span,
.account-role-card p {
  color: #64748b;
  font-size: 13px;
}

.account-role-card strong {
  display: block;
  margin: 8px 0;
  color: #0f172a;
  font-size: 28px;
}

.franchisee-table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.finance-detail-list {
  margin-top: 20px;
}

.revenue-sharing-form {
  max-width: 760px;
}

.snapshot-block {
  margin: 0;
  white-space: pre-wrap;
  font-family: inherit;
  line-height: 1.5;
  color: #334155;
}

@media (max-width: 1100px) {
  .detail-overview-grid,
  .detail-finance-grid,
  .detail-list,
  .account-role-grid {
    grid-template-columns: 1fr;
  }

  .tab-toolbar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
