// API routes for RSMI, Property Issuance, and Audit Log
export const inventoryRoutes = {
  rsmiIssue: '/inventory/rsmi/issue',
  propertyIssue: '/inventory/property/issue',
  auditLogs: '/audit-logs',
};

// Example usage in a Vue component:
// import { inventoryRoutes } from 'src/api/inventoryRoutes';
// await api.post(inventoryRoutes.rsmiIssue, payload);
// await api.post(inventoryRoutes.propertyIssue, payload);
