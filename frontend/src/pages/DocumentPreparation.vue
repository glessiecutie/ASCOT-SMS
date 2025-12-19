<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Document Preparation (RSMI & RPCI)</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchReadyRequests"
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
      @update:model-value="fetchReadyRequests"
    >
      <q-tab name="Awaiting_Delivery" label="Ready for Document Prep" />
      <q-tab name="For_Inspection" label="Sent to Inspection" />
      <q-tab name="all" label="All Requests" />
    </q-tabs>

    <!-- Requests Table -->
    <q-card flat bordered>
      <q-table
        :rows="requests"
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
            placeholder="Search RIS Number, Office, PR Number..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-chip color="primary" text-color="white" icon="description">
            {{ requests.length }} Requests
          </q-chip>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-pr_number="props">
          <q-td :props="props">
            <div class="text-weight-bold">{{ props.row.pr_number || 'N/A' }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-canvassed_total="props">
          <q-td :props="props">
            <div class="text-weight-bold">₱{{ formatMoney(props.row.canvassed_total) }}</div>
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

        <template v-slot:body-cell-documents="props">
          <q-td :props="props">
            <div class="q-gutter-xs">
              <q-badge
                v-if="props.row.rsmi_prepared"
                color="green"
                label="RSMI ✓"
              />
              <q-badge
                v-if="props.row.rpci_prepared"
                color="blue"
                label="RPCI ✓"
              />
              <q-badge
                v-if="!props.row.rsmi_prepared && !props.row.rpci_prepared"
                color="grey"
                label="Not Prepared"
              />
            </div>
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
                @click="viewRequestDetails(props.row)"
              >
                <q-tooltip>View Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Awaiting_Delivery' && !props.row.rsmi_prepared && !props.row.rpci_prepared"
                dense
                flat
                round
                color="orange"
                icon="edit_document"
                @click="openDocumentPreparation(props.row)"
              >
                <q-tooltip>Prepare RSMI & RPCI</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.rsmi_prepared && props.row.rpci_prepared && props.row.status !== 'For_Inspection'"
                dense
                flat
                round
                color="positive"
                icon="send"
                @click="moveToInspection(props.row)"
              >
                <q-tooltip>Move to Inspection</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.rsmi_id"
                dense
                flat
                round
                color="secondary"
                icon="picture_as_pdf"
                @click="viewRSMIPDF(props.row.rsmi_id)"
              >
                <q-tooltip>View RSMI PDF</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.rpci_id"
                dense
                flat
                round
                color="info"
                icon="picture_as_pdf"
                @click="viewRPCIPDF(props.row.rpci_id)"
              >
                <q-tooltip>View RPCI PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Document Preparation Dialog -->
    <q-dialog v-model="showPrepDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-orange text-white">
          <q-icon name="edit_document" />
          <div class="text-h6 q-ml-sm">Prepare RSMI & RPCI Documents</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedRequest">
            <!-- Request Header -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Request Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedRequest.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold">{{ selectedRequest.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedRequest.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Canvassed Total</div>
                      <div class="text-weight-bold">₱{{ formatMoney(selectedRequest.canvassed_total) }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Document Preparation Forms -->
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="receipt" color="green" /> RSMI Preparation
                  </div>
                  <div class="text-caption">Report of Supplies and Materials Issued</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-md">
                    <q-input
                      v-model="rsmiForm.rsmi_no"
                      label="RSMI Number *"
                      outlined
                      dense
                      :rules="[val => !!val || 'RSMI Number is required']"
                    />
                    <q-input
                      v-model="rsmiForm.date"
                      label="Date *"
                      type="date"
                      outlined
                      dense
                      :rules="[val => !!val || 'Date is required']"
                    />
                    <q-input
                      v-model="rsmiForm.issued_by_name"
                      label="Issued By (Name) *"
                      outlined
                      dense
                      :rules="[val => !!val || 'Issued by name is required']"
                    />
                    <q-input
                      v-model="rsmiForm.issued_by_position"
                      label="Issued By (Position)"
                      outlined
                      dense
                    />
                    <!-- <q-input
                      v-model="rsmiForm.received_by_name"
                      label="Received By (Name)"
                      outlined
                      dense
                    /> -->
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="inventory" color="blue" /> RPCI Preparation
                  </div>
                  <div class="text-caption">Report on Physical Count of Inventories</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-md">
                    <q-input
                      v-model="rpciForm.report_date"
                      label="Report Date *"
                      type="date"
                      outlined
                      dense
                      :rules="[val => !!val || 'Report date is required']"
                    />
                    <q-input
                      v-model="rpciForm.accountable_person"
                      label="Accountable Person *"
                      outlined
                      dense
                      :rules="[val => !!val || 'Accountable person is required']"
                    />
                    <q-input
                      v-model="rpciForm.certified_by"
                      label="Certified By"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="rpciForm.approved_by"
                      label="Approved By"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="rpciForm.verified_by"
                      label="Verified By"
                      outlined
                      dense
                    />
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Table -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Items to be Documented</div>
                  <div class="text-caption">Enter item details for RSMI and RPCI documentation</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th style="text-align: left !important;">Description</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 80px">Qty</th>
                        <th style="width: 120px">Unit Cost</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in prepItems" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td class="text-right">₱{{ formatMoney(item.actual_unit_cost || item.estimated_unit_cost) }}</td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Preparation Instructions -->
            <div class="col-12">
              <q-banner class="bg-blue-1 text-blue-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="info" color="blue" size="md" />
                </template>
                <div class="text-weight-bold">Document Preparation Instructions</div>
                <div class="q-mt-sm">
                  1. Fill out RSMI information (issuance details)<br>
                  2. Fill out RPCI information (inventory count details)<br>
                  3. Review and complete item details (stock numbers, counts, etc.)<br>
                  4. Click "Prepare Documents" to generate both RSMI and RPCI<br>
                  5. After preparation, you can move the request to Inspection
                </div>
              </q-banner>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Prepare RSMI & RPCI Documents"
            color="primary"
            icon="check"
            @click="prepareDocuments"
            :loading="submitting"
            :disable="!canPrepareDocuments"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Request Details View Dialog -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Request Details</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="viewRequest">
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ viewRequest.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold">{{ viewRequest.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ viewRequest.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Status</div>
                      <q-badge :color="getStatusColor(viewRequest.status)" :label="formatStatus(viewRequest.status)" />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12">
              <q-markup-table flat bordered dense>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>Unit</th>
                    <th>Qty</th>
                    <th>Unit Cost</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in viewRequest.items" :key="item.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.description }}</td>
                    <td>{{ item.unit }}</td>
                    <td class="text-center">{{ item.quantity_requested }}</td>
                    <td class="text-right">₱{{ formatMoney(item.actual_unit_cost || item.estimated_unit_cost) }}</td>
                    <td class="text-right text-weight-bold">
                      ₱{{ formatMoney((item.actual_unit_cost || item.estimated_unit_cost) * item.quantity_requested) }}
                    </td>
                  </tr>
                </tbody>
              </q-markup-table>
            </div>
          </div>
        </q-card-section>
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
const requests = ref([]);
const statusFilter = ref('Awaiting_Delivery');
const searchFilter = ref('');
const showPrepDialog = ref(false);
const showDetailsDialog = ref(false);
const selectedRequest = ref(null);
const viewRequest = ref(null);
const prepItems = ref([]);

