<script setup lang="ts">
import { Delete, EditPen, Key, Plus, RefreshRight, Search, Switch } from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminAccountApi from '@/api/adminAccounts';
import adminFranchiseeApi from '@/api/franchisees';
import adminMerchantAccountApi from '@/api/merchantAccounts';
import adminStoreApi from '@/api/stores';
import { useAuthStore } from '@/stores/auth';
import type { AdminAccountSummary, AdminAccountUpsertPayload } from '@/api/types/adminAccount';
import type { FranchiseeSummary } from '@/api/types/franchisee';
import type {
  MerchantAccountSummary,
  MerchantAccountUpsertPayload,
  MerchantRoleTemplate,
} from '@/api/types/merchantAccount';
import type { StoreSummary } from '@/api/types/store';

type TabKey = 'platform' | 'merchant';
type AccountDialogMode = 'create' | 'edit';
type MerchantStatus = 'active' | 'disabled' | 'draft';
type AccountTypeHint = 'agent_admin' | 'store_manager' | 'staff' | 'cleaner';
type PlatformRoleCode =
  | 'platform_admin'
  | 'platform_operator'
  | 'platform_customer_service'
  | 'platform_finance'
  | 'device_operator'
  | 'data_analyst';

const authStore = useAuthStore();

const loading = ref(false);
const storesLoading = ref(false);
const franchiseesLoading = ref(false);
const accountsLoading = ref(false);
const platformAccountsLoading = ref(false);
const dialogSaving = ref(false);
const platformDialogSaving = ref(false);
const activeTab = ref<TabKey>('merchant');
const dialogVisible = ref(false);
const platformDialogVisible = ref(false);
const dialogMode = ref<AccountDialogMode>('create');
const platformDialogMode = ref<AccountDialogMode>('create');
const editingAccountId = ref<number | null>(null);
const editingPlatformAccountId = ref<number | null>(null);

const stores = ref<StoreSummary[]>([]);
const franchisees = ref<FranchiseeSummary[]>([]);
const accounts = ref<MerchantAccountSummary[]>([]);
const platformAccounts = ref<AdminAccountSummary[]>([]);
const roles = ref<MerchantRoleTemplate[]>([]);

const filters = reactive({
  keyword: '',
  status: '',
  store_id: '',
});

const accountForm = reactive({
  display_name: '',
  account: '',
  password: '',
  mobile: '',
  status: 'active' as MerchantStatus,
  default_franchisee_id: null as number | null,
  default_store_id: null as number | null,
  account_type_hint: 'store_manager' as AccountTypeHint,
  role_ids: [] as number[],
  store_scope_store_ids: [] as number[],
});

const platformForm = reactive({
  display_name: '',
  username: '',
  password: '',
  status: 'active' as MerchantStatus,
  role_code: 'platform_admin' as PlatformRoleCode,
});

const roleOptions = computed(() =>
  roles.value
    .filter((item) => item.status === 'active')
    .map((item) => ({
      label: item.role_name,
      value: item.id,
      role_code: item.role_code,
    })),
);

const platformRoleOptions: Array<{ label: string; value: PlatformRoleCode }> = [
  { label: '后台管理员', value: 'platform_admin' },
  { label: '平台运营', value: 'platform_operator' },
  { label: '平台客服', value: 'platform_customer_service' },
  { label: '平台财务', value: 'platform_finance' },
  { label: '设备运维', value: 'device_operator' },
  { label: '数据分析', value: 'data_analyst' },
];

const accountSummaryCards = computed(() => [
  {
    label: '平台账号',
    value: platformAccounts.value.length,
    hint: '当前后台管理员账号数量',
  },
  {
    label: '门店账号',
    value: accounts.value.length,
    hint: '店主、店长、员工、保洁统一账号数量',
  },
  {
    label: '启用中',
    value:
      platformAccounts.value.filter((item) => item.status === 'active').length +
      accounts.value.filter((item) => item.status === 'active').length,
    hint: '当前可正常登录使用的账号数量',
  },
  {
    label: '保洁账号',
    value: accounts.value.filter((item) => hasRole(item, 'cleaner')).length,
    hint: '已绑定保洁角色的账号数量',
  },
]);

