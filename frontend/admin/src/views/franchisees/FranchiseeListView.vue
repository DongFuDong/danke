<script setup lang="ts">
import { CirclePlus, EditPen, RefreshRight, Search, Switch, View } from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import adminFranchiseeApi from '@/api/franchisees';
import type { FranchiseeListFilter, FranchiseeSummary } from '@/api/types/franchisee';

const router = useRouter();
const loading = ref(false);
const items = ref<FranchiseeSummary[]>([]);
const total = ref(0);

const filters = reactive<
  Required<Pick<FranchiseeListFilter, 'page' | 'page_size'>> & Omit<FranchiseeListFilter, 'page' | 'page_size'>
>({
  page: 1,
  page_size: 10,
  name: '',
  contact_name: '',
  contact_mobile: '',
  status: '',
});

const summary = computed(() => ({
  active: items.value.filter((item) => item.status === 'active').length,
  frozen: items.value.filter((item) => item.status === 'frozen').length,
  stores: items.value.reduce((sum, item) => sum + item.store_count, 0),
}));

async function loadList() {
  loading.value = true;

  try {
    const response = await adminFranchiseeApi.list({
      ...filters,
      status: filters.status || undefined,
      name: filters.name || undefined,
      contact_name: filters.contact_name || undefined,
      contact_mobile: filters.contact_mobile || undefined,
    });

    items.value = response.items;
    total.value = response.meta.total ?? response.items.length;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '加盟商列表加载失败。');
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  filters.page = 1;
  void loadList();
}

function handleReset() {
  filters.page = 1;
  filters.page_size = 10;
  filters.name = '';
  filters.contact_name = '';
  filters.contact_mobile = '';
  filters.status = '';
  void loadList();
}

function openCreate() {
  void router.push({ name: 'franchisee-create' });
}

function openDetail(id: number) {
  void router.push({ name: 'franchisee-detail', params: { franchiseeId: id } });
}

function openEdit(id: number) {
  void router.push({ name: 'franchisee-edit', params: { franchiseeId: id } });
}

async function toggleStatus(item: FranchiseeSummary) {
  const nextStatus = item.status === 'active' ? 'frozen' : 'active';
  const actionText = nextStatus === 'active' ? '启用' : '停用';

  try {
    await ElMessageBox.confirm(`确认${actionText}加盟商“${item.name}”吗？该操作会写入后台操作日志。`, `${actionText}加盟商`, {
      type: nextStatus === 'active' ? 'success' : 'warning',
    });

    await adminFranchiseeApi.changeStatus(item.id, {
      status: nextStatus,
      reason: `admin ${nextStatus} from franchisee list`,
      operator_id: 1,
    });

    ElMessage.success(`${actionText}成功`);
    void loadList();
  } catch (error) {
    if (error === 'cancel') {
      return;
    }

    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  }
}

onMounted(() => {
  void loadList();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>加盟商列表</h2>
          <p>统一维护加盟商主体、联系人、合作状态和经营摘要，并作为商户账号与门店资源的上游入口。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadList">刷新</el-button>
          <el-button type="primary" :icon="CirclePlus" @click="openCreate">新增加盟商</el-button>
        </div>
      </div>

      <div class="franchisee-summary-grid">
        <article class="franchisee-summary-card">
          <span>当前页启用中</span>
          <strong>{{ summary.active }}</strong>
        </article>
        <article class="franchisee-summary-card">
          <span>当前页停用中</span>
          <strong>{{ summary.frozen }}</strong>
        </article>
        <article class="franchisee-summary-card">
          <span>当前页门店数</span>
          <strong>{{ summary.stores }}</strong>
        </article>
      </div>

      <div class="content-panel franchisee-filter-panel">
        <el-form :inline="true" class="franchisee-filter-form">
          <el-form-item label="加盟商名称">
            <el-input v-model="filters.name" placeholder="按名称筛选" clearable />
          </el-form-item>
          <el-form-item label="联系人">
            <el-input v-model="filters.contact_name" placeholder="按联系人筛选" clearable />
          </el-form-item>
          <el-form-item label="手机号">
            <el-input v-model="filters.contact_mobile" placeholder="按手机号筛选" clearable />
          </el-form-item>
          <el-form-item label="状态">
            <el-select v-model="filters.status" placeholder="全部状态" clearable style="width: 160px">
              <el-option label="已启用" value="active" />
              <el-option label="已停用" value="frozen" />
              <el-option label="草稿" value="draft" />
              <el-option label="已过期" value="expired" />
              <el-option label="已终止" value="terminated" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel franchisee-table-panel">
        <el-table :data="items" border stripe v-loading="loading">
          <el-table-column prop="name" label="加盟商名称" min-width="180" />
          <el-table-column prop="contact_name" label="联系人" min-width="120" />
          <el-table-column prop="contact_mobile" label="手机号" min-width="140" />
          <el-table-column prop="parent_name" label="上级加盟商" min-width="150">
            <template #default="{ row }">
              {{ row.parent_name || '-' }}
            </template>
          </el-table-column>
          <el-table-column prop="status_text" label="状态" min-width="110">
            <template #default="{ row }">
              <el-tag :type="row.status === 'active' ? 'success' : row.status === 'frozen' ? 'warning' : 'info'">
                {{ row.status_text }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="store_count" label="门店数量" min-width="100" />
          <el-table-column prop="cumulative_revenue" label="累计营收" min-width="120" />
          <el-table-column prop="withdrawable_amount" label="可提现金额" min-width="120" />
          <el-table-column label="操作" min-width="220">
            <template #default="{ row }">
              <div class="franchisee-table-actions">
                <el-button text type="primary" :icon="View" @click="openDetail(row.id)">详情</el-button>
                <el-button text type="primary" :icon="EditPen" @click="openEdit(row.id)">编辑</el-button>
                <el-button text :type="row.status === 'active' ? 'warning' : 'success'" :icon="Switch" @click="toggleStatus(row)">
                  {{ row.status === 'active' ? '停用' : '启用' }}
                </el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <div class="franchisee-pagination">
          <el-pagination
            v-model:current-page="filters.page"
            v-model:page-size="filters.page_size"
            layout="total, sizes, prev, pager, next"
            :page-sizes="[10, 20, 50]"
            :total="total"
            @current-change="loadList"
            @size-change="handleSearch"
          />
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.franchisee-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.franchisee-summary-card {
  display: flex;
  min-height: 108px;
  flex-direction: column;
  justify-content: space-between;
  gap: 12px;
  padding: 18px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.franchisee-summary-card span {
  color: #64748b;
  font-size: 13px;
}

.franchisee-summary-card strong {
  font-size: 28px;
  color: #0f172a;
}

.franchisee-filter-panel,
.franchisee-table-panel {
  min-height: auto;
}

.franchisee-filter-form {
  display: flex;
  flex-wrap: wrap;
}

.franchisee-table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.franchisee-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

@media (max-width: 900px) {
  .franchisee-summary-grid {
    grid-template-columns: 1fr;
  }

  .franchisee-pagination {
    justify-content: flex-start;
  }
}
</style>
