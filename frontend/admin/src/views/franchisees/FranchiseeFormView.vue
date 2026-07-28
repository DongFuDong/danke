<script setup lang="ts">
import { ArrowLeft, Check, RefreshLeft } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminFranchiseeApi from '@/api/franchisees';
import type { FranchiseeSummary, FranchiseeUpsertPayload } from '@/api/types/franchisee';

const route = useRoute();
const router = useRouter();
const saving = ref(false);
const loading = ref(false);
const franchiseeOptionsLoading = ref(false);
const franchiseeOptions = ref<FranchiseeSummary[]>([]);

const franchiseeId = computed(() => {
  const raw = route.params.franchiseeId;
  return raw ? Number(raw) : null;
});

const isEdit = computed(() => route.name === 'franchisee-edit');

const form = reactive<FranchiseeUpsertPayload>({
  legacy_com_id: null,
  name: '',
  status: 'active',
  parent_franchisee_id: null,
  contact_name: '',
  contact_mobile: '',
  settlement_subject_name: '',
  remarks: '',
});

async function loadFranchiseeOptions() {
  franchiseeOptionsLoading.value = true;
  try {
    const response = await adminFranchiseeApi.list({ page: 1, page_size: 300 });
    franchiseeOptions.value = response.items;
  } catch (error) {
    franchiseeOptions.value = [];
    ElMessage.error(error instanceof Error ? error.message : '上级加盟商列表加载失败');
  } finally {
    franchiseeOptionsLoading.value = false;
  }
}

async function loadDetail() {
  if (!isEdit.value || franchiseeId.value === null) {
    return;
  }

  loading.value = true;

  try {
    const detail = await adminFranchiseeApi.detail(franchiseeId.value);
    form.legacy_com_id = detail.basic_info.legacy_com_id ?? null;
    form.name = detail.basic_info.name;
    form.status = detail.basic_info.status;
    form.parent_franchisee_id = detail.basic_info.parent_franchisee_id ?? null;
    form.contact_name = detail.basic_info.contact_name ?? '';
    form.contact_mobile = detail.basic_info.contact_mobile ?? '';
    form.settlement_subject_name = detail.basic_info.settlement_subject_name ?? '';
    form.remarks = detail.basic_info.remarks ?? '';
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '加盟商详情加载失败');
  } finally {
    loading.value = false;
  }
}

function goBack() {
  if (isEdit.value && franchiseeId.value !== null) {
    void router.push({ name: 'franchisee-detail', params: { franchiseeId: franchiseeId.value } });
    return;
  }

  void router.push({ name: 'franchisees' });
}

function resetForm() {
  if (isEdit.value) {
    void loadDetail();
    return;
  }

  form.legacy_com_id = null;
  form.name = '';
  form.status = 'active';
  form.parent_franchisee_id = null;
  form.contact_name = '';
  form.contact_mobile = '';
  form.settlement_subject_name = '';
  form.remarks = '';
}

async function submit() {
  if (!form.name.trim()) {
    ElMessage.warning('请先填写加盟商名称');
    return;
  }

  saving.value = true;

  try {
    if (isEdit.value && franchiseeId.value !== null) {
      const detail = await adminFranchiseeApi.update(franchiseeId.value, form);
      ElMessage.success('加盟商资料已更新');
      void router.push({ name: 'franchisee-detail', params: { franchiseeId: detail.id } });
    } else {
      const detail = await adminFranchiseeApi.create(form);
      ElMessage.success('加盟商已创建');
      void router.push({ name: 'franchisee-detail', params: { franchiseeId: detail.id } });
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '加盟商保存失败');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  void loadFranchiseeOptions();
  void loadDetail();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>{{ isEdit ? '编辑加盟商' : '新增加盟商' }}</h2>
          <p>维护加盟商主体资料，后续门店、商户账号、财务和分润配置都会挂在这个主体下面。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="ArrowLeft" @click="goBack">返回</el-button>
          <el-button :icon="RefreshLeft" @click="resetForm">重置</el-button>
          <el-button type="primary" :icon="Check" :loading="saving" @click="submit">保存</el-button>
        </div>
      </div>

      <div class="content-panel" v-loading="loading">
        <el-form label-width="130px" class="franchisee-form">
          <el-form-item label="旧系统主体 ID">
            <el-input-number v-model="form.legacy_com_id" :min="1" controls-position="right" />
          </el-form-item>
          <el-form-item label="加盟商名称" required>
            <el-input v-model="form.name" maxlength="128" show-word-limit />
          </el-form-item>
          <el-form-item label="合作状态">
            <el-select v-model="form.status" style="width: 220px">
              <el-option label="草稿" value="draft" />
              <el-option label="已启用" value="active" />
              <el-option label="已停用" value="frozen" />
              <el-option label="已过期" value="expired" />
              <el-option label="已终止" value="terminated" />
            </el-select>
          </el-form-item>
          <el-form-item label="上级加盟商">
            <el-select
              v-model="form.parent_franchisee_id"
              clearable
              filterable
              placeholder="请选择上级加盟商"
              style="width: 300px"
              :loading="franchiseeOptionsLoading"
            >
              <el-option
                v-for="item in franchiseeOptions.filter((item) => !isEdit || item.id !== franchiseeId)"
                :key="item.id"
                :label="`${item.name}${item.contact_name ? ` / ${item.contact_name}` : ''}`"
                :value="item.id"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="联系人">
            <el-input v-model="form.contact_name" maxlength="64" />
          </el-form-item>
          <el-form-item label="手机号">
            <el-input v-model="form.contact_mobile" maxlength="32" />
          </el-form-item>
          <el-form-item label="结算主体">
            <el-input v-model="form.settlement_subject_name" maxlength="128" />
          </el-form-item>
          <el-form-item label="备注">
            <el-input v-model="form.remarks" type="textarea" :rows="4" maxlength="1000" show-word-limit />
          </el-form-item>
        </el-form>
      </div>
    </section>
  </div>
</template>

<style scoped>
.franchisee-form {
  max-width: 760px;
}
</style>