async function loadStores() {
  storesLoading.value = true;
  try {
    const response = await adminStoreApi.list({ page: 1, page_size: 500 });
    stores.value = response.items;
  } catch {
    stores.value = [];
  } finally {
    storesLoading.value = false;
  }
}

async function loadFranchisees() {
  franchiseesLoading.value = true;
  try {
    const response = await adminFranchiseeApi.list({ page: 1, page_size: 200 });
    franchisees.value = response.items;
  } catch {
    franchisees.value = [];
  } finally {
    franchiseesLoading.value = false;
  }
}

async function loadMerchantAccounts() {
  accountsLoading.value = true;
  try {
    const [accountResponse, permissionResponse] = await Promise.all([
      adminMerchantAccountApi.list({
        keyword: filters.keyword || undefined,
        status: filters.status || undefined,
        store_id: filters.store_id || undefined,
        page: 1,
        page_size: 200,
      }),
      adminMerchantAccountApi.permissionCenter(),
    ]);

    accounts.value = accountResponse.items;
    roles.value = permissionResponse.roles;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店账号数据加载失败');
  } finally {
    accountsLoading.value = false;
  }
}

async function loadPlatformAccounts() {
  platformAccountsLoading.value = true;
  try {
    const response = await adminAccountApi.list({
      keyword: filters.keyword || undefined,
      status: filters.status || undefined,
      page: 1,
      page_size: 200,
    });
    platformAccounts.value = response.items;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '平台账号数据加载失败');
  } finally {
    platformAccountsLoading.value = false;
  }
}

async function loadPageData() {
  loading.value = true;
  try {
    await Promise.all([loadStores(), loadFranchisees(), loadMerchantAccounts(), loadPlatformAccounts()]);
  } finally {
    loading.value = false;
  }
}

function loadCurrentTab() {
  if (activeTab.value === 'platform') {
    void loadPlatformAccounts();
    return;
  }

  void loadMerchantAccounts();
}

function resetFilters() {
  filters.keyword = '';
  filters.status = '';
  filters.store_id = '';
  loadCurrentTab();
}

function roleTagType(roleCode: string): '' | 'success' | 'warning' | 'info' {
  if (roleCode === 'cleaner') return 'warning';
  if (roleCode === 'store_manager') return 'success';
  if (roleCode === 'agent_admin') return 'info';
  return '';
}

function hasRole(account: MerchantAccountSummary, roleCode: string): boolean {
  return account.roles.some((item) => item.role_code === roleCode && item.status === 'active');
}

function inferAccountType(account: MerchantAccountSummary): string {
  if (hasRole(account, 'agent_admin')) return '店主';
  if (hasRole(account, 'store_manager')) return '店长';
  if (hasRole(account, 'cleaner')) return '保洁';
  if (hasRole(account, 'staff')) return '员工';
  return account.account_type_hint || '门店账号';
}

function formatRoles(account: MerchantAccountSummary): Array<{ label: string; role_code: string }> {
  const activeRoles = account.roles.filter((item) => item.status === 'active');
  if (activeRoles.length > 0) {
    return activeRoles.map((item) => ({ label: item.role_name, role_code: item.role_code }));
  }

  return [{ label: inferAccountType(account), role_code: account.account_type_hint || '' }];
}

function formatStoreScope(account: MerchantAccountSummary): string {
  if (account.default_store_name) {
    return account.default_store_name;
  }

  const labels = account.store_scopes
    .filter((item) => item.status === 'active')
    .flatMap((item) => {
      if (item.store_name) {
        return [item.store_name];
      }

      if (item.store_ids_snapshot.length > 0) {
        return item.store_ids_snapshot
          .map((storeId) => stores.value.find((store) => store.id === storeId)?.name || '')
          .filter(Boolean);
      }

      return item.scope_mode_text ? [item.scope_mode_text] : [];
    });

  return labels.length > 0 ? Array.from(new Set(labels)).join('、') : '-';
}

