/**
 * Role-Based Permission System
 * Defines strict access control for each user role
 */

// ========== ROLE DEFINITIONS ==========
export const ROLES = {
  SUPER_ADMIN: 'SuperAdmin',
  END_USER: 'EndUser',
  SPMU_HEAD: 'SPMU_Head',
  ADMIN_AIDE: 'AdminAide',
  VPAA: 'VPAA',
  VPAF: 'VPAF',
  PROCUREMENT: 'Procurement',
  INSPECTOR: 'Inspector',
  ADMIN_OFFICER: 'Admin_Officer',
  BUDGET: 'Budget'
};

// ========== PERMISSION MODULES ==========
export const MODULES = {
  RIS: 'RIS',                    // End User requests
  INVENTORY: 'INVENTORY',        // Supply/inventory management
  PROCUREMENT: 'PROCUREMENT',    // Purchase requests and procurement
  BUDGET: 'BUDGET',              // Budget office operations
  USER_MGMT: 'USER_MGMT'        // User management (admin only)
};

// ========== ROLE-TO-MODULE MAPPING ==========
export const ROLE_PERMISSIONS = {
  [ROLES.SUPER_ADMIN]: [
    MODULES.RIS,
    MODULES.INVENTORY,
    MODULES.PROCUREMENT,
    MODULES.BUDGET,
    MODULES.USER_MGMT
  ],
  [ROLES.END_USER]: [
    MODULES.RIS
  ],
  [ROLES.SPMU_HEAD]: [
    MODULES.RIS,
    MODULES.INVENTORY,
    MODULES.PROCUREMENT,
    MODULES.BUDGET
  ],
  [ROLES.ADMIN_AIDE]: [
    MODULES.PROCUREMENT,
    MODULES.INVENTORY
  ],
  [ROLES.VPAA]: [
    MODULES.PROCUREMENT
  ],
  [ROLES.VPAF]: [
    MODULES.PROCUREMENT
  ],
  [ROLES.PROCUREMENT]: [
    MODULES.PROCUREMENT
  ],
  [ROLES.INSPECTOR]: [
    MODULES.INVENTORY
  ],
  [ROLES.ADMIN_OFFICER]: [
    MODULES.INVENTORY
  ],
  [ROLES.BUDGET]: [
    MODULES.BUDGET
  ]
};

// ========== ROLE-TO-PAGES MAPPING ==========
export const ROLE_PAGES = {
  [ROLES.SUPER_ADMIN]: [
    '/dashboard',
    '/ris/submit',
    '/ris/list',
    '/ris/all-requests',
    '/spmu/validation',
    '/spmu/approval',
    '/spmu/item-processing',
    '/spmu/final-issuance',
    '/pr/preparation',
    '/documents/preparation',
    '/vpaa/approval',
    '/procurement/canvassing',
    '/iar/creation',
    '/inspector/receiving',
    '/admin/property-tagging',
    '/admin/unserviceable-property',
    '/budget/receipts',
    '/workflow/visualization',
    '/admin/users',
    '/admin/settings',
    '/admin/audit-log'
  ],
  [ROLES.END_USER]: [
    '/dashboard',
    '/ris/submit',
    '/ris/list',
    '/ris/all-requests',
    '/enduser/accounted-items',
    '/property/transfer'
  ],
  [ROLES.SPMU_HEAD]: [
    '/dashboard',
    '/spmu/head-dashboard',
    '/enduser/accounted-items',
    '/ris/submit',
    '/ris/list',
    '/ris/all-requests',
    '/spmu/validation',
    '/spmu/approval',
    '/spmu/item-processing',
    '/spmu/final-issuance',
    '/pr/preparation',
    '/documents/preparation',
    '/vpaa/approval',
    '/procurement/canvassing',
    '/iar/creation',
    '/inspector/receiving',
    '/admin/property-tagging',
    '/admin/unserviceable-property',
    '/budget/receipts',
    '/workflow/visualization',
    '/admin/audit-log'
  ],
  [ROLES.ADMIN_AIDE]: [
    '/dashboard',
    '/pr/preparation',
    '/documents/preparation'
  ],
  [ROLES.VPAA]: [
    '/dashboard',
    '/vpaa/approval'
  ],
  [ROLES.VPAF]: [
    '/dashboard',
    '/vpaa/approval'
  ],
  [ROLES.PROCUREMENT]: [
    '/dashboard',
    '/procurement/canvassing',
    '/iar/creation'
  ],
  [ROLES.INSPECTOR]: [
    '/dashboard',
    '/iar/creation',
    '/inspector/receiving'
  ],
  [ROLES.ADMIN_OFFICER]: [
    '/dashboard',
    '/admin/property-tagging',
    '/admin/unserviceable-property'
  ],
  [ROLES.BUDGET]: [
    '/dashboard',
    '/budget/receipts'
  ]
};

