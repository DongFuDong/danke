<script setup lang="ts">
import { ArrowLeft, EditPen, RefreshRight } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminUserMemberApi from '@/api/users';
import type { AdminMemberAccessRestriction, AdminStoreMemberProfile, AdminUserMemberDetailResponse } from '@/api/types/userMember';

type DetailTab = 'basic' | 'assets' | 'orders' | 'storeProfiles' | 'restrictions' | 'adjustments';

const route = useRoute();
const router = useRouter();
const loading = ref(false);
const savingStoreProfile = ref(false);
const savingRestriction = ref(false);
const detail = ref<AdminUserMemberDetailResponse | null>(null);
const activeTab = ref<DetailTab>('basic');

const storeProfileForm = reactive<Partial<AdminStoreMemberProfile>>({
  store_id: undefined,
  nick_name: '',
  admin_remark: '',
  last_service_note: '',
});

const restrictionForm = reactive<Partial<AdminMemberAccessRestriction>>({
  restriction_type: 'forbid_open_table',
  status: 'active',
  store_id: undefined,
  reason: '',
  operator_id: 1,
});

const userId = computed(() => Number(route.params.userId));

const assetCards = computed(() => {
  if (!detail.value) {
    return [];
  }

  return [
    { label: '钱包余额', value: `¥${detail.value.wallet_summary.total_balance ?? '0.00'}` },
    { label: '当前积分', value: String(detail.value.points_summary.available_points ?? 0) },
    { label: '卡包数量', value: String(detail.value.benefit_summary.benefit_count ?? 0) },
    { label: '累计消费', value: `¥${detail.value.order_summary.paid_amount_total ?? '0.00'}` },
  ];
});

async function loadDetail() {
  loading.value = true;
  try {
    detail.value = await adminUserMemberApi.detail(userId.value);
    const firstStoreProfile = detail.value.store_profiles[0];
    if (firstStoreProfile) {
      storeProfileForm.store_id = firstStoreProfile.store_id;
      storeProfileForm.nick_name = firstStoreProfile.nick_name ?? '';
      storeProfileForm.admin_remark = firstStoreProfile.admin_remark ?? '';
      storeProfileForm.last_service_note = firstStoreProfile.last_service_note ?? '';
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '用户详情加载失败');
  } finally {
    loading.value = false;
  }
}

function goBack() {
  void router.push({ name: 'users' });
}

async function saveStoreProfile() {
  if (!storeProfileForm.store_id) {
    ElMessage.warning('请先选择一个门店会员资料进行维护');
    return;
  }

  savingStoreProfile.value = true;
  try {
    await adminUserMemberApi.updateStoreProfile(userId.value, Number(storeProfileForm.store_id), {
      nick_name: storeProfileForm.nick_name,
      admin_remark: storeProfileForm.admin_remark,
      last_service_note: storeProfileForm.last_service_note,
    });
    ElMessage.success('门店会员备注已更新');
    await loadDetail();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店会员备注保存失败');
  } finally {
    savingStoreProfile.value = false;
  }
}

async function saveRestriction() {
  savingRestriction.value = true;
  try {
    await adminUserMemberApi.upsertAccessRestriction(userId.value, restrictionForm);
    ElMessage.success('限制规则已保存');
    await loadDetail();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '限制规则保存失败');
  } finally {
    savingRestriction.value = false;
  }
}

