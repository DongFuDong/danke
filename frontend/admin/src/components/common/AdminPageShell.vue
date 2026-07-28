<script setup lang="ts">
defineProps<{
  title: string;
  description?: string;
  loading?: boolean;
  error?: string;
  empty?: boolean;
  emptyText?: string;
}>();

defineEmits<{
  retry: [];
}>();
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>{{ title }}</h2>
          <p v-if="description">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="section-actions">
          <slot name="actions" />
        </div>
      </div>

      <el-skeleton v-if="loading" :rows="6" animated />

      <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false">
        <template #default>
          <el-button size="small" type="primary" @click="$emit('retry')">重试</el-button>
        </template>
      </el-alert>

      <el-empty v-else-if="empty" :description="emptyText || '暂无数据'" />

      <slot v-else />
    </section>
  </div>
</template>
