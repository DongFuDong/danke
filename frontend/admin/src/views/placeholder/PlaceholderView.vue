<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';

const route = useRoute();

const title = computed(() => String(route.meta.title || '模块占位'));
const description = computed(() => String(route.meta.description || '该模块已经接入后台壳层，后续可以在这里继续补齐业务能力。'));
const routeKey = computed(() => String(route.name || route.path));
const permissionText = computed(() => {
  const permission = route.meta.permission;
  return Array.isArray(permission) ? permission.join(' / ') : permission || '未配置';
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>{{ title }}</h2>
          <p>{{ description }}</p>
        </div>
        <el-tag type="info">占位页</el-tag>
      </div>

      <div class="content-panel">
        <p>
          这个路由已经接入统一后台壳层、鉴权守卫和权限摘要，后续可以直接在这里补业务功能。
        </p>

        <div class="placeholder-grid">
          <div class="placeholder-item">
            <span>路由名称</span>
            <strong>{{ routeKey }}</strong>
          </div>
          <div class="placeholder-item">
            <span>接口前缀</span>
            <strong>/api/admin/**</strong>
          </div>
          <div class="placeholder-item">
            <span>权限编码</span>
            <strong>{{ permissionText }}</strong>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