onMounted(() => {
  void loadDetail();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>用户详情</h2>
          <p>聚合展示用户基础资料、会员资产、消费轨迹、门店备注和禁止开台规则。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="ArrowLeft" @click="goBack">返回列表</el-button>
          <el-button :icon="RefreshRight" @click="loadDetail">刷新</el-button>
        </div>
      </div>

      <el-skeleton :loading="loading && !detail" animated :rows="8">
        <template #default>
          <div v-if="detail" class="detail-grid">
            <div class="metric-grid detail-overview-grid">
              <article v-for="card in assetCards" :key="card.label" class="metric-card">
                <span class="metric-card__label">{{ card.label }}</span>
                <strong class="metric-card__value">{{ card.value }}</strong>
              </article>
            </div>

            <div class="content-panel detail-tab-panel">
              <el-tabs v-model="activeTab">
                <el-tab-pane label="基础资料" name="basic">
                  <div class="detail-list">
                    <div><span>用户名称</span><strong>{{ detail.basic_info.name }}</strong></div>
                    <div><span>手机号</span><strong>{{ detail.basic_info.mobile || '-' }}</strong></div>
                    <div><span>昵称</span><strong>{{ detail.basic_info.nickname || '-' }}</strong></div>
                    <div><span>真实姓名</span><strong>{{ detail.basic_info.real_name || '-' }}</strong></div>
                    <div><span>状态</span><strong>{{ detail.basic_info.status_text }}</strong></div>
                    <div><span>旧会员 ID</span><strong>{{ detail.basic_info.legacy_member_id || '-' }}</strong></div>
                    <div><span>OpenID</span><strong>{{ detail.basic_info.openid || '-' }}</strong></div>
                    <div><span>UnionID</span><strong>{{ detail.basic_info.unionid || '-' }}</strong></div>
                    <div><span>会员等级</span><strong>{{ detail.member_profile.member_level_name || '-' }}</strong></div>
                    <div><span>会员状态</span><strong>{{ detail.member_profile.member_status || '-' }}</strong></div>
                    <div><span>创建时间</span><strong>{{ detail.basic_info.created_at || '-' }}</strong></div>
                    <div><span>更新时间</span><strong>{{ detail.basic_info.updated_at || '-' }}</strong></div>
                  </div>
                </el-tab-pane>

                <el-tab-pane label="资产概览" name="assets">
                  <div class="detail-list">
                    <div><span>钱包账户数</span><strong>{{ detail.wallet_summary.account_count }}</strong></div>
                    <div><span>本金余额</span><strong>¥{{ detail.wallet_summary.principal_balance }}</strong></div>
                    <div><span>赠送余额</span><strong>¥{{ detail.wallet_summary.gift_balance }}</strong></div>
                    <div><span>累计充值</span><strong>¥{{ detail.wallet_summary.total_recharged_amount }}</strong></div>
                    <div><span>可用积分</span><strong>{{ detail.points_summary.available_points }}</strong></div>
                    <div><span>累计获得积分</span><strong>{{ detail.points_summary.total_earned_points }}</strong></div>
                    <div><span>卡包数量</span><strong>{{ detail.benefit_summary.benefit_count }}</strong></div>
                    <div><span>有效权益数</span><strong>{{ detail.benefit_summary.active_count }}</strong></div>
                  </div>

                  <el-divider>余额流水</el-divider>
                  <el-table :data="detail.wallet_transactions" border stripe>
                    <el-table-column prop="transaction_no" label="流水号" min-width="150" />
                    <el-table-column prop="transaction_type" label="类型" min-width="120" />
                    <el-table-column prop="direction" label="方向" min-width="90" />
                    <el-table-column prop="total_amount" label="金额" min-width="100" />
                    <el-table-column prop="remark" label="备注" min-width="180" />
                    <el-table-column prop="occurred_at" label="时间" min-width="170" />
                  </el-table>

                  <el-divider>积分流水</el-divider>
                  <el-table :data="detail.points_transactions" border stripe>
                    <el-table-column prop="transaction_no" label="流水号" min-width="150" />
                    <el-table-column prop="transaction_type" label="类型" min-width="120" />
                    <el-table-column prop="direction" label="方向" min-width="90" />
                    <el-table-column prop="points" label="积分" min-width="100" />
                    <el-table-column prop="remark" label="备注" min-width="180" />
                    <el-table-column prop="occurred_at" label="时间" min-width="170" />
                  </el-table>

                  <el-divider>权益使用流水</el-divider>
                  <el-table :data="detail.benefit_usage_logs" border stripe>
                    <el-table-column prop="usage_no" label="流水号" min-width="150" />
                    <el-table-column prop="benefit_name" label="权益名称" min-width="160" />
                    <el-table-column prop="action_type" label="动作" min-width="120" />
                    <el-table-column prop="quantity" label="数量" min-width="80" />
                    <el-table-column prop="remark" label="备注" min-width="180" />
                    <el-table-column prop="occurred_at" label="时间" min-width="170" />
                  </el-table>
                </el-tab-pane>

                <el-tab-pane label="消费轨迹" name="orders">
                  <div class="detail-list">
                    <div><span>订单总数</span><strong>{{ detail.order_summary.order_count }}</strong></div>
                    <div><span>完成订单</span><strong>{{ detail.order_summary.completed_count }}</strong></div>
                    <div><span>取消订单</span><strong>{{ detail.order_summary.cancelled_count }}</strong></div>
                    <div><span>累计实收</span><strong>¥{{ detail.order_summary.paid_amount_total }}</strong></div>
                  </div>
                  <el-table :data="detail.recent_orders" border stripe>
                    <el-table-column prop="order_no" label="订单号" min-width="160" />
                    <el-table-column prop="store_name" label="门店" min-width="140" />
                    <el-table-column prop="order_type" label="类型" min-width="100" />
                    <el-table-column prop="status" label="状态" min-width="100" />
                    <el-table-column prop="paid_amount" label="实收" min-width="100" />
                    <el-table-column prop="ordered_at" label="下单时间" min-width="170" />
                    <el-table-column prop="completed_at" label="完成时间" min-width="170" />
                  </el-table>
                </el-tab-pane>

                <el-tab-pane label="门店会员备注" name="storeProfiles">
                  <el-table :data="detail.store_profiles" border stripe>
                    <el-table-column prop="store_name" label="门店" min-width="160" />
                    <el-table-column prop="nick_name" label="门店昵称" min-width="140" />
                    <el-table-column prop="admin_remark" label="后台备注" min-width="220" />
                    <el-table-column prop="last_service_note" label="最近服务备注" min-width="220" />
                    <el-table-column prop="updated_at" label="更新时间" min-width="170" />
                  </el-table>

                  <div class="editor-panel">
                    <h3>编辑门店备注</h3>
                    <el-form label-width="110px">
                      <el-form-item label="门店 ID">
                        <el-input-number v-model="storeProfileForm.store_id" :min="1" controls-position="right" />
                      </el-form-item>
                      <el-form-item label="门店昵称">
                        <el-input v-model="storeProfileForm.nick_name" />
                      </el-form-item>
                      <el-form-item label="后台备注">
                        <el-input v-model="storeProfileForm.admin_remark" type="textarea" :rows="3" />
                      </el-form-item>
                      <el-form-item label="服务备注">
                        <el-input v-model="storeProfileForm.last_service_note" type="textarea" :rows="3" />
                      </el-form-item>
                      <el-form-item>
                        <el-button type="primary" :icon="EditPen" :loading="savingStoreProfile" @click="saveStoreProfile">
                          保存门店备注
                        </el-button>
                      </el-form-item>
                    </el-form>
                  </div>
                </el-tab-pane>

                <el-tab-pane label="禁止开台规则" name="restrictions">
                  <el-table :data="detail.access_restrictions" border stripe>
                    <el-table-column prop="restriction_type" label="规则类型" min-width="140" />
                    <el-table-column prop="store_name" label="门店" min-width="140" />
                    <el-table-column prop="status" label="状态" min-width="100" />
                    <el-table-column prop="reason" label="原因" min-width="220" />
                    <el-table-column prop="starts_at" label="开始时间" min-width="170" />
                    <el-table-column prop="ends_at" label="结束时间" min-width="170" />
                  </el-table>

                  <div class="editor-panel">
                    <h3>新增 / 更新限制</h3>
                    <el-form label-width="110px">
                      <el-form-item label="规则类型">
                        <el-select v-model="restrictionForm.restriction_type" style="width: 220px">
                          <el-option label="禁止开台" value="forbid_open_table" />
                          <el-option label="禁止预约" value="forbid_booking" />
                        </el-select>
                      </el-form-item>
                      <el-form-item label="门店 ID">
                        <el-input-number v-model="restrictionForm.store_id" :min="1" controls-position="right" />
                      </el-form-item>
                      <el-form-item label="状态">
                        <el-select v-model="restrictionForm.status" style="width: 220px">
                          <el-option label="生效中" value="active" />
                          <el-option label="已解除" value="released" />
                        </el-select>
                      </el-form-item>
                      <el-form-item label="原因">
                        <el-input v-model="restrictionForm.reason" type="textarea" :rows="3" />
                      </el-form-item>
                      <el-form-item>
                        <el-button type="primary" :loading="savingRestriction" @click="saveRestriction">保存限制规则</el-button>
                      </el-form-item>
                    </el-form>
                  </div>
                </el-tab-pane>

                <el-tab-pane label="人工调整审计" name="adjustments">
                  <el-alert
                    title="人工调整入口本轮仅做查看预留，后续需要接入 wallet_adjustments / points_adjustments 的审批流后再开放操作。"
                    type="warning"
                    :closable="false"
                    show-icon
                  />
                  <el-table :data="detail.adjustment_entries" border stripe style="margin-top: 16px">
                    <el-table-column prop="domain" label="资产域" min-width="100" />
                    <el-table-column prop="entry_no" label="单号" min-width="150" />
                    <el-table-column prop="status" label="状态" min-width="100" />
                    <el-table-column prop="amount" label="调整量" min-width="100" />
                    <el-table-column prop="operator_type" label="操作人类型" min-width="120" />
                    <el-table-column prop="operator_id" label="操作人 ID" min-width="100" />
                    <el-table-column prop="remark" label="备注" min-width="180" />
                    <el-table-column prop="occurred_at" label="时间" min-width="170" />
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

.detail-overview-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.detail-tab-panel {
  min-height: auto;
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

.editor-panel {
  margin-top: 20px;
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.editor-panel h3 {
  margin: 0 0 16px;
}

@media (max-width: 1100px) {
  .detail-overview-grid,
  .detail-list {
    grid-template-columns: 1fr;
  }
}
</style>
