<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">VPAA - Purchase Request Approval</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchPendingPRs"
        :loading="loading"
      >
        <q-tooltip>Refresh</q-tooltip>
      </q-btn>
    </div>

    <!-- Status Filter Tabs -->
    <q-tabs
      v-model="statusFilter"
      dense
      class="text-grey q-mb-md"
      active-color="primary"
      indicator-color="primary"
      align="left"
      narrow-indicator
      @update:model-value="fetchPendingPRs"
    >
      <q-tab name="Pending_Approval" label="Pending Approval" />
      <q-tab name="Approved" label="Approved" />
      <q-tab name="Declined" label="Declined" />
      <q-tab name="all" label="All PRs" />
    </q-tabs>

    <!-- PRs Table -->
    <q-card flat bordered>
      <q-table
        :rows="purchaseRequests"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        :filter="searchFilter"
        flat
        bordered
      >
        <template v-slot:top>
          <q-input
            v-model="searchFilter"
            outlined
            dense
            debounce="300"
            placeholder="Search PR Number, Office, Purpose..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-chip color="primary" text-color="white" icon="shopping_cart">
            {{ purchaseRequests.length }} Purchase Requests
          </q-chip>
        </template>

        <template v-slot:body-cell-pr_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.pr_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="props.row.status.replace('_', ' ')"
              class="q-px-md"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-total_amount="props">
          <q-td :props="props">
            <div class="text-weight-bold">₱{{ formatMoney(props.row.total_amount) }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-created_at="props">
          <q-td :props="props">
            {{ formatDate(props.row.created_at) }}
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <div class="q-gutter-sm">
              <q-btn
                dense
                flat
                round
                color="primary"
                icon="visibility"
                @click="viewPRDetails(props.row)"
              >
                <q-tooltip>Review PR</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Pending_Approval'"
                dense
                flat
                round
                color="positive"
                icon="check_circle"
                @click="openApprovalDialog(props.row, 'approve')"
              >
                <q-tooltip>Approve PR</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Pending_Approval'"
                dense
                flat
                round
                color="negative"
                icon="cancel"
                @click="openApprovalDialog(props.row, 'decline')"
              >
                <q-tooltip>Decline PR</q-tooltip>
              </q-btn>

              <q-btn
                dense
                flat
                round
                color="secondary"
                icon="picture_as_pdf"
                @click="viewPRPDF(props.row.id)"
              >
                <q-tooltip>View PR PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- PR Details Dialog -->
    <q-dialog v-model="showPRDialog" maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Purchase Request Details</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedPR">
            <!-- PR Header Information -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Purchase Request Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedPR.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Status</div>
                      <q-badge :color="getStatusColor(selectedPR.status)" :label="selectedPR.status" />
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Created Date</div>
                      <div>{{ formatDate(selectedPR.created_at) }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Prepared By</div>
                      <div>{{ selectedPR.prepared_by_name || 'N/A' }}</div>
                    </div>
                    <div v-if="selectedPR.status === 'Declined'"  class="col-12 col-md-12">
                      <div class="text-caption text-grey">Remarks</div>
                      <div>{{ selectedPR.remarks || 'N/A' }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- RIS Information -->
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Related RIS Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-sm">
                    <div><strong>RIS Number:</strong> {{ selectedPR.ris_number }}</div>
                    <div><strong>Office:</strong> {{ selectedPR.office_name }}</div>
                    <div><strong>Fund Cluster:</strong> {{ selectedPR.fund_cluster }}</div>
                    <div><strong>Requested By:</strong> {{ selectedPR.requested_by_name }}</div>
                    <div><strong>Purpose:</strong> {{ selectedPR.purpose }}</div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Procurement Details -->
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Procurement Details</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-sm">
                    <div><strong>Mode of Procurement:</strong> {{ selectedPR.mode_of_procurement || 'N/A' }}</div>
                    <div><strong>Supplier:</strong> {{ selectedPR.supplier_name || 'To be determined' }}</div>
                    <div><strong>Delivery Terms:</strong> {{ selectedPR.delivery_terms || 'N/A' }}</div>
                    <div><strong>Payment Terms:</strong> {{ selectedPR.payment_terms || 'N/A' }}</div>
                    <div v-if="selectedPR.remarks"><strong>Remarks:</strong> {{ selectedPR.remarks }}</div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Table -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-purple-1">
                  <div class="text-subtitle1 text-weight-bold">Request Items</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th>Description</th>
                        <th>Specification</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 80px">Qty</th>
                        <th style="width: 120px">Est. Unit Cost</th>
                        <th style="width: 120px">Canvassed Cost</th>
                        <th style="width: 120px">Total Cost</th>
                        <th style="width: 100px">Form Type</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in selectedPR.items" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td>{{ item.specification }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td class="text-right">₱{{ formatMoney(item.estimated_unit_cost) }}</td>
                        <td class="text-right">₱{{ formatMoney(item.canvassed_unit_cost) }}</td>
                        <td class="text-right text-weight-bold">
                          ₱{{ formatMoney((item.canvassed_unit_cost || item.estimated_unit_cost) * item.quantity_requested) }}
                        </td>
                        <td class="text-center">
                          <q-badge :color="getFormTypeColor(item.form_type)" :label="item.form_type || 'N/A'" />
                        </td>
                      </tr>
                    </tbody>
                    <tfoot>
                      <tr>
                        <td colspan="7" class="text-right text-weight-bold text-h6">Grand Total:</td>
                        <td class="text-right text-weight-bold text-primary text-h6">
                          ₱{{ formatMoney(selectedPR.total_amount) }}
                        </td>
                        <td></td>
                      </tr>
                    </tfoot>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Close" color="grey" v-close-popup />
          <q-btn
            v-if="selectedPR?.status === 'Pending_Approval'"
            label="Decline PR"
            color="negative"
            icon="cancel"
            @click="openApprovalDialog(selectedPR, 'decline'); showPRDialog = false"
          />
          <q-btn
            v-if="selectedPR?.status === 'Pending_Approval'"
            label="Approve & Forward to Procurement"
            color="positive"
            icon="check_circle"
            @click="openApprovalDialog(selectedPR, 'approve'); showPRDialog = false"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Approval/Decline Decision Dialog -->
    <q-dialog v-model="showApprovalDialog" persistent>
      <q-card style="min-width: 500px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            {{ approvalAction === 'approve' ? 'Approve Purchase Request' : 'Decline Purchase Request' }}
          </div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">PR Number:</div>
            <div class="text-h6 text-primary">{{ selectedPR?.pr_number }}</div>
          </div>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">Total Amount:</div>
            <div class="text-h6">₱{{ formatMoney(selectedPR?.total_amount) }}</div>
          </div>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">Office:</div>
            <div>{{ selectedPR?.office_name }}</div>
          </div>

          <q-separator class="q-my-md" />

          <!-- Approval Checklist -->
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold q-mb-sm">Verification:</div>
            <q-checkbox
              v-model="budgetAvailable"
              label="Budget is available for this procurement"
              color="primary"
            />
            <q-checkbox
              v-model="costsReasonable"
              label="Costs are reasonable and justified"
              color="primary"
            />
            <q-checkbox
              v-model="documentsComplete"
              label="All required documents are complete"
              color="primary"
            />
            <q-checkbox
              v-if="approvalAction === 'approve'"
              v-model="proceedToProcurement"
              label="Ready to proceed with procurement process"
              color="primary"
            />
          </div>

          <q-input
            v-model="approvalRemarks"
            type="textarea"
            outlined
            label="Remarks / Notes"
            :hint="approvalAction === 'approve' ? 'Optional: Add approval notes' : 'Required: Specify reason for declining'"
            :rules="approvalAction === 'decline' ? [val => !!val || 'Remarks required for declining'] : []"
            rows="3"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            :label="approvalAction === 'approve' ? 'Approve & Forward' : 'Decline PR'"
            :color="approvalAction === 'approve' ? 'positive' : 'negative'"
            @click="submitApproval"
            :disable="!canSubmitApproval"
            :loading="submitting"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';
import { useUserStore } from 'stores/user-store';

const $q = useQuasar();
const userStore = useUserStore();

// Data
const loading = ref(false);
const submitting = ref(false);
const purchaseRequests = ref([]);
const statusFilter = ref('Pending_Approval');
const searchFilter = ref('');
const showPRDialog = ref(false);
const showApprovalDialog = ref(false);
const selectedPR = ref(null);
const approvalAction = ref('approve'); // 'approve' or 'decline'
const approvalRemarks = ref('');
const budgetAvailable = ref(false);
const costsReasonable = ref(false);
const documentsComplete = ref(false);
const proceedToProcurement = ref(false);

const pagination = ref({
  rowsPerPage: 15
});

const columns = [
  {
    name: 'pr_number',
    label: 'PR Number',
    field: 'pr_number',
    align: 'left',
    sortable: true
  },
  {
    name: 'requestor',
    label: 'Requestor',
    field: 'requestor',
    align: 'left',
    format: (val) => val.full_name || 'N/A',
    sortable: true
  },
  {
    name: 'ris_number',
    label: 'RIS Number',
    field: 'ris_number',
    align: 'left',
    sortable: true
  },
  {
    name: 'office_name',
    label: 'Office',
    field: 'office_name',
    align: 'left',
    sortable: true
  },
  {
    name: 'purpose',
    label: 'Purpose',
    field: 'purpose',
    align: 'left',
    style: 'max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;'
  },
  {
    name: 'total_amount',
    label: 'Total Amount',
    field: 'total_amount',
    align: 'right',
    sortable: true
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'center',
    sortable: true
  },
  {
    name: 'created_at',
    label: 'Date Created',
    field: 'created_at',
    align: 'center',
    sortable: true
  },
  {
    name: 'actions',
    label: 'Actions',
    align: 'center',
    style: 'width: 200px'
  }
];

// Computed
const canSubmitApproval = computed(() => {
  if (approvalAction.value === 'approve') {
    return budgetAvailable.value && costsReasonable.value && documentsComplete.value && proceedToProcurement.value;
  } else {
    return budgetAvailable.value && costsReasonable.value && documentsComplete.value && approvalRemarks.value.trim().length > 0;
  }
});

// Methods
const fetchPendingPRs = async () => {
  loading.value = true;
  try {
    const status = statusFilter.value === 'all' ? 'Pending_Approval,Approved,Declined' : statusFilter.value;
    const response = await api.get('/requests/pr/list', {
      params: {
        status,
        division: userStore.details?.role === 'VPAA' ? 'academic' : 'admin'
      }
    });

    // Fetch full details for each PR
    const prsWithDetails = await Promise.all(
      response.data.map(async (pr) => {
        try {
          const detailsResponse = await api.get(`/requests/pr/details/${pr.id}`);
          const details = detailsResponse.data;

          // Calculate total amount
          const totalAmount = details.items.reduce((sum, item) => {
            const cost = parseFloat(item.canvassed_unit_cost || item.estimated_unit_cost || 0);
            const qty = parseInt(item.quantity_requested || 0);
            return sum + (cost * qty);
          }, 0);

          return {
            ...pr,
            ...details.pr,
            ris_number: details.request?.ris_number || 'N/A',
            office_name: details.office?.name || 'N/A',
            fund_cluster: details.request?.fund_cluster || 'N/A',
            purpose: details.purpose || 'N/A',
            requested_by_name: details.requestor?.full_name || 'N/A',
            prepared_by_name: 'Admin Aide',
            items: details.items || [],
            total_amount: totalAmount
          };
        } catch (error) {
          console.error(`Error fetching PR ${pr.id} details:`, error);
          return {
            ...pr,
            items: [],
            total_amount: 0
          };
        }
      })
    );

    purchaseRequests.value = prsWithDetails;
  } catch (error) {
    console.error('Error fetching PRs:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load Purchase Requests',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewPRDetails = (pr) => {
  selectedPR.value = pr;
  showPRDialog.value = true;
};

const viewPRPDF = (prId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/pr/${prId}`;
  window.open(url, '_blank');
};

const openApprovalDialog = (pr, action) => {
  selectedPR.value = pr;
  approvalAction.value = action;
  approvalRemarks.value = '';
  budgetAvailable.value = false;
  costsReasonable.value = false;
  documentsComplete.value = false;
  proceedToProcurement.value = false;
  showApprovalDialog.value = true;
};

const submitApproval = async () => {
  if (!canSubmitApproval.value) return;

  submitting.value = true;
  try {
    const endpoint = approvalAction.value === 'approve'
      ? `/pr/approve/${selectedPR.value.id}`
      : `/pr/decline/${selectedPR.value.id}`;

    await api.post(endpoint, {
      approved_by: userStore.details.id,
      remarks: approvalRemarks.value
    });

    $q.notify({
      type: 'positive',
      message: approvalAction.value === 'approve'
        ? 'PR approved and forwarded to Procurement'
        : 'PR declined and returned to SPMU Head',
      icon: approvalAction.value === 'approve' ? 'check_circle' : 'cancel'
    });

    showApprovalDialog.value = false;
    await fetchPendingPRs();
  } catch (error) {
    console.error('Error processing approval:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to process approval',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const getStatusColor = (status) => {
  const colorMap = {
    'Pending_Approval': 'orange',
    'Approved': 'green',
    'Declined': 'red',
    'Completed': 'positive'
  };
  return colorMap[status] || 'grey';
};

const getFormTypeColor = (formType) => {
  const colorMap = {
    'RSMI': 'blue',
    'ICS': 'purple',
    'PAR': 'teal'
  };
  return colorMap[formType] || 'grey';
};

const formatMoney = (amount) => {
  if (!amount) return '0.00';
  return parseFloat(amount).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

// Lifecycle
onMounted(() => {
  fetchPendingPRs();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
