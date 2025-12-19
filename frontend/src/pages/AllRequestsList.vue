<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">All Requests</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchAllRequests"
        :loading="loading"
      >
        <q-tooltip>Refresh</q-tooltip>
      </q-btn>
    </div>

    <!-- Filter Section -->
    <q-card flat bordered class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-md-3">
            <q-input
              v-model="filters.search"
              outlined
              dense
              placeholder="Search RIS Number..."
              clearable
              @update:model-value="applyFilters"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>

          <div class="col-12 col-md-3">
            <q-select
              v-model="filters.fundCluster"
              :options="fundClusterOptions"
              label="Filter by Fund Cluster"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="applyFilters"
            />
          </div>

          <div class="col-12 col-md-3">
            <q-select
              v-model="filters.status"
              :options="statusOptions"
              label="Filter by Status"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="applyFilters"
            />
          </div>
        </div>

        <div class="row q-mt-sm">
          <q-btn
            flat
            dense
            color="primary"
            icon="filter_alt_off"
            label="Clear All Filters"
            @click="clearFilters"
            v-if="hasActiveFilters"
          />
        </div>
      </q-card-section>
    </q-card>

    <!-- Division Filter Tabs -->
    <div class="q-mb-md">
      <q-tabs v-model="selectedDivision" dense align="left" class="text-primary">
        <q-tab name="academic" label="Academics" />
        <q-tab name="admin" label="Admin" />
      </q-tabs>
    </div>
    <!-- Requests Table -->
    <q-card flat bordered>
      <q-table
        :rows="filteredRequestsByDivision"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        flat
        bordered
      >
        <template v-slot:top>
          <q-space />
          <q-chip color="primary" text-color="white" icon="inventory_2">
            {{ filteredRequestsByDivision.length }} Request{{ filteredRequestsByDivision.length !== 1 ? 's' : '' }}
          </q-chip>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary cursor-pointer" @click="viewRequestDetails(props.row)">
              {{ props.row.ris_number }}
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-office="props">
          <q-td :props="props">
            <div>{{ props.row.office_name }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-fund_cluster="props">
          <q-td :props="props">
            <q-badge color="blue-grey" :label="props.row.fund_cluster_display || props.row.fund_cluster" />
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

        <template v-slot:body-cell-progress="props">
          <q-td :props="props">
            <div class="column q-gutter-xs">
              <div class="text-caption text-weight-bold">{{ getProgressText(props.row.status) }}</div>
              <q-linear-progress
                :value="getProgressPercentage(props.row.status)"
                :color="getStatusColor(props.row.status)"
                size="8px"
                rounded
              />
              <div class="text-caption text-grey-7">
                {{ Math.round(getProgressPercentage(props.row.status) * 100) }}% Complete
              </div>
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-created_at="props">
          <q-td :props="props">
            <div>{{ formatDate(props.row.created_at) }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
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
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Request Details Dialog -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Request Details - {{ selectedRequest?.ris_number }}</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section v-if="selectedRequest" class="q-pa-md">
          <!-- Request Header Info -->
          <div class="row q-col-gutter-md q-mb-lg">
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Request Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold">{{ selectedRequest.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedRequest.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Fund Cluster</div>
                      <q-badge color="blue-grey" :label="selectedRequest.fund_cluster_display || selectedRequest.fund_cluster" />
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Date Submitted</div>
                      <div>{{ formatDate(selectedRequest.created_at) }}</div>
                    </div>
                    <div class="col-12">
                      <div class="text-caption text-grey">Purpose</div>
                      <div>{{ selectedRequest.purpose }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Status & Progress -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Current Status & Progress</div>
                </q-card-section>
                <q-card-section>
                  <div class="row items-center q-col-gutter-md">
                    <div class="col-12 col-md-4">
                      <div class="text-caption text-grey q-mb-sm">Current Status</div>
                      <q-badge
                        :color="getStatusColor(selectedRequest.status)"
                        :label="formatStatus(selectedRequest.status)"
                        class="q-px-md q-py-sm"
                        style="font-size: 14px;"
                      />
                    </div>
                    <div class="col-12 col-md-8">
                      <div class="text-caption text-grey q-mb-sm">Progress: {{ getProgressText(selectedRequest.status) }}</div>
                      <q-linear-progress
                        :value="getProgressPercentage(selectedRequest.status)"
                        :color="getStatusColor(selectedRequest.status)"
                        size="20px"
                        rounded
                      />
                      <div class="text-center text-weight-bold q-mt-sm">
                        {{ Math.round(getProgressPercentage(selectedRequest.status) * 100) }}% Complete
                      </div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>
          <!-- Uploaded Files -->
          <div v-if="selectedRequest.files && selectedRequest.files.length" class="q-mb-lg">
            <q-card flat bordered>
              <q-card-section class="bg-grey-2">
                <div class="text-subtitle1 text-weight-bold">Uploaded Files</div>
              </q-card-section>
              <q-card-section>
                <div class="q-gutter-sm">
                  <q-chip
                    v-for="file in selectedRequest.files"
                    :key="file.id"
                    color="secondary"
                    text-color="white"
                    icon="attach_file"
                    clickable
                    @click="viewRequirementFile(file)"
                  >
                    {{ file.filename }}
                  </q-chip>
                </div>
              </q-card-section>
            </q-card>
          </div>

          <!-- Request Items Table -->
          <div v-if="selectedRequest.items && selectedRequest.items.length">
            <q-card flat bordered>
              <q-card-section class="bg-grey-2">
                <div class="text-subtitle1 text-weight-bold">Request Items</div>
              </q-card-section>
              <q-card-section>
                <q-markup-table dense flat bordered>
                  <thead>
                    <tr>
                      <th>Description</th>
                      <th>Specification</th>
                      <th>Unit</th>
                      <th>Qty</th>
                      <th>Est. Unit Cost</th>
                      <th>Total Cost</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="item in selectedRequest.items" :key="item.id">
                      <td>{{ item.description }}</td>
                      <td>{{ item.specification }}</td>
                      <td>{{ item.unit }}</td>
                      <td>{{ item.quantity_requested }}</td>
                      <td>{{ item.estimated_unit_cost }}</td>
                      <td>{{ (item.quantity_requested * item.estimated_unit_cost).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}</td>
                    </tr>
                  </tbody>
                </q-markup-table>
              </q-card-section>
            </q-card>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Close" color="grey" v-close-popup />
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
const selectedDivision = ref('academic');
const allRequests = ref([]);
const filters = ref({
  search: '',
  office: null,
  fundCluster: null,
  status: null
});

const officeOptions = ref([]);
const fundClusterOptions = ref([]);
const statusOptions = ref([
  { label: 'Submitted', value: 'Submitted' },
  { label: 'Validated', value: 'Validated' },
  { label: 'PR Created', value: 'PR_Created' },
  { label: 'VPAA Signed', value: 'VPAA_Signed' },
  { label: 'Approved', value: 'Approved' },
  { label: 'Declined', value: 'Declined' },
  { label: 'Awaiting Delivery', value: 'Awaiting_Delivery' },
  { label: 'IAR Completed', value: 'IAR_Completed' },
  { label: 'Documents Issued', value: 'Documents_Issued' },
  { label: 'Completed', value: 'Completed' }
]);

const selectedRequest = ref(null);
const showDetailsDialog = ref(false);

const pagination = ref({
  rowsPerPage: 15,
  sortBy: 'created_at',
  descending: true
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
    name: 'office',
    label: 'Office',
    field: 'office_name',
    align: 'left',
    sortable: true
  },
  {
    name: 'fund_cluster',
    label: 'Fund Cluster',
    field: 'fund_cluster',
    align: 'center',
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
    name: 'progress',
    label: 'Progress',
    align: 'center',
    style: 'width: 200px'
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
    style: 'width: 100px'
  }
];

// Computed
const filteredRequestsByDivision = computed(() => {
  let result = [...allRequests.value];

  // Division filter (tab)
  if (selectedDivision.value === 'academic') {
    result = result.filter(r => r.division === 'academic');
  } else if (selectedDivision.value === 'admin') {
    result = result.filter(r => r.division === 'admin');
  }

  if (filters.value.search) {
    const searchLower = filters.value.search.toLowerCase();
    result = result.filter(r =>
      r.ris_number?.toLowerCase().includes(searchLower) ||
      r.office_name?.toLowerCase().includes(searchLower)
    );
  }

  if (filters.value.office) {
    result = result.filter(r => r.office_id === filters.value.office);
  }

  if (filters.value.fundCluster) {
    result = result.filter(r => r.fund_cluster === filters.value.fundCluster);
  }

  if (filters.value.status) {
    result = result.filter(r => r.status === filters.value.status);
  }

  return result;
});

const hasActiveFilters = computed(() => {
  return filters.value.search ||
         filters.value.office ||
         filters.value.fundCluster ||
         filters.value.status;
});

function viewRequirementFile(file) {
  // Open the backend endpoint for inline viewing
  let baseUrl = api.defaults.baseURL;
  const url = `${baseUrl}/ris-requirements/view/${file.id}`;
  window.open(url, '_blank');
}
// function getRequirementDownloadUrl(file) {
//   // Use the same endpoint, browser will prompt download if not viewable
//   return `${baseUrl}/ris-requirements/view/${file.id}`;
// }

// Methods
const fetchAllRequests = async () => {
  loading.value = true;
  try {
    const userId = userStore.details?.id;
    const response = await api.get(`/requests/all/${userId}`);
    allRequests.value = response.data;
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

const fetchOffices = async () => {
  try {
    const response = await api.get('/masterdata/offices/list');
    officeOptions.value = response.data.map(o => ({
      label: o.name,
      value: o.id
    }));
  } catch (error) {
    console.error('Failed to load offices:', error);
  }
};

const fetchFundClusters = async () => {
  try {
    const response = await api.get('/masterdata/funds/list');
    fundClusterOptions.value = response.data.map(f => ({
      label: `${f.code} - ${f.description}`,
      value: f.code
    }));
  } catch (error) {
    console.error('Failed to load fund clusters:', error);
  }
};

const applyFilters = () => {
  // Filters are automatically applied via computed property
};

const clearFilters = () => {
  filters.value = {
    search: '',
    office: null,
    fundCluster: null,
    status: null
  };
};

// const viewRequestDetails = (request) => {
//   selectedRequest.value = request;
//   showDetailsDialog.value = true;
// };

const viewRequestDetails = async (request) => {
  try {
    loading.value = true;
    const res = await api.get(`/requests/ris/view/${request.id}`);
    selectedRequest.value = res.data;
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load request details',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const getStatusColor = (status) => {
  const colorMap = {
    'Submitted': 'blue',
    'Validated': 'teal',
    'PR_Created': 'indigo',
    'VPAA_Signed': 'purple',
    'Approved': 'green',
    'Declined': 'red',
    'Awaiting_Delivery': 'orange',
    'IAR_Completed': 'cyan',
    'Documents_Issued': 'lime',
    'Completed': 'positive'
  };
  return colorMap[status] || 'grey';
};

const formatStatus = (status) => {
  return status?.replace(/_/g, ' ') || 'Unknown';
};

const getProgressText = (status) => {
  const progressMap = {
    'Submitted': 'Under SPMU Validation',
    'Validated': 'Preparing Purchase Request',
    'PR_Created': 'Awaiting VPAA Approval',
    'VPAA_Signed': 'Under Procurement',
    'Approved': 'Procurement Completed',
    'Declined': 'Request Declined',
    'Awaiting_Delivery': 'Awaiting Item Delivery',
    'IAR_Completed': 'Under Inspection',
    'Documents_Issued': 'Documents Prepared',
    'Completed': 'Process Complete'
  };
  return progressMap[status] || 'In Progress';
};

const getProgressPercentage = (status) => {
  const progressMap = {
    'Submitted': 0.1,
    'Validated': 0.2,
    'PR_Created': 0.3,
    'VPAA_Signed': 0.5,
    'Approved': 0.6,
    'Declined': 0,
    'Awaiting_Delivery': 0.7,
    'IAR_Completed': 0.8,
    'Documents_Issued': 0.9,
    'Completed': 1.0
  };
  return progressMap[status] || 0.5;
};

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

// Lifecycle
onMounted(() => {
  fetchAllRequests();
  fetchOffices();
  fetchFundClusters();
});
</script>

<style scoped>
.cursor-pointer {
  cursor: pointer;
}

.cursor-pointer:hover {
  text-decoration: underline;
}
</style>
