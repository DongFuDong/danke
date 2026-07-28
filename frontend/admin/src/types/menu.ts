import type { Component } from 'vue';

export interface AdminMenuItem {
  key: string;
  label: string;
  path: string;
  name: string;
  icon: Component;
  permission: string;
  menuPermission: string;
  description: string;
  badge?: string;
}