// ========== NAVIGATION MENU STRUCTURE ==========
export const NAVIGATION_ITEMS = {
  [ROLES.END_USER]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'My Requests'
    },
    {
      label: 'New Request',
      icon: 'edit_note',
      route: '/ris/submit'
    },
    {
      label: 'All Requests',
      icon: 'inventory_2',
      route: '/ris/all-requests'
    },
    {
      label: 'Accounted/Released Items',
      icon: 'assignment_turned_in',
      route: '/enduser/accounted-items'
    }
  ],
  [ROLES.SPMU_HEAD]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/spmu/head-dashboard'
    },
    {
      header: 'SPMU Workflow'
    },
    {
      label: 'SPMU - RIS Validation',
      icon: 'verified',
      route: '/spmu/validation'
    },
    {
      label: 'SPMU - PTR Approval',
      icon: 'approval',
      route: '/spmu/approval'
    },
    {
      label: 'SPMU - Item Processing',
      icon: 'assignment_turned_in',
      route: '/spmu/item-processing'
    },
    {
      label: 'SPMU - Final Issuance',
      icon: 'check_circle',
      route: '/spmu/final-issuance'
    },
    {
      header: 'Admin Aide Workflows'
    },
    {
      label: 'Prepare Purchase Request',
      icon: 'shopping_cart',
      route: '/pr/preparation'
    },
    {
      label: 'Admin Aide - Document Prep',
      icon: 'description',
      route: '/documents/preparation'
    },
    {
      header: 'Approvals & Procurement'
    },
    {
      label: 'VPAA - PR Approval',
      icon: 'approval',
      route: '/vpaa/approval'
    },
    {
      label: 'Procurement - Price Canvassing',
      icon: 'price_check',
      route: '/procurement/canvassing'
    },
    {
      header: 'Inspection & Property'
    },
    {
      label: 'Inspector - Item Receiving',
      icon: 'fact_check',
      route: '/inspector/receiving'
    },
    {
      label: 'Admin - Property Tagging',
      icon: 'qr_code_2',
      route: '/admin/property-tagging'
    },
    // {
    //   label: 'Admin - IIRUP & WMR',
    //   icon: 'delete_sweep',
    //   route: '/admin/unserviceable-property'
    // },
    {
      header: 'Budget & Administration'
    },
    {
      label: 'Budget - Receipt Management',
      icon: 'receipt_long',
      route: '/budget/receipts'
    },
    {
      header: 'System Tools'
    },
    {
      label: 'Audit Log',
      icon: 'history_edu',
      route: '/admin/audit-log'
    }
  ],
  [ROLES.ADMIN_AIDE]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'Admin Aide Tasks'
    },
    {
      label: 'Prepare Purchase Request',
      icon: 'shopping_cart',
      route: '/pr/preparation'
    },
    {
      label: 'Admin Aide - Document Prep',
      icon: 'description',
      route: '/documents/preparation'
    }
  ],
  [ROLES.VPAA]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'VPAA Approval'
    },
    {
      label: 'VPAA - PR Approval',
      icon: 'approval',
      route: '/vpaa/approval'
    }
  ],
  [ROLES.VPAF]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'VPAF Approval'
    },
    {
      label: 'VPAF - PR Approval',
      icon: 'approval',
      route: '/vpaa/approval'
    }
  ],
  [ROLES.PROCUREMENT]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'Procurement'
    },
    {
      label: 'Procurement - Price Canvassing',
      icon: 'price_check',
      route: '/procurement/canvassing'
    }
  ],
  [ROLES.INSPECTOR]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'Inspection'
    },
    {
      label: 'Inspector - Item Receiving',
      icon: 'fact_check',
      route: '/inspector/receiving'
    }
  ],
  [ROLES.ADMIN_OFFICER]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'Property Management'
    },
    {
      label: 'Admin - Property Tagging',
      icon: 'qr_code_2',
      route: '/admin/property-tagging'
    },
    // {
    //   label: 'Admin - IIRUP & WMR',
    //   icon: 'delete_sweep',
    //   route: '/admin/unserviceable-property'
    // }
  ],
  [ROLES.BUDGET]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'Budget Office'
    },
    {
      label: 'Budget - Receipt Management',
      icon: 'receipt_long',
      route: '/budget/receipts'
    }
  ],
  [ROLES.SUPER_ADMIN]: [
    {
      label: 'Dashboard',
      icon: 'dashboard',
      route: '/dashboard'
    },
    {
      header: 'End User Workflows'
    },
    {
      label: 'New Requisition (RIS)',
      icon: 'edit_note',
      route: '/ris/submit'
    },
    {
      label: 'My RIS Requests',
      icon: 'list_alt',
      route: '/ris/list'
    },
    {
      label: 'All Requests',
      icon: 'inventory_2',
      route: '/ris/all-requests'
    },
    {
      header: 'SPMU Workflows'
    },
    {
      label: 'SPMU - RIS Validation',
      icon: 'verified',
      route: '/spmu/validation'
    },
    {
      label: 'SPMU - PTR Approval',
      icon: 'approval',
      route: '/spmu/approval'
    },
    {
      label: 'SPMU - Item Processing',
      icon: 'assignment_turned_in',
      route: '/spmu/item-processing'
    },
    {
      label: 'SPMU - Final Issuance',
      icon: 'check_circle',
      route: '/spmu/final-issuance'
    },
    {
      header: 'Admin Aide Workflows'
    },
    {
      label: 'Prepare Purchase Request',
      icon: 'shopping_cart',
      route: '/pr/preparation'
    },
    {
      label: 'Admin Aide - Document Prep',
      icon: 'description',
      route: '/documents/preparation'
    },
    {
      header: 'Approvals & Procurement'
    },
    {
      label: 'VPAA - PR Approval',
      icon: 'approval',
      route: '/vpaa/approval'
    },
    {
      label: 'Procurement - Price Canvassing',
      icon: 'price_check',
      route: '/procurement/canvassing'
    },
    {
      header: 'Inspection & Property'
    },
    {
      label: 'Inspector - Item Receiving',
      icon: 'fact_check',
      route: '/inspector/receiving'
    },
    {
      label: 'Admin - Property Tagging',
      icon: 'qr_code_2',
      route: '/admin/property-tagging'
    },
    // {
    //   label: 'Admin - IIRUP & WMR',
    //   icon: 'delete_sweep',
    //   route: '/admin/unserviceable-property'
    // },
    {
      header: 'Budget & Administration'
    },
    {
      label: 'Budget - Receipt Management',
      icon: 'receipt_long',
      route: '/budget/receipts'
    },
    {
      header: 'System Tools'
    },
    {
      label: 'Workflow Visualization',
      icon: 'account_tree',
      route: '/workflow/visualization'
    },
    {
      separator: true
    },
    {
      label: 'User Management',
      icon: 'admin_panel_settings',
      route: '/admin/users'
    },
    {
      label: 'Settings',
      icon: 'settings',
      route: '/admin/settings'
    },
    {
      label: 'Audit Log',
      icon: 'history_edu',
      route: '/admin/audit-log'
    }
  ]
};

// ========== HELPER FUNCTIONS ==========

/**
 * Check if a role has access to a specific module
 */
export function hasModuleAccess(role, module) {
  if (role === ROLES.SUPER_ADMIN) return true;
  return ROLE_PERMISSIONS[role]?.includes(module) || false;
}

/**
 * Check if a role can access a specific page
 */
export function hasPageAccess(role, pagePath) {
  if (role === ROLES.SUPER_ADMIN) return true;
  return ROLE_PAGES[role]?.includes(pagePath) || false;
}

/**
 * Get navigation items for a specific role
 */
export function getNavigationForRole(role) {
  return NAVIGATION_ITEMS[role] || NAVIGATION_ITEMS[ROLES.END_USER];
}

/**
 * Get all accessible pages for a role
 */
export function getAccessiblePages(role) {
  return ROLE_PAGES[role] || ROLE_PAGES[ROLES.END_USER];
}