const pagination = ref({
  rowsPerPage: 15
});

const rsmiForm = ref({
  rsmi_no: '',
  date: new Date().toISOString().split('T')[0],
  issued_by_name: '',
  issued_by_position: '',
  received_by_name: ''
});

const rpciForm = ref({
  report_date: new Date().toISOString().split('T')[0],
  stock_card_no: '',
  accountable_person: '',
  certified_by: '',
  approved_by: '',
  verified_by: ''
});

const columns = [
  {
    name: 'ris_number',
    label: 'RIS Number',
    field: 'ris_number',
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
    name: 'pr_number',
    label: 'PR Number',
    field: 'pr_number',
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
    name: 'canvassed_total',
    label: 'Total Cost',
    field: 'canvassed_total',
    align: 'right',
    sortable: true
  },
  {
    name: 'documents',
    label: 'Documents',
    align: 'center'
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
    style: 'width: 250px'
  }
];

// Computed
const canPrepareDocuments = computed(() => {
  return rsmiForm.value.rsmi_no &&
         rsmiForm.value.date &&
         rsmiForm.value.issued_by_name &&
         rpciForm.value.report_date &&
         rpciForm.value.accountable_person;
});

// Methods
const fetchReadyRequests = async () => {
  loading.value = true;
  try {
    let status = statusFilter.value;
    if (status === 'all') {
      status = 'Awaiting_Delivery,Documents_Prepared,For_Inspection';
    }

    const response = await api.get('/documents/ready-for-preparation', {
      params: { status }
    });

    requests.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load requests',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewRequestDetails = async (request) => {
  try {
    const response = await api.get(`/requests/ris/view/${request.id}`);
    viewRequest.value = {
      ...request,
      items: response.data.items || []
    };
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load request details',
      caption: error.response?.data?.message || error.message
    });
  }
};

