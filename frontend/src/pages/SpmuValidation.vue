<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">SPMU - RIS Validation</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchPendingRIS"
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
      @update:model-value="fetchPendingRIS"
    >
      <q-tab name="Submitted" label="Pending Validation" />
      <q-tab name="Validated" label="Validated" />
      <q-tab name="Declined" label="Declined" />
      <q-tab name="all" label="All Requests" />
    </q-tabs>

    <!-- RIS Requests Table -->
    <q-card flat bordered>
      <q-table
        :rows="risRequests"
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
            placeholder="Search RIS Number, Office, or Purpose"
            style="min-width: 300px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <div class="text-caption text-grey">
            Total: {{ risRequests.length }} requests
          </div>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="props.row.status"
              class="q-px-md"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-requirements="props">
          <q-td :props="props">
            <q-chip
              v-if="props.row.requirements_count > 0"
              color="green"
              text-color="white"
              size="sm"
              icon="attach_file"
            >
              {{ props.row.requirements_count }} file(s)
            </q-chip>
            <q-chip
              v-else
              color="grey"
              text-color="white"
              size="sm"
              icon="warning"
            >
              No files
            </q-chip>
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
                @click="viewRISDetails(props.row)"
              >
                <q-tooltip>View RIS Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Submitted'"
                dense
                flat
                round
                color="positive"
                icon="check_circle"
                @click="openValidationDialog(props.row, 'approve')"
              >
                <q-tooltip>Validate & Approve</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Submitted'"
                dense
                flat
                round
                color="negative"
                icon="cancel"
                @click="openValidationDialog(props.row, 'decline')"
              >
                <q-tooltip>Decline Request</q-tooltip>
              </q-btn>

              <q-btn
                dense
                flat
                round
                color="secondary"
                icon="picture_as_pdf"
                @click="viewRISPDF(props.row.id)"
              >
                <q-tooltip>View RIS PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- RIS View Dialog -->
    <RisViewDialog
      v-model="showRISDialog"
      :ris-id="selectedRISId"
      @validated="handleValidated"
    />

    <!-- Validation Decision Dialog -->
    <q-dialog v-model="showValidationDialog" persistent>
      <q-card style="min-width: 500px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            {{ validationAction === 'approve' ? 'Validate & Approve RIS' : 'Decline RIS Request' }}
          </div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">RIS Number:</div>
            <div>{{ selectedRIS?.ris_number }}</div>
          </div>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">Office:</div>
            <div>{{ selectedRIS?.office_name }}</div>
          </div>
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold">Purpose:</div>
            <div>{{ selectedRIS?.purpose }}</div>
          </div>

          <q-separator class="q-my-md" />

          <!-- Requirements Checklist -->
          <div class="q-mb-md">
            <div class="text-subtitle2 text-weight-bold q-mb-sm">Requirements Check:</div>
            <q-checkbox
              v-model="requirementsComplete"
              label="All required documents are attached and complete"
              color="primary"
            />
            <q-checkbox
              v-model="informationAccurate"
              label="Information provided is accurate and complete"
              color="primary"
            />
            <q-checkbox
              v-if="validationAction === 'approve'"
              v-model="proceedToPR"
              label="Ready to proceed with Purchase Request creation"
              color="primary"
            />
          </div>

            <q-select
              v-if="validationAction === 'approve'"
              v-model="fundCluster"
              :options="fundClusterOptions"
              label="Fund Cluster"
              outlined
              dense
              required
              class="q-mb-md"
            />

          <q-input
            v-model="validationRemarks"
            type="textarea"
            outlined
            label="Remarks / Notes"
            :hint="validationAction === 'approve' ? 'Optional: Add validation notes' : 'Required: Specify reason for declining'"
            :rules="validationAction === 'decline' ? [val => !!val || 'Remarks required for declining'] : []"
            rows="3"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            :label="validationAction === 'approve' ? 'Validate & Approve' : 'Decline Request'"
            :color="validationAction === 'approve' ? 'positive' : 'negative'"
            @click="submitValidation"
            :disable="!canSubmitValidation"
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
import RisViewDialog from 'components/RisViewDialog.vue';

const $q = useQuasar();
const userStore = useUserStore();

