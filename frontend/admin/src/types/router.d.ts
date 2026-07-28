import 'vue-router';

declare module 'vue-router' {
  interface RouteMeta {
    title?: string;
    description?: string;
    requiresAuth?: boolean;
    permission?: string | string[];
    menuPermission?: string;
  }
}