function normalizeAccountTypeHint(value?: string | null): AccountTypeHint {
  if (value === 'agent_admin' || value === 'store_manager' || value === 'staff' || value === 'cleaner') {
    return value;
  }

  return 'store_manager';
}

function normalizeMerchantStatus(value?: string | null): MerchantStatus {
  if (value === 'active' || value === 'disabled' || value === 'draft') {
    return value;
  }

  return 'active';
}

function resetAccountForm() {
  accountForm.display_name = '';
  accountForm.account = '';
  accountForm.password = '';
  accountForm.mobile = '';
  accountForm.status = 'active';
  accountForm.default_franchisee_id = null;
  accountForm.default_store_id = null;
  accountForm.account_type_hint = 'store_manager';
  accountForm.role_ids = [];
  accountForm.store_scope_store_ids = [];
}

function resetPlatformForm() {
  platformForm.display_name = '';
  platformForm.username = '';
  platformForm.password = '';
  platformForm.status = 'active';
  platformForm.role_code = 'platform_admin';
}

function openCreateDialog() {
  dialogMode.value = 'create';
  editingAccountId.value = null;
  resetAccountForm();
  dialogVisible.value = true;
}

function openCreatePlatformDialog() {
  platformDialogMode.value = 'create';
  editingPlatformAccountId.value = null;
  resetPlatformForm();
  platformDialogVisible.value = true;
}

function openEditDialog(account: MerchantAccountSummary) {
  dialogMode.value = 'edit';
  editingAccountId.value = account.id;
  accountForm.display_name = account.display_name;
  accountForm.account =
    account.account || account.identities.find((item) => item.identity_type === 'account')?.identifier || '';
  accountForm.password = '';
  accountForm.mobile = account.mobile || '';
  accountForm.status = normalizeMerchantStatus(account.status);
  accountForm.default_franchisee_id = account.default_franchisee_id ?? null;
  accountForm.default_store_id = account.default_store_id ?? null;
  accountForm.account_type_hint = normalizeAccountTypeHint(account.account_type_hint);
  accountForm.role_ids = account.roles.filter((item) => item.status === 'active').map((item) => item.role_id);
  accountForm.store_scope_store_ids =
    account.store_scopes.find((item) => item.status === 'active')?.store_ids_snapshot ??
    (account.default_store_id ? [account.default_store_id] : []);
  dialogVisible.value = true;
}

function openEditPlatformDialog(account: AdminAccountSummary) {
  platformDialogMode.value = 'edit';
  editingPlatformAccountId.value = account.id;
  platformForm.display_name = account.display_name;
  platformForm.username = account.username;
  platformForm.password = '';
  platformForm.status = normalizeMerchantStatus(account.status);
  platformForm.role_code = (account.role_code as PlatformRoleCode) || 'platform_admin';
  platformDialogVisible.value = true;
}

function buildAccountPayload(): MerchantAccountUpsertPayload {
  return {
    display_name: accountForm.display_name.trim(),
    account: accountForm.account.trim() || undefined,
    password: dialogMode.value === 'create' ? accountForm.password.trim() : undefined,
    mobile: accountForm.mobile.trim() || null,
    status: accountForm.status,
    default_franchisee_id: accountForm.default_franchisee_id,
    default_store_id: accountForm.default_store_id,
    account_type_hint: accountForm.account_type_hint,
    role_ids: accountForm.role_ids,
    store_scope_store_ids: accountForm.store_scope_store_ids,
    operator_user_id: authStore.user?.id || 1,
  };
}

function buildPlatformPayload(): AdminAccountUpsertPayload {
  return {
    display_name: platformForm.display_name.trim(),
    username: platformForm.username.trim(),
    password: platformDialogMode.value === 'create' ? platformForm.password.trim() : undefined,
    status: platformForm.status,
    role_code: platformForm.role_code,
  };
}

