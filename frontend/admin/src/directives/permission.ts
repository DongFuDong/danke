import type { Directive } from 'vue';
import { pinia } from '@/stores';
import { useAuthStore } from '@/stores/auth';

type PermissionBinding =
  | string
  | string[]
  | {
      all?: string[];
      any?: string[];
    }
  | undefined;

function canAccess(value: PermissionBinding): boolean {
  const authStore = useAuthStore(pinia);

  if (!value) {
    return true;
  }

  if (typeof value === 'string' || Array.isArray(value)) {
    return authStore.hasPermission(value);
  }

  if (value.all?.length && !authStore.hasPermission(value.all)) {
    return false;
  }

  if (value.any?.length && !authStore.hasAnyPermission(value.any)) {
    return false;
  }

  return true;
}

function applyPermission(el: HTMLElement, value: PermissionBinding): void {
  const visible = canAccess(value);

  if (visible) {
    el.style.display = '';
    el.removeAttribute('aria-hidden');
    return;
  }

  el.style.display = 'none';
  el.setAttribute('aria-hidden', 'true');
}

export const permissionDirective: Directive<HTMLElement, PermissionBinding> = {
  mounted(el, binding) {
    applyPermission(el, binding.value);
  },
  updated(el, binding) {
    applyPermission(el, binding.value);
  },
};
