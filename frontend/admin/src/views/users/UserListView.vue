<script setup lang="ts">
import { RefreshRight, Search, View } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminUserMemberApi from '@/api/users';
import type { AdminUserMemberListItem } from '@/api/types/userMember';

const router = useRouter();
const loading = ref(false);
const items = ref<AdminUserMemberListItem[]>([]);
const total = ref(0);

const filters = reactive({
  page: 1,
  page_size: 10,
  keyword: '',
  status: '',
  member_status: '',
  store_id: '',
});

const summary = computed(() => ({
  total: total.value,
  active: items.value.filter((item) => item.status === 'active').length,
  vip: items.value.filter((item) => item.member_level_name).length,
}));

async function loadList() {
  loading.value = true;
  try {
    const response = await adminUserMemberApi.list({
      ...filters,
      keyword: filters.keyword || undefined,
      status: filters.status || undefined,
      member_status: filters.member_status || undefined,
      store_id: filters.store_id || undefined,
    });
    items.value = response.items;
    total.value = response.meta.total ?? response.items.length;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '用户列表加载失败');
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
  filters.keyword = '';
  filters.status = '';
  filters.member_status = '';
  filters.store_id = '';
  void loadList();
}

function openDetail(id: number) {
  void router.push({ name: 'user-detail', params: { userId: id } });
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
          <h2>用户与会员中心</h2>
          <p>统一查看用户资料、会员等级、余额积分、卡包资产、消费轨迹和门店侧会员备注。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadList">刷新</el-button>
        </div>
      </div>

      <div class="user-summary-grid">
        <article class="user-summary-card">
          <span>当前页用户数</span>
          <strong>{{ summary.total }}</strong>
        </article>
        <article class="user-summary-card">
          <span>正常状态</span>
          <strong>{{ summary.active }}</strong>
        </article>
        <article class="user-summary-card">
          <span>已分配会员等级</span>
          <strong>{{ summary.vip }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <el-form :inline="true">
          <el-form-item label="关键词">
            <el-input v-model="filters.keyword" placeholder="姓名 / 手机 / 昵称" clearable />
          </el-form-item>
          <el-form-item label="用户状态">
            <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
              <el-option label="正常" value="active" />
              <el-option label="已停用" value="disabled" />
            </el-select>
          </el-form-item>
          <el-form-item label="会员状态">
            <el-select v-model="filters.member_status" placeholder="全部" clearable style="width: 140px">
              <el-option label="正常" value="active" />
              <el-option label="已停用" value="disabled" />
            </el-select>
          </el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <el-table v-loading="loading" :data="items" border stripe>
          <el-table-column prop="name" label="用户名称" min-width="160" />
          <el-table-column prop="mobile" label="手机号" min-width="140">
            <template #default="{ row }">{{ row.mobile || '-' }}</template>
          </el-table-column>
          <el-table-column prop="nickname" label="昵称" min-width="140">
            <template #default="{ row }">{{ row.nickname || '-' }}</template>
          </el-table-column>
          <el-table-column prop="member_level_name" label="会员等级" min-width="120">
            <template #default="{ row }">{{ row.member_level_name || '-' }}</template>
          </el-table-column>
          <el-table-column prop="status_text" label="状态" min-width="100" />
          <el-table-column prop="paid_amount_total" label="累计消费" min-width="110" />
          <el-table-column prop="available_points" label="当前积分" min-width="100" />
          <el-table-column prop="order_count_total" label="订单数" min-width="90" />
          <el-table-column label="操作" min-width="120">
            <template #default="{ row }">
              <el-button text type="primary" :icon="View" @click="openDetail(row.id)">详情</el-button>
            </template>
          </el-table-column>
        </el-table>

        <div class="user-pagination">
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
.user-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.user-summary-card {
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

.user-summary-card span {
  color: #64748b;
  font-size: 13px;
}

.user-summary-card strong {
  font-size: 28px;
  color: #0f172a;
}

.user-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

@media (max-width: 900px) {
  .user-summary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
