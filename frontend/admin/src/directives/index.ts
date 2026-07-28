import type { App } from 'vue';
import { permissionDirective } from '@/directives/permission';

export function registerDirectives(app: App<Element>) {
  app.directive('permission', permissionDirective);
}