async function saveAccount() {
  if (!accountForm.display_name.trim()) {
    ElMessage.warning('请先填写账号名称');
    return;
  }

  if (!accountForm.account.trim()) {
    ElMessage.warning('请先填写登录账号');
    return;
  }

  if (dialogMode.value === 'create' && accountForm.password.trim().length < 6) {
    ElMessage.warning('新建账号时密码至少需要 6 位');
    return;
  }

  dialogSaving.value = true;
  try {
    const payload = buildAccountPayload();
    if (dialogMode.value === 'create') {
      await adminMerchantAccountApi.create(payload);
      ElMessage.success('门店账号已创建');
    } else if (editingAccountId.value !== null) {
      await adminMerchantAccountApi.update(editingAccountId.value, payload);
      ElMessage.success('门店账号已更新');
    }

    dialogVisible.value = false;
    await loadMerchantAccounts();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店账号保存失败');
  } finally {
    dialogSaving.value = false;
  }
}

async function savePlatformAccount() {
  if (!platformForm.display_name.trim()) {
    ElMessage.warning('请先填写账号名称');
    return;
  }

  if (!platformForm.username.trim()) {
    ElMessage.warning('请先填写登录账号');
    return;
  }

  if (platformDialogMode.value === 'create' && platformForm.password.trim().length < 6) {
    ElMessage.warning('新建平台账号时密码至少需要 6 位');
    return;
  }

  platformDialogSaving.value = true;
  try {
    const payload = buildPlatformPayload();
    if (platformDialogMode.value === 'create') {
      await adminAccountApi.create(payload);
      ElMessage.success('平台账号已创建');
    } else if (editingPlatformAccountId.value !== null) {
      await adminAccountApi.update(editingPlatformAccountId.value, payload);
      ElMessage.success('平台账号已更新');
    }

    platformDialogVisible.value = false;
    await loadPlatformAccounts();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '平台账号保存失败');
  } finally {
    platformDialogSaving.value = false;
  }
}

async function deleteAccount(account: MerchantAccountSummary) {
  try {
    await ElMessageBox.confirm(
      `确认删除账号“${account.display_name}”吗？删除后会停用该账号的登录身份、角色与门店范围。`,
      '删除门店账号',
      {
        type: 'warning',
        confirmButtonText: '确认删除',
        cancelButtonText: '取消',
      },
    );

    await adminMerchantAccountApi.remove(account.id, {
      operator_user_id: authStore.user?.id || 1,
    });

    ElMessage.success('门店账号已删除');
    await loadMerchantAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : '门店账号删除失败');
  }
}

async function deletePlatformAccount(account: AdminAccountSummary) {
  try {
    await ElMessageBox.confirm(`确认删除平台账号“${account.display_name}”吗？`, '删除平台账号', {
      type: 'warning',
      confirmButtonText: '确认删除',
      cancelButtonText: '取消',
    });

    await adminAccountApi.remove(account.id);
    ElMessage.success('平台账号已删除');
    await loadPlatformAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : '平台账号删除失败');
  }
}

async function toggleAccount(account: MerchantAccountSummary) {
  const nextStatus: MerchantStatus = account.status === 'active' ? 'disabled' : 'active';
  const actionText = nextStatus === 'active' ? '启用' : '停用';

  try {
    await ElMessageBox.confirm(`确认${actionText}账号“${account.display_name}”吗？`, `${actionText}门店账号`, {
      type: nextStatus === 'active' ? 'success' : 'warning',
      confirmButtonText: `确认${actionText}`,
      cancelButtonText: '取消',
    });

    await adminMerchantAccountApi.changeStatus(account.id, {
      status: nextStatus,
      reason: `admin ${actionText} from account center`,
      operator_user_id: authStore.user?.id || 1,
    });

    ElMessage.success(`${actionText}成功`);
    await loadMerchantAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  }
}

