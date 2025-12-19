import { defineStore } from 'pinia';
import { api } from 'boot/axios';
import { hasModuleAccess, hasPageAccess } from '../utils/permissions';

// Helper function to safely parse JSON from localStorage
function safeJsonParse(key, defaultValue = null) {
  try {
    const item = localStorage.getItem(key);
    if (!item) return defaultValue;
    return JSON.parse(item);
  } catch (error) {
    console.warn(`Failed to parse ${key} from localStorage:`, error);
    localStorage.removeItem(key); // Clean up invalid data
    return defaultValue;
  }
}

export const useUserStore = defineStore('user', {

  // 1. STATE: Where data lives. We read from localStorage for persistence.
  state: () => ({
    token: localStorage.getItem('userToken') || null,
    details: safeJsonParse('userDetails', null),
    accessRights: safeJsonParse('accessRights', [])
  }),

  // 2. ACTIONS: Functions to change the state (API calls, setting data).
  actions: {
    setLogin(data) {
      // Set state properties
      this.token = data.token;
      this.details = data.user_data;
      this.accessRights = data.user_data.access;

      // Persist data in browser storage
      localStorage.setItem('userToken', data.token);
      localStorage.setItem('userDetails', JSON.stringify(data.user_data));
      localStorage.setItem('accessRights', JSON.stringify(data.user_data.access));

      // OPTIONAL: Attach token to default API headers for all subsequent requests
      api.defaults.headers.common['Authorization'] = `Bearer ${data.token}`;
    },

    logout() {
      // Clear state
      this.token = null;
      this.details = null;
      this.accessRights = [];

      // Clear storage
      localStorage.clear();

      // Clear API header
      delete api.defaults.headers.common['Authorization'];
    },

    // New method to check if user can access a specific page route
    canAccessPage(routePath) {
      return hasPageAccess(this.details?.role, routePath);
    }
  },

  // 3. GETTERS: Computed properties derived from state.
  getters: {
    // Check if the user is authenticated
    isAuthenticated: (state) => !!state.token,

    // Legacy method - kept for backward compatibility
    // Check if the user has access to a specific module code (e.g., 'RIS', 'INVENTORY')
    hasAccess: (state) => (moduleCode) => {
      // SuperAdmin status check is handled in the backend, so we trust the 'accessRights' array
      return state.accessRights.includes(moduleCode);
    },

    // New strict permission check using permissions.js
    hasModulePermission: (state) => (module) => {
      return hasModuleAccess(state.details?.role, module);
    },

    // Check if user can access a specific page
    hasPagePermission: (state) => (pagePath) => {
      return hasPageAccess(state.details?.role, pagePath);
    }
  }
});