// Data
const loading = ref(false);
const submitting = ref(false);
const risRequests = ref([]);
const statusFilter = ref('Submitted');
const searchFilter = ref('');
const showRISDialog = ref(false);
const selectedRISId = ref(null);
const showValidationDialog = ref(false);
const selectedRIS = ref(null);
const validationAction = ref('approve'); // 'approve' or 'decline'
const validationRemarks = ref('');
const requirementsComplete = ref(false);
const informationAccurate = ref(false);
const proceedToPR = ref(false);

// Fund Cluster
const fundCluster = ref('');
const fundClusterOptions = ref([]);

const fetchFundClusterOptions = async () => {
  try {
    const response = await api.get('/fund-clusters'); // Adjust endpoint if needed
    // Assuming response.data is an array of { code, description }
    fundClusterOptions.value = response.data.map(fc => ({
      label: `${fc.code} - ${fc.description}`,
      value: fc.code
    }));
  } catch (error) {
    console.error('Failed to fetch fund cluster options:', error);
    fundClusterOptions.value = [];
  }
};

const pagination = ref({
  rowsPerPage: 15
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
    name: 'office_name',
    label: 'Office',
    field: 'office_name',
    align: 'left',
    sortable: true
  },
  {
    name: 'requested_by',
    label: 'Requested By',
    field: 'requested_by_name',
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
    name: 'requirements',
    label: 'Requirements',
    field: 'requirements_count',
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
    name: 'created_at',
    label: 'Date Submitted',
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
const canSubmitValidation = computed(() => {
  if (validationAction.value === 'approve') {
    return requirementsComplete.value && informationAccurate.value && proceedToPR.value && fundCluster.value;
  } else {
    return requirementsComplete.value && informationAccurate.value && validationRemarks.value.trim().length > 0;
  }
});

// Methods
const fetchPendingRIS = async () => {
  loading.value = true;
  try {
    const status = statusFilter.value === 'all' ? '' : statusFilter.value;
    const response = await api.get('/ris/list', {
      params: { status }
    });

    risRequests.value = response.data.map(ris => ({
      ...ris,
      requirements_count: ris.requirements_count || 0
    }));
  } catch (error) {
    console.error('Error fetching RIS requests:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load RIS requests',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewRISDetails = (ris) => {
  selectedRISId.value = ris.id;
  showRISDialog.value = true;
};

const viewRISPDF = (risId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/ris/${risId}`;
  window.open(url, '_blank');
};

const openValidationDialog = (ris, action) => {
  selectedRIS.value = ris;
  validationAction.value = action;
  validationRemarks.value = '';
  requirementsComplete.value = false;
  informationAccurate.value = false;
  proceedToPR.value = false;
    fundCluster.value = ris.fund_cluster || '';
  showValidationDialog.value = true;
};

const submitValidation = async () => {
  if (!canSubmitValidation.value) return;

  if (!selectedRIS.value?.id) {
    $q.notify({
      type: 'negative',
      message: 'Error: RIS ID not found'
    });
    return;
  }

  if (!userStore.details?.id) {
    $q.notify({
      type: 'negative',
      message: 'Error: User not authenticated'
    });
    return;
  }

  submitting.value = true;
  try {
    const endpoint = validationAction.value === 'approve'
      ? `/ris/validate/${selectedRIS.value.id}`
      : `/ris/decline/${selectedRIS.value.id}`;

    await api.post(endpoint, {
      remarks: validationRemarks.value,
      validated_by: userStore.details.id,
      fund_cluster: validationAction.value === 'approve' && fundCluster.value ? fundCluster.value.value : undefined
    });

    $q.notify({
      type: 'positive',
      message: validationAction.value === 'approve'
        ? 'RIS validated and approved successfully'
        : 'RIS declined successfully',
      icon: validationAction.value === 'approve' ? 'check_circle' : 'cancel'
    });

    showValidationDialog.value = false;
    await fetchPendingRIS();
  } catch (error) {
    console.error('Error validating RIS:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to process validation',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const handleValidated = () => {
  showRISDialog.value = false;
  fetchPendingRIS();
};

const getStatusColor = (status) => {
  const colorMap = {
    'Submitted': 'orange',
    'Validated': 'green',
    'Declined': 'red',
    'PR_Created': 'blue',
    'VPAA_Signed': 'purple',
    'Completed': 'positive'
  };
  return colorMap[status] || 'grey';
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
  fetchPendingRIS();
  fetchFundClusterOptions();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
