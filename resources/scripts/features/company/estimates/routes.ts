import type { RouteRecordRaw } from 'vue-router'

const EstimateIndexView = () => import('./views/EstimateIndexView.vue')
const EstimateCreateView = () => import('./views/EstimateCreateView.vue')
const EstimateDetailView = () => import('./views/EstimateDetailView.vue')

export const estimateRoutes: RouteRecordRaw[] = [
  {
    path: 'estimates',
    name: 'estimates.index',
    component: EstimateIndexView,
    meta: {
      requiresAuth: true,
      ability: 'view-estimate',
      title: 'estimates.title',
    },
  },
  {
    path: 'estimates/create',
    name: 'estimates.create',
    component: EstimateCreateView,
    meta: {
      requiresAuth: true,
      ability: 'create-estimate',
      title: 'estimates.new_estimate',
    },
  },
  {
    path: 'estimates/:id/edit',
    name: 'estimates.edit',
    component: EstimateCreateView,
    meta: {
      requiresAuth: true,
      ability: 'edit-estimate',
      title: 'estimates.edit_estimate',
    },
  },
  {
    path: 'estimates/:id/view',
    name: 'estimates.view',
    component: EstimateDetailView,
    meta: {
      requiresAuth: true,
      ability: 'view-estimate',
      title: 'estimates.title',
    },
  },

  // Hisabkitabb feature v1 — the quotation document kind: the same three
  // views, with meta.template switching the labels, the list filter and the
  // form's rate card, exactly as the receipt routes do for invoices.
  {
    path: 'quotations',
    name: 'quotations.index',
    component: EstimateIndexView,
    meta: {
      requiresAuth: true,
      ability: 'view-estimate',
      title: 'quotations.title',
      template: 'quotation',
    },
  },
  {
    path: 'quotations/create',
    name: 'quotations.create',
    component: EstimateCreateView,
    meta: {
      requiresAuth: true,
      ability: 'create-estimate',
      title: 'quotations.new_quotation',
      template: 'quotation',
    },
  },
  {
    path: 'quotations/:id/edit',
    name: 'quotations.edit',
    component: EstimateCreateView,
    meta: {
      requiresAuth: true,
      ability: 'edit-estimate',
      title: 'quotations.edit_quotation',
      template: 'quotation',
    },
  },
  {
    path: 'quotations/:id/view',
    name: 'quotations.view',
    component: EstimateDetailView,
    meta: {
      requiresAuth: true,
      ability: 'view-estimate',
      title: 'quotations.title',
      template: 'quotation',
    },
  },
]
