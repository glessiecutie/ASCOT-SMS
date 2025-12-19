<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Budget Office - Receipt Management</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchReceipts"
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
      @update:model-value="fetchReceipts"
    >
      <q-tab name="Sent_to_Budget" label="New Receipts" />
      <q-tab name="Received_by_Budget" label="Acknowledged" />
      <q-tab name="Completed" label="Archived" />
      <q-tab name="all" label="All Records" />
    </q-tabs>

    <!-- Summary Cards -->
    <div class="row q-col-gutter-md q-mb-md">
      <div class="col-12 col-md-3">
        <q-card flat bordered>
          <q-card-section class="bg-orange-1">
            <div class="row items-center">
              <q-icon name="inbox" size="32px" color="orange" class="q-mr-md" />
              <div>
                <div class="text-caption text-grey">Pending Acknowledgment</div>
                <div class="text-h6 text-weight-bold">{{ stats.pending }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card flat bordered>
          <q-card-section class="bg-green-1">
            <div class="row items-center">
              <q-icon name="check_circle" size="32px" color="green" class="q-mr-md" />
              <div>
                <div class="text-caption text-grey">Acknowledged</div>
                <div class="text-h6 text-weight-bold">{{ stats.acknowledged }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card flat bordered>
          <q-card-section class="bg-blue-1">
            <div class="row items-center">
              <q-icon name="archive" size="32px" color="blue" class="q-mr-md" />
              <div>
                <div class="text-caption text-grey">Archived</div>
                <div class="text-h6 text-weight-bold">{{ stats.archived }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card flat bordered>
          <q-card-section class="bg-purple-1">
            <div class="row items-center">
              <q-icon name="attach_money" size="32px" color="purple" class="q-mr-md" />
              <div>
                <div class="text-caption text-grey">Total Spending</div>
                <div class="text-h6 text-weight-bold">₱{{ formatMoney(stats.totalSpending) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Receipts Table -->
    <q-card flat bordered>
      <q-table
        :rows="receipts"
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
            placeholder="Search RIS Number, Office..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-btn
            color="primary"
            icon="file_download"
            label="Export Report"
            @click="exportReport"
            flat
          />
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
            <div class="text-caption text-grey">{{ props.row.office_name }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-total_amount="props">
          <q-td :props="props" class="text-right">
            <div class="text-weight-bold">₱{{ formatMoney(props.row.total_amount) }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-documents="props">
          <q-td :props="props">
            <q-chip
              color="blue"
              text-color="white"
              size="sm"
              icon="description"
            >
              {{ props.row.document_count }} docs
            </q-chip>
          </q-td>
        </template>

        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="formatStatus(props.row.status)"
              class="q-px-md"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-sent_date="props">
          <q-td :props="props">
            <div>{{ formatDate(props.row.sent_to_budget_at) }}</div>
            <div class="text-caption text-grey">{{ props.row.sent_by_name }}</div>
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
                @click="viewReceiptDetails(props.row)"
              >
                <q-tooltip>View Receipt Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Sent_to_Budget'"
                dense
                flat
                round
                color="green"
                icon="check"
                @click="acknowledgeReceipt(props.row)"
              >
                <q-tooltip>Acknowledge Receipt</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Received_by_Budget'"
                dense
                flat
                round
                color="blue"
                icon="archive"
                @click="archiveReceipt(props.row)"
              >
                <q-tooltip>Archive</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Receipt Details Dialog -->
    <q-dialog v-model="showDetailsDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="receipt_long" />
          <div class="text-h6 q-ml-sm">Receipt Details & Documentation</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedReceipt">
            <!-- Receipt Summary -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-h6 text-weight-bold">Receipt Summary</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedReceipt.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedReceipt.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Total Amount</div>
                      <div class="text-h6 text-weight-bold text-green">₱{{ formatMoney(selectedReceipt.total_amount) }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Status</div>
                      <q-badge :color="getStatusColor(selectedReceipt.status)" :label="formatStatus(selectedReceipt.status)" />
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Sent By</div>
                      <div>{{ selectedReceipt.sent_by_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Date Sent</div>
                      <div>{{ formatDate(selectedReceipt.sent_to_budget_at) }}</div>
                    </div>
                    <div class="col-12 col-md-3" v-if="selectedReceipt.received_by_budget_name">
                      <div class="text-caption text-grey">Acknowledged By</div>
                      <div>{{ selectedReceipt.received_by_budget_name }}</div>
                    </div>
                    <div class="col-12 col-md-3" v-if="selectedReceipt.received_by_budget_at">
                      <div class="text-caption text-grey">Date Acknowledged</div>
                      <div>{{ formatDate(selectedReceipt.received_by_budget_at) }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Breakdown -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Items Breakdown</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th>Unit</th>
                        <th>Qty</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in selectedReceipt.items" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td class="text-right">₱{{ formatMoney(item.actual_unit_cost || item.estimated_unit_cost) }}</td>
                        <td class="text-right">₱{{ formatMoney((item.actual_unit_cost || item.estimated_unit_cost) * item.quantity_requested) }}</td>
                      </tr>
                      <tr class="bg-grey-2">
                        <td colspan="5" class="text-right text-weight-bold">TOTAL:</td>
                        <td class="text-right text-weight-bold">₱{{ formatMoney(selectedReceipt.total_amount) }}</td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Receipt Documents -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Receipt Documents</div>
                  <div class="text-caption">All documents submitted with this receipt</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-sm">
                    <div class="col-12 col-md-4" v-for="doc in filteredDocuments" :key="doc.type">
                      <q-card flat bordered class="document-card">
                        <q-card-section :class="`bg-${doc.color}-2`">
                          <div class="text-weight-bold">{{ doc.label }}</div>
                          <div class="text-caption">{{ doc.number }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            :color="doc.color"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument(doc.type, doc.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Budget Notes -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-purple-1">
                  <div class="text-subtitle1 text-weight-bold">Budget Office Notes</div>
                </q-card-section>
                <q-card-section>
                  <q-input
                    v-model="budgetNotes"
                    type="textarea"
                    outlined
                    rows="4"
                    placeholder="Add notes or remarks about this receipt..."
                    :readonly="selectedReceipt.status === 'Completed'"
                  />
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Close" color="grey" v-close-popup />
          <q-btn
            v-if="selectedReceipt && selectedReceipt.status === 'Sent_to_Budget'"
            label="Acknowledge Receipt"
            color="green"
            icon="check"
            @click="confirmAcknowledgement"
            :loading="submitting"
          />
          <q-btn
            v-if="selectedReceipt && selectedReceipt.status === 'Received_by_Budget'"
            label="Archive"
            color="blue"
            icon="archive"
            @click="confirmArchive"
            :loading="submitting"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';
import { useUserStore } from 'stores/user-store';

const $q = useQuasar();
const userStore = useUserStore();

// Data
const loading = ref(false);
const submitting = ref(false);
const receipts = ref([]);
const selectedReceipt = ref(null);
const statusFilter = ref('Sent_to_Budget');
const searchFilter = ref('');
const showDetailsDialog = ref(false);
const budgetNotes = ref('');

const pagination = ref({
  rowsPerPage: 15
});

const stats = computed(() => ({
  pending: receipts.value.filter(r => r.status === 'Sent_to_Budget').length,
  acknowledged: receipts.value.filter(r => r.status === 'Received_by_Budget').length,
  archived: receipts.value.filter(r => r.status === 'Completed').length,
  totalSpending: receipts.value.reduce((sum, r) => sum + parseFloat(r.total_amount || 0), 0)
}));
// Only show documents that exist
const filteredDocuments = computed(() => {
  return (selectedReceipt.value?.documents || []).filter(doc => doc.exists);
});

const columns = [
  {
    name: 'ris_number',
    label: 'RIS Number',
    align: 'left',
    sortable: true
  },
  {
    name: 'requested_by_name',
    label: 'Requested By',
    field: 'requested_by_name',
    align: 'left',
    sortable: true
  },
  {
    name: 'total_amount',
    label: 'Total Amount',
    field: 'total_amount',
    align: 'right',
    sortable: true
  },
  {
    name: 'documents',
    label: 'Documents',
    align: 'center'
  },
  {
    name: 'sent_date',
    label: 'Date Sent',
    align: 'left',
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
    name: 'actions',
    label: 'Actions',
    align: 'center',
    style: 'width: 200px'
  }
];

// Methods
const fetchReceipts = async () => {
  loading.value = true;
  try {
    let status = statusFilter.value;
    if (status === 'all') {
      status = 'Sent_to_Budget,Received_by_Budget,Completed';
    }

    const response = await api.get('/budget/receipts', {
      params: { status }
    });

    receipts.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load receipts',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewReceiptDetails = async (receipt) => {
  try {
    loading.value = true;
    const response = await api.get(`/budget/receipt-details/${receipt.id}`);
    selectedReceipt.value = response.data;
    budgetNotes.value = response.data.budget_notes || '';
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load receipt details',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewDocument = (docType, docId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/${docType}/${docId}`;
  window.open(url, '_blank');
};

const acknowledgeReceipt = (receipt) => {
  selectedReceipt.value = receipt;
  confirmAcknowledgement();
};

const confirmAcknowledgement = async () => {
  $q.dialog({
    title: 'Acknowledge Receipt',
    message: `Confirm receipt of documents for RIS ${selectedReceipt.value.ris_number}?`,
    prompt: {
      model: budgetNotes.value,
      type: 'textarea',
      label: 'Notes (optional)',
      outlined: true
    },
    cancel: true,
    persistent: true
  }).onOk(async (notes) => {
    submitting.value = true;
    try {
      await api.post('/budget/acknowledge-receipt', {
        request_id: selectedReceipt.value.id,
        acknowledged_by: userStore.details.id,
        notes: notes
      });

      $q.notify({
        type: 'positive',
        message: 'Receipt acknowledged successfully',
        icon: 'check_circle'
      });

      showDetailsDialog.value = false;
      await fetchReceipts();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to acknowledge receipt',
        caption: error.response?.data?.message || error.message
      });
    } finally {
      submitting.value = false;
    }
  });
};

const archiveReceipt = (receipt) => {
  selectedReceipt.value = receipt;
  confirmArchive();
};

const confirmArchive = async () => {
  $q.dialog({
    title: 'Archive Receipt',
    message: `Archive receipt for RIS ${selectedReceipt.value.ris_number}? This will mark it as completed.`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    submitting.value = true;
    try {
      await api.post('/budget/archive-receipt', {
        request_id: selectedReceipt.value.id,
        archived_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: 'Receipt archived successfully',
        icon: 'archive'
      });

      showDetailsDialog.value = false;
      await fetchReceipts();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to archive receipt',
        caption: error.response?.data?.message || error.message
      });
    } finally {
      submitting.value = false;
    }
  });
};

const exportReport = () => {
  $q.notify({
    type: 'info',
    message: 'Export functionality coming soon',
    caption: 'Generate Excel/PDF reports of receipts'
  });
};

const getStatusColor = (status) => {
  const colorMap = {
    'Sent_to_Budget': 'orange',
    'Received_by_Budget': 'green',
    'Completed': 'blue'
  };
  return colorMap[status] || 'grey';
};

const formatStatus = (status) => {
  return status?.replace(/_/g, ' ') || 'Unknown';
};

const formatMoney = (amount) => {
  if (!amount) return '0.00';
  return parseFloat(amount).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

const formatDate = (dateString) => {
  if (!dateString) return '-';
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
  fetchReceipts();
});
</script>

<style scoped>
.document-card {
  height: 100%;
  transition: transform 0.2s;
}

.document-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
