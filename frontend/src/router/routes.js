import { useUserStore } from 'stores/user-store';
import { hasPageAccess } from 'src/utils/permissions';
import { Notify } from 'quasar';

// Helper function to create route guard
const createRouteGuard = (to, from, next) => {
  const userStore = useUserStore();

  // Check authentication first
  if (!userStore.isAuthenticated) {
    next('/login');
    return;
  }

  // Check page access permission
  const userRole = userStore.details?.role;
  const routePath = to.path;

  // Redirect SPMU Head to their dashboard
  if ((routePath === '/dashboard' || routePath === '/') && userRole === 'SPMU_Head') {
    next('/spmu/head-dashboard');
    return;
  }
  // Dashboard is accessible to all authenticated users
  if (routePath === '/dashboard' || routePath === '/') {
    next();
    return;
  }

  // Check if user has permission to access this page
  if (hasPageAccess(userRole, routePath)) {
    next();
  } else {
    // User doesn't have permission
    Notify.create({
      type: 'negative',
      message: 'Access Denied: You do not have permission to access this page',
      position: 'top',
      timeout: 3000
    });
    next('/dashboard'); // Redirect to dashboard
  }
};

const routes = [
  {
    path: '/',
    component: () => import('layouts/MainLayout.vue'),
    children: [

      { path: 'spmu/head-dashboard', name: 'SpmuHeadDashboard', component: () => import('src/pages/SpmuHeadDashboard.vue'), beforeEnter: createRouteGuard },
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', name: 'Dashboard', component: () => import('src/pages/MainDashboard.vue') },

      // === MAIN WORKFLOW ROUTES (12 Workflows) ===

      // End User - RIS Submission
      { path: 'ris/submit', name: 'RisSubmit', component: () => import('src/pages/RisSubmissionForm.vue'), beforeEnter: createRouteGuard },
      { path: 'ris/list', name: 'RisRequestList', component: () => import('src/pages/RisRequestList.vue'), beforeEnter: createRouteGuard },
      { path: 'ris/all-requests', name: 'AllRequests', component: () => import('src/pages/AllRequestsList.vue'), beforeEnter: createRouteGuard },
      { path: 'enduser/accounted-items', name: 'EndUserAccountedItems', component: () => import('src/pages/EndUserAccountedItems.vue'), beforeEnter: createRouteGuard },

      // SPMU Head - Validation & Processing
      { path: 'spmu/validation', name: 'SpmuValidation', component: () => import('src/pages/SpmuValidation.vue'), beforeEnter: createRouteGuard },
      { path: 'spmu/item-processing', name: 'SpmuItemProcessing', component: () => import('src/pages/SpmuItemProcessing.vue'), beforeEnter: createRouteGuard },
      { path: 'spmu/final-issuance', name: 'SpmuFinalIssuance', component: () => import('src/pages/SpmuFinalIssuance.vue'), beforeEnter: createRouteGuard },
      // SPMU Approval Page
      { path: 'spmu/approval', name: 'SpmuApproval', component: () => import('src/pages/SpmuApproval.vue'), beforeEnter: createRouteGuard },

      // Admin Aide - PR & Document Preparation
      { path: 'pr/preparation', name: 'PrPreparation', component: () => import('src/pages/PrPreparation.vue'), beforeEnter: createRouteGuard },
      { path: 'documents/preparation', name: 'DocumentPreparation', component: () => import('src/pages/DocumentPreparation.vue'), beforeEnter: createRouteGuard },

      // VPAA - PR Approval
      { path: 'vpaa/approval', name: 'VpaaApproval', component: () => import('src/pages/VpaaApproval.vue'), beforeEnter: createRouteGuard },

      // Procurement - Price Canvassing & IAR
      { path: 'procurement/canvassing', name: 'ProcurementCanvassing', component: () => import('src/pages/ProcurementCanvassing.vue'), beforeEnter: createRouteGuard },
      { path: 'iar/creation', name: 'IARCreation', component: () => import('src/pages/IARCreation.vue'), beforeEnter: createRouteGuard },

      // Inspector - Item Receiving
      { path: 'inspector/receiving', name: 'InspectorReceiving', component: () => import('src/pages/InspectorReceiving.vue'), beforeEnter: createRouteGuard },

      // Admin Officer - Property Management
      { path: 'admin/property-tagging', name: 'AdminPropertyTagging', component: () => import('src/pages/AdminPropertyTagging.vue'), beforeEnter: createRouteGuard },
      { path: 'admin/unserviceable-property', name: 'AdminUnserviceableProperty', component: () => import('src/pages/AdminUnserviceableProperty.vue'), beforeEnter: createRouteGuard },

      // Property Tag QR Scan UI (with optional id param)
      { path: 'property/scan/:id?', name: 'PropertyTagScan', component: () => import('src/pages/PropertyTagScan.vue'), props: true },

      // Budget Office - Receipt Management
      { path: 'budget/receipts', name: 'BudgetOfficeReceipts', component: () => import('src/pages/BudgetOfficeReceipts.vue'), beforeEnter: createRouteGuard },

      // === OPTIONAL FEATURES (Commented Out - Not Main Workflow) ===
      // Property Transfer/Return - Future Feature
      { path: 'property/transfer', name: 'PropertyTransferForm', component: () => import('src/pages/PropertyTransferForm.vue'), beforeEnter: createRouteGuard },
      // { path: 'property/return', name: 'PropertyReturn', component: () => import('src/pages/PropertyReturnForm.vue'), beforeEnter: createRouteGuard },

      // Workflow Visualization - System Tool
      { path: 'workflow/visualization', name: 'WorkflowVisualization', component: () => import('src/pages/WorkflowVisualization.vue'), beforeEnter: createRouteGuard },

      // === ADMIN & SETTINGS ===
      { path: 'admin/users', name: 'UserManagement', component: () => import('src/pages/AdminUserManagement.vue'), beforeEnter: createRouteGuard },
      { path: 'admin/settings', name: 'Settings', component: () => import('src/pages/SettingsPage.vue'), beforeEnter: createRouteGuard },
      // Audit Log page for Super Admin and SPMU Head
      { path: 'admin/audit-log', name: 'AdminAuditLog', component: () => import('src/pages/AdminAuditLog.vue'), beforeEnter: (to, from, next) => {
        const userStore = useUserStore();
        const role = userStore.details?.role;
        if (role === 'SuperAdmin' || role === 'SPMU_Head') {
          next();
        } else {
          Notify.create({
            type: 'negative',
            message: 'Access Denied: Only Super Admin and SPMU Head can view the Audit Log',
            position: 'top',
            timeout: 3000
          });
          next('/dashboard');
        }
      } }
    ],
    // Global Route Guard - Check Authentication
    beforeEnter: (to, from, next) => {
        const userStore = useUserStore();
        if (userStore.isAuthenticated) {
            next();
        } else {
            next('/login');
        }
    }
  },

  // Authentication Routes (Public - No auth required)
  {
    path: '/login',
    component: () => import('src/pages/AuthLogin.vue'),
  },
  {
    path: '/register',
    component: () => import('src/pages/AuthRegister.vue'),
  },
  {
    path: '/reset-password',
    component: () => import('src/pages/ResetPassword.vue'),
  },

  // Always leave this as last one
  {
    path: '/:catchAll(.*)*',
    component: () => import('pages/ErrorNotFound.vue'),
  }
];

export default routes;
