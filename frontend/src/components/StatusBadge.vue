<template>
  <q-chip
    :color="statusConfig.color"
    :text-color="statusConfig.textColor"
    :icon="statusConfig.icon"
    :outline="outline"
    size="sm"
    class="status-badge"
  >
    {{ statusConfig.label }}
  </q-chip>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  status: {
    type: String,
    required: true
  },
  outline: {
    type: Boolean,
    default: false
  }
});

// Comprehensive status configuration with consistent color mapping
const statusConfigs = {
  // RIS Statuses
  'Submitted': { color: 'blue', textColor: 'white', icon: 'send', label: 'Submitted' },
  'Validated': { color: 'teal', textColor: 'white', icon: 'verified', label: 'Validated' },
  'Reverted_to_Enduser': { color: 'orange', textColor: 'white', icon: 'undo', label: 'Reverted' },
  'Declined': { color: 'red', textColor: 'white', icon: 'cancel', label: 'Declined' },

  // PR Statuses
  'PR_Created': { color: 'purple', textColor: 'white', icon: 'description', label: 'PR Created' },
  'PR_Pending': { color: 'amber', textColor: 'white', icon: 'pending', label: 'PR Pending' },
  'PR_Approved': { color: 'green', textColor: 'white', icon: 'check_circle', label: 'PR Approved' },
  'VPAA_Signed_to_Procurment': { color: 'deep-purple', textColor: 'white', icon: 'approval', label: 'VPAA Signed' },

  // Procurement Statuses
  'Proceed_to_Purchase': { color: 'indigo', textColor: 'white', icon: 'shopping_cart', label: 'Proceed to Purchase' },
  'Price_Canvassing': { color: 'cyan', textColor: 'white', icon: 'price_check', label: 'Price Canvassing' },
  'Canvassing_Complete': { color: 'light-blue', textColor: 'white', icon: 'assignment_turned_in', label: 'Canvassing Done' },

  // Inspection Statuses
  'For_Inspection': { color: 'orange-7', textColor: 'white', icon: 'search', label: 'For Inspection' },
  'IAR_Submitted': { color: 'lime-8', textColor: 'white', icon: 'fact_check', label: 'IAR Submitted' },
  'Inspection_Passed': { color: 'light-green', textColor: 'white', icon: 'verified_user', label: 'Passed' },
  'Inspection_Failed': { color: 'deep-orange', textColor: 'white', icon: 'error', label: 'Failed' },

  // Item Processing Statuses
  'Items_Preparation': { color: 'blue-grey-6', textColor: 'white', icon: 'inventory_2', label: 'In Preparation' },
  'Processing': { color: 'amber-7', textColor: 'white', icon: 'autorenew', label: 'Processing' },
  'Ready_to_Issue': { color: 'yellow-8', textColor: 'black', icon: 'assignment_turned_in', label: 'Ready to Issue' },

  // Issuance Statuses
  'Issuance_of_Items': { color: 'green-6', textColor: 'white', icon: 'local_shipping', label: 'Issuance' },
  'Items_Issued': { color: 'teal-7', textColor: 'white', icon: 'check_box', label: 'Issued' },
  'Received_by_Enduser': { color: 'green', textColor: 'white', icon: 'done_all', label: 'Received' },

  // Property Statuses
  'Property_Tagged': { color: 'purple-6', textColor: 'white', icon: 'qr_code_2', label: 'Tagged' },
  'Serviceable': { color: 'green', textColor: 'white', icon: 'check_circle', label: 'Serviceable' },
  'Unserviceable': { color: 'red-7', textColor: 'white', icon: 'warning', label: 'Unserviceable' },
  'For_Disposal': { color: 'red-9', textColor: 'white', icon: 'delete_forever', label: 'For Disposal' },
  'Disposed': { color: 'grey-8', textColor: 'white', icon: 'delete', label: 'Disposed' },

  // Budget Statuses
  'Budget_Pending': { color: 'amber-6', textColor: 'white', icon: 'schedule', label: 'Budget Pending' },
  'Budget_allocated': { color: 'green-7', textColor: 'white', icon: 'account_balance_wallet', label: 'Budget Allocated' },
  'Budget_Approved': { color: 'teal-6', textColor: 'white', icon: 'verified', label: 'Budget Approved' },

  // General Statuses
  'Pending': { color: 'grey-6', textColor: 'white', icon: 'schedule', label: 'Pending' },
  'In_Progress': { color: 'blue-6', textColor: 'white', icon: 'pending', label: 'In Progress' },
  'Completed': { color: 'green', textColor: 'white', icon: 'check_circle', label: 'Completed' },
  'Cancelled': { color: 'red', textColor: 'white', icon: 'cancel', label: 'Cancelled' },
  'On_Hold': { color: 'orange', textColor: 'white', icon: 'pause_circle', label: 'On Hold' },
  'Approved': { color: 'green', textColor: 'white', icon: 'thumb_up', label: 'Approved' },
  'Rejected': { color: 'red', textColor: 'white', icon: 'thumb_down', label: 'Rejected' },

  // Default fallback
  'Unknown': { color: 'grey', textColor: 'white', icon: 'help', label: 'Unknown' }
};

const statusConfig = computed(() => {
  // Normalize status key (remove spaces, convert to proper case)
  const normalizedStatus = props.status?.replace(/\s+/g, '_');
  return statusConfigs[normalizedStatus] || statusConfigs['Unknown'];
});
</script>

<style scoped>
.status-badge {
  font-weight: 500;
  text-transform: capitalize;
}
</style>
