<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import type { FormInstance, FormRules } from 'element-plus';
import { ElMessage } from 'element-plus';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const formRef = ref<FormInstance>();
const submitting = ref(false);

const form = reactive({
  username: 'admin',
  password: 'admin123456',
});

const authMode = computed(() => {
  const meta = import.meta as ImportMeta & { env?: ImportMetaEnv };
  return meta.env?.VITE_ADMIN_AUTH_MODE || 'api';
});

const rules: FormRules<typeof form> = {
  username: [
    {
      required: true,
      message: '请输入账号',
      trigger: 'blur',
    },
  ],
  password: [
    {
      required: true,
      message: '请输入密码',
      trigger: 'blur',
    },
  ],
};

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false);

  if (!valid) {
    return;
  }

  submitting.value = true;

  try {
    await authStore.login(form);
    ElMessage.success('已进入平台管理后台');

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard';
    await router.replace(redirect);
  } catch (error) {
    const message = error instanceof Error ? error.message : '登录失败，请检查账号、密码或网络连接';
    ElMessage.error(message);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="login-page">
    <section class="login-panel">
      <div class="login-panel__intro">
        <el-tag type="primary">管理后台登录</el-tag>
        <h1>超级蛋壳平台管理后台</h1>
        <p>
          统一进入加盟商、门店、房间、订单、设备、财务和数据中心。
          菜单和按钮会根据后端权限摘要自动展示。
        </p>
      </div>

      <el-form ref="formRef" :model="form" :rules="rules" label-position="top" class="login-form" @keyup.enter="handleSubmit">
        <el-form-item label="账号" prop="username">
          <el-input v-model="form.username" placeholder="请输入账号" size="large" />
        </el-form-item>

        <el-form-item label="密码" prop="password">
          <el-input v-model="form.password" type="password" show-password placeholder="请输入密码" size="large" />
        </el-form-item>

        <el-button type="primary" size="large" class="login-submit" :loading="submitting" @click="handleSubmit">
          登录后台
        </el-button>

        <div class="login-hint">
          <span>当前登录模式：</span>
          <code>{{ authMode }}</code>
          <span>。`api` 模式对接 `/api/admin/auth/login`，`mock` 模式仅用于本地壳层验证。</span>
        </div>
      </el-form>
    </section>
  </div>
</template>
