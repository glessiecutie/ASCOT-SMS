<template>
  <q-page padding class="dashboard-page">
    <!-- Welcome Header -->
    <div class="welcome-header q-mb-lg">
      <div class="row items-center">
        <div class="col">
          <div class="text-h4 text-weight-bold text-primary">Welcome back, {{ userStore.details?.name || 'User' }}!</div>
          <div class="text-subtitle1 text-grey-7 q-mt-xs">
            <q-chip square color="primary" text-color="white" icon="badge" size="md">{{ formatRole(userStore.details?.role) }}</q-chip>
            <span class="q-ml-sm">{{ getCurrentDate() }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Role-Specific Dashboard Cards -->

    <!-- END USER DASHBOARD -->
    <div v-if="userStore.details?.role === 'EndUser'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="person" color="primary" size="28px" class="q-mr-sm" />My Requisitions Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div v-for="card in endUserCards" :key="card.label" class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card cursor-pointer" :class="card.class" @click="card.onClick && card.onClick()">
            <div class="dashboard-card-header">
              <q-icon :name="card.icon" size="28px" class="dashboard-card-icon" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">{{ card.label }}</div>
            <div class="dashboard-card-value">{{ card.value }}</div>
          </div>
        </div>
      </div>
      <q-card flat bordered class="q-mt-lg">
        <q-card-section>
          <div class="text-h6">Accountable Items</div>
          <q-markup-table dense flat bordered>
            <thead>
              <tr>
                <th>Description</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in accountableItems" :key="item.id">
                <td>{{ item.description }}</td>
                <td>
                  <q-badge :color="getStatusColor(item.status)">{{ item.status }}</q-badge>
                </td>
              </tr>
            </tbody>
          </q-markup-table>
        </q-card-section>
      </q-card>
      <q-card class="q-mt-lg action-card">
        <q-card-section>
          <div class="text-h6 text-weight-bold q-mb-md">Quick Actions</div>
          <div class="row q-col-gutter-sm">
            <div class="col-12 col-sm-6">
              <q-btn unelevated color="primary" icon="add" label="Submit New RIS" class="full-width" @click="goToPage('/ris/submit')" />
            </div>
            <div class="col-12 col-sm-6">
              <q-btn outline color="primary" icon="list_alt" label="View My Requests" class="full-width" @click="goToPage('/ris/list')" />
            </div>
          </div>
        </q-card-section>
      </q-card>
    </div>

    <!-- SPMU HEAD DASHBOARD -->
    <div v-if="userStore.details?.role === 'SPMU_Head'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="verified" color="primary" size="28px" class="q-mr-sm" />SPMU Workflow Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div v-for="card in spmuCards" :key="card.label" class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card cursor-pointer" :class="card.class" @click="card.onClick && card.onClick()">
            <div class="dashboard-card-header">
              <q-icon :name="card.icon" size="28px" class="dashboard-card-icon" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">{{ card.label }}</div>
            <div class="dashboard-card-value">{{ card.value }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ADMIN AIDE DASHBOARD -->
    <div v-if="userStore.details?.role === 'AdminAide'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="assignment" color="primary" size="28px" class="q-mr-sm" />Document Preparation Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-6 col-lg-4 q-mb-md">
          <div class="dashboard-card dashboard-card-blue cursor-pointer" @click="goToPage('/pr/preparation')">
            <div class="dashboard-card-header">
              <q-icon name="shopping_cart" size="28px" class="dashboard-card-icon text-primary" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">PR Preparation Queue</div>
            <div class="dashboard-card-value">{{ prPending }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">Purchase requests to prepare</div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-lg-4 q-mb-md">
          <div class="dashboard-card dashboard-card-cyan cursor-pointer" @click="goToPage('/documents/preparation')">
            <div class="dashboard-card-header">
              <q-icon name="description" size="28px" class="dashboard-card-icon text-info" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Documents Pending</div>
            <div class="dashboard-card-value">{{ documentsPending }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">RSMI & RPCI preparation</div>
          </div>
        </div>
      </div>
    </div>

    <!-- VPAA DASHBOARD -->
    <div v-if="userStore.details?.role === 'VPAA'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="approval" color="primary" size="28px" class="q-mr-sm" />PR Approval Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-blue cursor-pointer" @click="goToPage('/vpaa/approval')">
            <div class="dashboard-card-header">
              <q-icon name="assignment_turned_in" size="28px" class="dashboard-card-icon text-primary" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Purchase Requests Awaiting Approval</div>
            <div class="dashboard-card-value">{{ pendingApprovals }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">Click to review and approve</div>
          </div>
        </div>
      </div>
    </div>

    <!-- PROCUREMENT DASHBOARD -->
    <div v-if="userStore.details?.role === 'Procurement'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="price_check" color="primary" size="28px" class="q-mr-sm" />Procurement Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-cyan cursor-pointer" @click="goToPage('/procurement/canvassing')">
            <div class="dashboard-card-header">
              <q-icon name="request_quote" size="28px" class="dashboard-card-icon text-info" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Price Canvassing Queue</div>
            <div class="dashboard-card-value">{{ canvassingPending }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">PRs awaiting price quotations</div>
          </div>
        </div>
      </div>
    </div>

    <!-- INSPECTOR DASHBOARD -->
    <div v-if="userStore.details?.role === 'Inspector'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="fact_check" color="primary" size="28px" class="q-mr-sm" />Inspection Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-yellow cursor-pointer" @click="goToPage('/inspector/receiving')">
            <div class="dashboard-card-header">
              <q-icon name="inventory" size="28px" class="dashboard-card-icon text-orange" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Items Awaiting Inspection</div>
            <div class="dashboard-card-value">{{ inspectionPending }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">Deliveries ready for IAR</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ADMIN OFFICER DASHBOARD -->
    <div v-if="userStore.details?.role === 'AdminOfficer'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="admin_panel_settings" color="primary" size="28px" class="q-mr-sm" />Property Management Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-green cursor-pointer" @click="goToPage('/admin/property-tagging')">
            <div class="dashboard-card-header">
              <q-icon name="qr_code_2" size="28px" class="dashboard-card-icon text-positive" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Property Tagging Queue</div>
            <div class="dashboard-card-value">{{ taggingPending }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">Items awaiting tags</div>
          </div>
        </div>
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-red cursor-pointer" @click="goToPage('/admin/unserviceable-property')">
            <div class="dashboard-card-header">
              <q-icon name="delete_sweep" size="28px" class="dashboard-card-icon text-negative" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Unserviceable Items</div>
            <div class="dashboard-card-value">{{ disposalReports }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">IIRUP & WMR reports</div>
          </div>
        </div>
      </div>
    </div>

    <!-- BUDGET OFFICER DASHBOARD -->
    <div v-if="userStore.details?.role === 'Budget'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="receipt_long" color="primary" size="28px" class="q-mr-sm" />Budget Office Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-4 col-lg-3 q-mb-md">
          <div class="dashboard-card dashboard-card-purple cursor-pointer" @click="goToPage('/budget/receipts')">
            <div class="dashboard-card-header">
              <q-icon name="account_balance_wallet" size="28px" class="dashboard-card-icon text-purple" />
              <q-btn flat round dense icon="fullscreen" size="sm" class="dashboard-card-expand" @click.stop />
            </div>
            <div class="dashboard-card-label">Receipt Management Queue</div>
            <div class="dashboard-card-value">{{ budgetAllocations }}</div>
            <div class="text-caption text-grey-6 q-mt-xs">Documents awaiting receipt processing</div>
          </div>
        </div>
      </div>
    </div>

    <!-- SUPER ADMIN DASHBOARD -->
    <div v-if="userStore.details?.role === 'SuperAdmin'" class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="admin_panel_settings" color="primary" size="28px" class="q-mr-sm" />System Overview
      </div>
      <div class="row q-col-gutter-md">
        <div class="col-12 col-md-3">
          <q-card class="stat-card stat-card-primary">
            <q-card-section>
              <q-icon name="edit_note" size="32px" class="text-primary" />
              <div class="text-h5 text-weight-bold q-mt-sm">{{ myRequests }}</div>
              <div class="text-subtitle2 text-grey-7">Total RIS</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-md-3">
          <q-card class="stat-card stat-card-warning">
            <q-card-section>
              <q-icon name="pending_actions" size="32px" class="text-orange" />
              <div class="text-h5 text-weight-bold q-mt-sm">{{ pendingApprovals }}</div>
              <div class="text-subtitle2 text-grey-7">Pending PRs</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-md-3">
          <q-card class="stat-card stat-card-info">
            <q-card-section>
              <q-icon name="inventory" size="32px" class="text-info" />
              <div class="text-h5 text-weight-bold q-mt-sm">{{ readyToIssue }}</div>
              <div class="text-subtitle2 text-grey-7">Ready to Issue</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-md-3">
          <q-card class="stat-card stat-card-success">
            <q-card-section>
              <q-icon name="check_circle" size="32px" class="text-positive" />
              <div class="text-h5 text-weight-bold q-mt-sm">{{ completedRequests }}</div>
              <div class="text-subtitle2 text-grey-7">Completed</div>
            </q-card-section>
          </q-card>
        </div>
      </div>
    </div>

    <q-dialog v-model="showModal">
      <q-card style="min-width:600px; max-width:900px;">
        <q-card-section class="bg-primary text-white">
          <div class="text-h6">{{ modalTitle }}</div>
        </q-card-section>
        <q-card-section>
          <q-table :rows="modalRows" :columns="modalColumns" row-key="id" dense flat bordered :rows-per-page-options="[10, 25, 50]" />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Close" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { api } from 'boot/axios';
import { useUserStore } from 'stores/user-store';

const userStore = useUserStore();
const router = useRouter();

// Statistics
const endUserCards = ref([
  { label: 'My Items', value: 0, class: 'dashboard-card-blue', icon: 'description', onClick: () => openModal('myRequests') },
  { label: 'Pending Requests', value: 0, class: 'dashboard-card-yellow', icon: 'pending_actions', onClick: () => openModal('pendingRequests') },
  { label: 'Declined Requests', value: 0, class: 'dashboard-card-red', icon: 'cancel', onClick: () => openModal('declinedRequests') },
  { label: 'In Progress Requests', value: 0, class: 'dashboard-card-cyan', icon: 'autorenew', onClick: () => openModal('inProgressRequests') },
  { label: 'Completed Requests', value: 0, class: 'dashboard-card-green', icon: 'check_circle', onClick: () => openModal('completedRequests') }
]);
const accountableItems = ref([]);
function getStatusColor(status) {
  if (status === 'transferred') return 'orange';
  if (status === 'returned') return 'green';
  return 'blue';
}
const pendingApprovals = ref(0);
const readyToIssue = ref(0);
const validationQueue = ref(0);
const processingQueue = ref(0);
const prPending = ref(0);
const documentsPending = ref(0);
const canvassingPending = ref(0);
const inspectionPending = ref(0);
const taggingPending = ref(0);
const disposalReports = ref(0);
const budgetAllocations = ref(0);

// Modal
const showModal = ref(false);
const modalTitle = ref('');
const modalRows = ref([]);
const modalColumns = ref([]);

const spmuCards = ref([
  { label: 'Validation Queue', value: 0, class: 'dashboard-card-blue', icon: 'pending_actions', onClick: () => goToPage('/spmu/validation') },
  { label: 'Processing Queue', value: 0, class: 'dashboard-card-yellow', icon: 'inventory_2', onClick: () => goToPage('/spmu/item-processing') },
  { label: 'Ready for Issuance', value: 0, class: 'dashboard-card-green', icon: 'task_alt', onClick: () => goToPage('/spmu/final-issuance') }
]);


// Helper Functions
function formatRole(role) {
  const roleMap = {
    'SuperAdmin': 'Super Administrator',
    'EndUser': 'End User',
    'SPMU_Head': 'SPMU Head',
    'AdminAide': 'Administrative Aide',
    'VPAA': 'Vice President for Academic Affairs',
    'Procurement': 'Procurement Officer',
    'Inspector': 'Inspector',
    'AdminOfficer': 'Administrative Officer',
    'Budget': 'Budget Officer'
  };
  return roleMap[role] || role;
}

function getCurrentDate() {
  const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
  return new Date().toLocaleDateString('en-US', options);
}

function goToPage(path) {
  router.push(path);
}

function toLabel(key) {
  return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

async function openModal(type) {
  showModal.value = true;
  let endpoint = '';
  const userId = userStore.details?.id;

  switch (type) {
    case 'pendingApprovals':
      endpoint = '/dashboard/pending-approvals';
      modalTitle.value = 'Pending Approvals';
      break;
    case 'readyToIssue':
      endpoint = '/dashboard/ready-to-issue';
      modalTitle.value = 'Ready to Issue';
      break;
    case 'budgetAllocations':
      endpoint = '/dashboard/budget-approval';
      modalTitle.value = 'Budget Approval';
      break;
    case 'disposalReports':
      endpoint = '/dashboard/disposal-reports';
      modalTitle.value = 'Disposal Reports';
      break;
    case 'myRequests':
      endpoint = `/dashboard/my-requests${userId ? `?user_id=${userId}` : ''}`;
      modalTitle.value = 'My Requests';
      break;
    case 'pendingRequests':
      endpoint = `/dashboard/pending-requests${userId ? `?user_id=${userId}` : ''}`;
      modalTitle.value = 'Pending Requests';
      break;
    case 'declinedRequests':
      endpoint = `/dashboard/declined-requests${userId ? `?user_id=${userId}` : ''}`;
      modalTitle.value = 'Declined Requests';
      break;
    case 'inProgressRequests':
      endpoint = `/dashboard/in-progress-requests${userId ? `?user_id=${userId}` : ''}`;
      modalTitle.value = 'In Progress Requests';
      break;
    case 'completedRequests':
      endpoint = `/dashboard/completed-requests${userId ? `?user_id=${userId}` : ''}`;
      modalTitle.value = 'Completed Requests';
      break;
  }

  const rows = await fetchList(endpoint);
  modalRows.value = rows;

  if (rows.length > 0) {
    modalColumns.value = Object.keys(rows[0]).map(key => ({
      name: key,
      label: toLabel(key),
      field: key,
      align: 'left',
      sortable: true
    }));
  } else {
    modalColumns.value = [];
  }
}

async function fetchList(endpoint) {
  try {
    const response = await api.get(endpoint);
    return response.data || [];
  } catch (error) {
    console.error('Error fetching list:', error);
    return [];
  }
}

async function fetchDashboardStats() {
  try {
    const userId = userStore.details?.id;
    if (userStore.details?.role === 'EndUser') {
      const res = await api.get(`/dashboard/stats${userId ? `?user_id=${userId}` : ''}`);
      const data = res.data;
      endUserCards.value[0].value = data.myRequests;
      endUserCards.value[1].value = data.pendingRequests || 0; // If you want to show pending, add backend support
      endUserCards.value[2].value = data.declinedRequests;
      endUserCards.value[3].value = data.inProgressRequests || 0; // If you want to show in progress, add backend support
      endUserCards.value[4].value = data.completedRequests;
      // accountableItems.value = data.accountableItems; // Only if backend provides it
    } else {
      // fallback to old stats for other roles
      const res = await api.get(`/dashboard/stats${userId ? `?user_id=${userId}` : ''}`);
      const stats = res.data;
      pendingApprovals.value = stats.pendingApprovals || 0;
      readyToIssue.value = stats.readyToIssue || 0;
      validationQueue.value = stats.validationQueue || 0;
      processingQueue.value = stats.processingQueue || 0;
      prPending.value = stats.prPending || 0;
      documentsPending.value = stats.documentsPending || 0;
      canvassingPending.value = stats.canvassingPending || 0;
      inspectionPending.value = stats.inspectionPending || 0;
      taggingPending.value = stats.taggingPending || 0;
      disposalReports.value = stats.disposalReports || 0;
      budgetAllocations.value = stats.budgetAllocations || 0;
    }
  } catch (error) {
    console.error('Failed to fetch dashboard stats:', error);
  }
}

async function fetchSpmuDashboardCounts() {
  try {
    const res = await api.get('/spmu/dashboard-counts');
    const data = res.data;
    spmuCards.value[0].value = data.validation;
    spmuCards.value[1].value = data.processing;
    spmuCards.value[2].value = data.finalIssuance;
  } catch (error) {
    console.error('Failed to fetch SPMU dashboard counts:', error);
  }
}

onMounted(() => {
  if (userStore.details?.role === 'SPMU_Head') {
    fetchSpmuDashboardCounts();
    return;
  }
  fetchDashboardStats();
});
</script>

<style scoped>
.dashboard-page {
  background: #f5f7fa;
  min-height: 100vh;
}

.welcome-header {
  background: white;
  padding: 24px;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}

.dashboard-content {
  animation: fadeIn 0.4s ease-in;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.stat-card {
  transition: all 0.3s ease;
  border-left: 4px solid transparent;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
}

.stat-card-primary {
  border-left-color: var(--q-primary);
}

.stat-card-primary:hover {
  box-shadow: 0 8px 16px rgba(33, 150, 243, 0.2);
}

.stat-card-info {
  border-left-color: var(--q-info);
}

.stat-card-info:hover {
  box-shadow: 0 8px 16px rgba(0, 188, 212, 0.2);
}

.stat-card-warning {
  border-left-color: var(--q-warning);
}

.stat-card-warning:hover {
  box-shadow: 0 8px 16px rgba(255, 152, 0, 0.2);
}

.stat-card-success {
  border-left-color: var(--q-positive);
}

.stat-card-success:hover {
  box-shadow: 0 8px 16px rgba(76, 175, 80, 0.2);
}

.stat-card-negative {
  border-left-color: var(--q-negative);
}

.stat-card-negative:hover {
  box-shadow: 0 8px 16px rgba(244, 67, 54, 0.2);
}

.stat-card-purple {
  border-left-color: #9c27b0;
}

.stat-card-purple:hover {
  box-shadow: 0 8px 16px rgba(156, 39, 176, 0.2);
}

.action-card {
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}

.cursor-pointer {
  cursor: pointer;
}
/* Dashboard Card Standard Design */
.dashboard-cards-row {
  align-items: stretch;
}
  .dashboard-card {
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    padding: 16px 16px 14px 16px;
    background: #f7f8fa;
    min-height: 120px;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    position: relative;
    transition: box-shadow 0.2s, transform 0.2s;
    margin-bottom: 0;
  }
  .dashboard-card:hover {
    box-shadow: 0 6px 18px rgba(0,0,0,0.13);
    transform: translateY(-2px) scale(1.02);
  }
.dashboard-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.dashboard-card-icon {
  opacity: 0.85;
}
.dashboard-card-expand {
  opacity: 0.6;
  margin-left: 6px;
}
.dashboard-card-label {
  font-size: 1.08rem;
  font-weight: 600;
  margin-bottom: 6px;
  color: #222b45;
}
.dashboard-card-value {
  font-size: 1.35rem;
  font-weight: 700;
  color: #1a73e8;
  letter-spacing: 0.5px;
}
/* Color Variants */
.dashboard-card-blue {
  background: #e3e8fd;
}
.dashboard-card-green {
  background: #d2f5e3;
}
.dashboard-card-yellow {
  background: #fff5d1;
}
.dashboard-card-red {
  background: #ffe0e3;
}
.dashboard-card-cyan {
  background: #d6f3f7;
}
</style>