const openDocumentPreparation = async (request) => {
  try {
    const response = await api.get(`/requests/ris/view/${request.id}`);
    selectedRequest.value = request;
    prepItems.value = (response.data.items || []).map(item => ({
      ...item,
      stock_number: item.stock_number || '',
      balance_per_card: item.balance_per_card || 0,
      on_hand_per_count: item.on_hand_per_count || 0,
      shortage_overage_qty: item.shortage_overage_qty || 0
    }));

    // Generate RSMI number
    const timestamp = Date.now();
    rsmiForm.value.rsmi_no = `RSMI-${timestamp}`;

    // Auto-fill Issued By fields with current user information
    rsmiForm.value.issued_by_name = userStore.details?.full_name || userStore.details?.name || userStore.details?.username || '';
    rsmiForm.value.issued_by_position = userStore.details?.position || 'Administrative Aide';

    // Auto-fill Received By (Name) with the logged-in Admin Aide's name
    rsmiForm.value.received_by_name = userStore.details?.full_name || userStore.details?.name || userStore.details?.username || '';

    // Auto-fill RPCI Accountable Person with requestor's full name if available
    rpciForm.value.accountable_person = request.requestor?.full_name || '';
    rpciForm.value.certified_by = userStore.details?.full_name || userStore.details?.name || userStore.details?.username || '';

    showPrepDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to open document preparation',
      caption: error.response?.data?.message || error.message
    });
  }
};

const prepareDocuments = async () => {
  if (!canPrepareDocuments.value) return;

  submitting.value = true;
  try {
    await api.post('/documents/prepare', {
      request_id: selectedRequest.value.id,
      rsmi: {
        ...rsmiForm.value,
        office_id: selectedRequest.value.office_id,
        fund_cluster_id: selectedRequest.value.fund_cluster_id,
        issued_by: userStore.details.id
      },
      rpci: {
        ...rpciForm.value,
        fund_cluster_id: selectedRequest.value.fund_cluster_id
      },
      items: prepItems.value.map(item => ({
        id: item.id,
        description: item.description,
        unit: item.unit,
        quantity: item.quantity_requested,
        unit_cost: item.actual_unit_cost || item.estimated_unit_cost,
        stock_number: item.stock_number,
        balance_per_card: item.balance_per_card,
        on_hand_per_count: item.on_hand_per_count,
        shortage_overage_qty: item.shortage_overage_qty
      })),
      prepared_by: userStore.details.id
    });

    $q.notify({
      type: 'positive',
      message: 'RSMI and RPCI documents prepared successfully',
      icon: 'check_circle'
    });

    showPrepDialog.value = false;
    await fetchReadyRequests();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to prepare documents',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const moveToInspection = async (request) => {
  $q.dialog({
    title: 'Move to Inspection',
    message: `Move request ${request.ris_number} to Inspection? This will make it available for the Inspector to review.`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    try {
      await api.post(`/documents/move-to-inspection/${request.id}`, {
        moved_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: 'Request moved to Inspection successfully',
        icon: 'check_circle'
      });

      await fetchReadyRequests();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to move to inspection',
        caption: error.response?.data?.message || error.message
      });
    }
  });
};

const viewRSMIPDF = (rsmiId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/rsmi/${rsmiId}`;
  window.open(url, '_blank');
};

const viewRPCIPDF = (rpciId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/rpci/${rpciId}`;
  window.open(url, '_blank');
};

const getStatusColor = (status) => {
  const colorMap = {
    'Awaiting_Delivery': 'orange',
    'Documents_Prepared': 'blue',
    'For_Inspection': 'green',
    'In_Inspection': 'purple'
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

// Lifecycle
onMounted(() => {
  fetchReadyRequests();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