async function togglePlatformAccount(account: AdminAccountSummary) {
  const nextStatus: MerchantStatus = account.status === 'active' ? 'disabled' : 'active';
  const actionText = nextStatus === 'active' ? '启用' : '停用';

  try {
    await ElMessageBox.confirm(`确认${actionText}平台账号“${account.display_name}”吗？`, `${actionText}平台账号`, {
      type: nextStatus === 'active' ? 'success' : 'warning',
      confirmButtonText: `确认${actionText}`,
      cancelButtonText: '取消',
    });

    await adminAccountApi.changeStatus(account.id, {
      status: nextStatus,
    });

    ElMessage.success(`${actionText}成功`);
    await loadPlatformAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  }
}

async function resetPassword(account: MerchantAccountSummary) {
  try {
    const result = await ElMessageBox.prompt(`请为账号“${account.display_name}”设置新密码`, '重置密码', {
      confirmButtonText: '确认重置',
      cancelButtonText: '取消',
      inputType: 'password',
      inputPlaceholder: '请输入不少于 6 位的新密码',
      inputPattern: /^.{6,64}$/,
      inputErrorMessage: '新密码至少需要 6 位',
    });

    await adminMerchantAccountApi.resetPassword(account.id, {
      password: result.value,
      operator_user_id: authStore.user?.id || 1,
    });

    ElMessage.success('密码已重置');
    await loadMerchantAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : '密码重置失败');
  }
}

async function resetPlatformPassword(account: AdminAccountSummary) {
  try {
    const result = await ElMessageBox.prompt(`请为平台账号“${account.display_name}”设置新密码`, '重置密码', {
      confirmButtonText: '确认重置',
      cancelButtonText: '取消',
      inputType: 'password',
      inputPlaceholder: '请输入不少于 6 位的新密码',
      inputPattern: /^.{6,64}$/,
      inputErrorMessage: '新密码至少需要 6 位',
    });

    await adminAccountApi.resetPassword(account.id, {
      password: result.value,
    });

    ElMessage.success('密码已重置');
    await loadPlatformAccounts();
  } catch (error) {
    if (error === 'cancel' || error === 'close') return;
    ElMessage.error(error instanceof Error ? error.message : '密码重置失败');
  }
}

onMounted(() => {
  void loadPageData();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>账号管理</h2>
          <p>统一管理平台账号与门店账号，覆盖后台管理员、店主、店长、员工、保洁等角色。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadPageData">刷新</el-button>
          <el-button v-if="activeTab === 'platform'" type="primary" :icon="Plus" @click="openCreatePlatformDialog">
            新建平台账号
          </el-button>
          <el-button v-else type="primary" :icon="Plus" @click="openCreateDialog">新建门店账号</el-button>
        </div>
      </div>

      <div class="metric-grid account-summary-grid">
        <article v-for="card in accountSummaryCards" :key="card.label" class="metric-card">
          <span class="metric-card__label">{{ card.label }}</span>
          <strong class="metric-card__value">{{ card.value }}</strong>
          <span class="metric-card__hint">{{ card.hint }}</span>
        </article>
      </div>

      <div class="content-panel">
        <el-form inline class="toolbar">
          <el-form-item label="关键词">
            <el-input
              v-model="filters.keyword"
              placeholder="搜索姓名、手机号、登录账号"
              clearable
              style="width: 240px"
            />
          </el-form-item>
          <el-form-item label="账号状态">
            <el-select v-model="filters.status" placeholder="全部状态" clearable style="width: 180px">
              <el-option label="启用" value="active" />
              <el-option label="停用" value="disabled" />
              <el-option label="草稿" value="draft" />
            </el-select>
          </el-form-item>
          <el-form-item v-if="activeTab === 'merchant'" label="所属门店">
            <el-select
              v-model="filters.store_id"
              placeholder="全部门店"
              clearable
              filterable
              style="width: 220px"
              :loading="storesLoading"
            >
              <el-option v-for="store in stores" :key="store.id" :label="store.name" :value="String(store.id)" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="loadCurrentTab">查询</el-button>
            <el-button @click="resetFilters">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <el-tabs v-model="activeTab" class="content-panel">
        <el-tab-pane label="平台账号" name="platform">
          <el-table :data="platformAccounts" border stripe v-loading="platformAccountsLoading">
            <el-table-column prop="display_name" label="账号名称" min-width="180" />
            <el-table-column prop="username" label="登录账号" min-width="160" />
            <el-table-column prop="role_name" label="角色" min-width="180" />
            <el-table-column prop="status_text" label="状态" width="100" />
            <el-table-column prop="last_login_at" label="最近登录" min-width="180">
              <template #default="{ row }">{{ row.last_login_at || '-' }}</template>
            </el-table-column>
            <el-table-column prop="password_changed_at" label="最近改密" min-width="180">
              <template #default="{ row }">{{ row.password_changed_at || '-' }}</template>
            </el-table-column>
            <el-table-column label="操作" min-width="360" fixed="right">
              <template #default="{ row }">
                <div class="table-actions">
                  <el-button text type="primary" :icon="EditPen" @click="openEditPlatformDialog(row)">编辑</el-button>
                  <el-button
                    text
                    :type="row.status === 'active' ? 'warning' : 'success'"
                    :icon="Switch"
                    @click="togglePlatformAccount(row)"
                  >
                    {{ row.status === 'active' ? '停用' : '启用' }}
                  </el-button>
                  <el-button text type="primary" :icon="Key" @click="resetPlatformPassword(row)">重置密码</el-button>
                  <el-button text type="danger" :icon="Delete" @click="deletePlatformAccount(row)">删除</el-button>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="门店账号" name="merchant">
          <el-table :data="accounts" border stripe v-loading="accountsLoading">
            <el-table-column prop="display_name" label="账号名称" min-width="150" />
            <el-table-column prop="account" label="登录账号" min-width="160">
              <template #default="{ row }">{{ row.account || '-' }}</template>
            </el-table-column>
            <el-table-column prop="mobile" label="手机号" min-width="140">
              <template #default="{ row }">{{ row.mobile || '-' }}</template>
            </el-table-column>
            <el-table-column label="账号类型" min-width="120">
              <template #default="{ row }">{{ inferAccountType(row) }}</template>
            </el-table-column>
            <el-table-column label="角色" min-width="220">
              <template #default="{ row }">
                <div class="tag-list">
                  <el-tag
                    v-for="role in formatRoles(row)"
                    :key="`${row.id}-${role.label}`"
                    :type="roleTagType(role.role_code)"
                    effect="light"
                  >
                    {{ role.label }}
                  </el-tag>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="所属门店" min-width="180">
              <template #default="{ row }">{{ formatStoreScope(row) }}</template>
            </el-table-column>
            <el-table-column prop="default_franchisee_name" label="加盟商" min-width="160">
              <template #default="{ row }">{{ row.default_franchisee_name || '-' }}</template>
            </el-table-column>
            <el-table-column prop="status_text" label="状态" width="100" />
            <el-table-column prop="last_login_at" label="最近登录" min-width="180">
              <template #default="{ row }">{{ row.last_login_at || '-' }}</template>
            </el-table-column>
            <el-table-column label="操作" min-width="380" fixed="right">
              <template #default="{ row }">
                <div class="table-actions">
                  <el-button text type="primary" :icon="EditPen" @click="openEditDialog(row)">编辑</el-button>
                  <el-button
                    text
                    :type="row.status === 'active' ? 'warning' : 'success'"
                    :icon="Switch"
                    @click="toggleAccount(row)"
                  >
                    {{ row.status === 'active' ? '停用' : '启用' }}
                  </el-button>
                  <el-button text type="primary" :icon="Key" @click="resetPassword(row)">重置密码</el-button>
                  <el-button text type="danger" :icon="Delete" @click="deleteAccount(row)">删除</el-button>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>
      </el-tabs>
    </section>

    <el-dialog
      v-model="platformDialogVisible"
      :title="platformDialogMode === 'create' ? '新建平台账号' : '编辑平台账号'"
      width="560px"
      destroy-on-close
    >
      <el-form label-width="110px">
        <el-form-item label="账号名称">
          <el-input v-model="platformForm.display_name" placeholder="请输入账号名称" />
        </el-form-item>
        <el-form-item label="登录账号">
          <el-input v-model="platformForm.username" placeholder="请输入登录账号" />
        </el-form-item>
        <el-form-item v-if="platformDialogMode === 'create'" label="登录密码">
          <el-input v-model="platformForm.password" type="password" show-password placeholder="请输入登录密码" />
        </el-form-item>
        <el-form-item label="账号角色">
          <el-select v-model="platformForm.role_code" style="width: 100%">
            <el-option v-for="item in platformRoleOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="账号状态">
          <el-select v-model="platformForm.status" style="width: 100%">
            <el-option label="启用" value="active" />
            <el-option label="停用" value="disabled" />
            <el-option label="草稿" value="draft" />
          </el-select>
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="platformDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="platformDialogSaving" @click="savePlatformAccount">保存</el-button>
      </template>
    </el-dialog>

    <el-dialog
      v-model="dialogVisible"
      :title="dialogMode === 'create' ? '新建门店账号' : '编辑门店账号'"
      width="720px"
      destroy-on-close
    >
      <el-form label-width="110px" class="account-form-grid">
        <el-form-item label="账号名称">
          <el-input v-model="accountForm.display_name" placeholder="请输入账号名称" />
        </el-form-item>
        <el-form-item label="登录账号">
          <el-input v-model="accountForm.account" placeholder="请输入登录账号" />
        </el-form-item>
        <el-form-item v-if="dialogMode === 'create'" label="登录密码">
          <el-input v-model="accountForm.password" type="password" show-password placeholder="请输入登录密码" />
        </el-form-item>
        <el-form-item label="手机号">
          <el-input v-model="accountForm.mobile" placeholder="请输入手机号" />
        </el-form-item>
        <el-form-item label="账号状态">
          <el-select v-model="accountForm.status" style="width: 100%">
            <el-option label="启用" value="active" />
            <el-option label="停用" value="disabled" />
            <el-option label="草稿" value="draft" />
          </el-select>
        </el-form-item>
        <el-form-item label="账号类型">
          <el-select v-model="accountForm.account_type_hint" style="width: 100%">
            <el-option label="店主" value="agent_admin" />
            <el-option label="店长" value="store_manager" />
            <el-option label="员工" value="staff" />
            <el-option label="保洁" value="cleaner" />
          </el-select>
        </el-form-item>
        <el-form-item label="加盟商">
          <el-select
            v-model="accountForm.default_franchisee_id"
            clearable
            filterable
            style="width: 100%"
            :loading="franchiseesLoading"
          >
            <el-option v-for="item in franchisees" :key="item.id" :label="item.name" :value="item.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="默认门店">
          <el-select
            v-model="accountForm.default_store_id"
            clearable
            filterable
            style="width: 100%"
            :loading="storesLoading"
          >
            <el-option v-for="item in stores" :key="item.id" :label="item.name" :value="item.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="角色">
          <el-select v-model="accountForm.role_ids" multiple clearable filterable style="width: 100%">
            <el-option v-for="item in roleOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="门店范围">
          <el-select
            v-model="accountForm.store_scope_store_ids"
            multiple
            clearable
            filterable
            style="width: 100%"
            :loading="storesLoading"
          >
            <el-option v-for="item in stores" :key="item.id" :label="item.name" :value="item.id" />
          </el-select>
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="dialogSaving" @click="saveAccount">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.account-summary-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
  margin-bottom: 16px;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tag-list,
.table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.account-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px 16px;
}

.account-form-grid :deep(.el-form-item) {
  margin-bottom: 12px;
}

@media (max-width: 1200px) {
  .account-summary-grid,
  .account-form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
