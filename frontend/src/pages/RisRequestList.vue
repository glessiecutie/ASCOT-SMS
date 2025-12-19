<template>
  <q-page padding>
    <div class="text-h5 q-mb-md">My RIS Requests</div>
    <q-card flat bordered class="q-pa-sm">
      <div class="q-mb-md">
        <q-tabs v-model="selectedDivision" dense align="left" class="text-primary">
          <q-tab name="Academics" label="Academics" />
          <q-tab name="Admin" label="Admin" />
        </q-tabs>
      </div>
      <q-table
        :rows="filteredRisRequests"
        :columns="columns"
        row-key="id"
        :loading="loading"
        title="Requests Created by You"
      >
        <template v-slot:body-cell-office_id="props">
          <td>{{ props.row.office_name || props.row.office_id }}</td>
        </template>
        <template v-slot:body-cell-action="props">
          <td>
            <q-btn label="View Details" color="primary" size="sm" @click="viewDetails(props.row)" class="q-mr-sm" />
            <q-btn label="View RIS" color="secondary" size="sm" icon="visibility" @click="viewRisForm(props.row.id)" />
          </td>
        </template>
      </q-table>
      <q-dialog v-model="showDetails">
        <q-card style="min-width:500px; max-width:700px;">
          <q-card-section class="bg-primary text-white row items-center q-pa-md" style="border-top-left-radius:8px; border-top-right-radius:8px;">
            <q-icon name="description" size="32px" class="q-mr-md" />
            <div class="text-h6">RIS Request Details</div>
            <q-space />
            <q-btn icon="close" flat round dense color="white" v-close-popup />
          </q-card-section>
          <q-separator />
          <q-card-section class="q-pa-md">
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-6"><b>RIS No.:</b> {{ selectedRequest.ris_number }}</div>
              <div class="col-12 col-md-6"><b>Office:</b> {{ selectedRequest.office_name }}</div>
              <div class="col-12 col-md-6"><b>Fund Cluster:</b> {{ selectedRequest.fund_cluster }}</div>
              <div class="col-12 col-md-6"><b>Status:</b> {{ selectedRequest.status }}</div>
              <div class="col-12"><b>Purpose:</b> {{ selectedRequest.purpose }}</div>
            </div>
          </q-card-section>
          <q-separator />
          <q-card-section class="q-pa-md">
            <div class="text-subtitle1 text-weight-bold q-mb-sm">Request Items</div>
            <q-markup-table v-if="requestItems.length" dense flat bordered>
              <thead>
                <tr>
                  <th>Description</th>
                  <th>Specification</th>
                  <th>Unit</th>
                  <th>Qty</th>
                  <th>Est. Unit Cost</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in requestItems" :key="item.id">
                  <td>{{ item.description }}</td>
                  <td>{{ item.specification }}</td>
                  <td>{{ item.unit }}</td>
                  <td>{{ item.quantity_requested }}</td>
                  <td>{{ item.estimated_unit_cost }}</td>
                </tr>
              </tbody>
            </q-markup-table>
            <div v-else class="text-grey">No items found.</div>
          </q-card-section>
          <q-separator />
          <q-card-section class="q-pa-md">
            <div class="text-subtitle1 text-weight-bold q-mb-sm">Uploaded Files</div>
            <div v-if="uploadedFiles.length" class="q-gutter-sm">
              <q-chip v-for="file in uploadedFiles" :key="file.id" color="secondary" text-color="white" icon="attach_file" clickable tag :href="'/backend/writable/' + file.filepath" target="_blank">
                {{ file.filename }}
              </q-chip>
            </div>
            <div v-else class="text-grey">No files uploaded.</div>
          </q-card-section>
        </q-card>
      </q-dialog>

      <!-- RIS Viewer Dialog -->
      <q-dialog v-model="showRisViewer" maximized>
        <q-card>
          <q-card-section class="bg-primary text-white row items-center q-pa-md">
            <q-icon name="description" size="32px" class="q-mr-md" />
            <div class="text-h6">RIS Form Preview</div>
            <q-space />
            <q-btn
              icon="download"
              label="Download PDF"
              flat
              color="white"
              @click="downloadRisPdf"
              class="q-mr-sm"
              :disable="!selectedRisId" />
            <q-btn icon="close" flat round dense color="white" v-close-popup />
          </q-card-section>

          <q-card-section class="q-pa-md" style="height: calc(100vh - 100px); overflow-y: auto;">
            <!-- PDF Preview Option -->
            <div class="q-mb-md row justify-between items-center">
              <q-btn-toggle
                v-model="viewMode"
                toggle-color="primary"
                :options="[
                  {label: 'Form View', value: 'form'},
                  {label: 'PDF Preview', value: 'pdf'}
                ]"
              />
            </div>

            <!-- PDF Preview Mode -->
            <div v-if="viewMode === 'pdf'" style="height: calc(100vh - 200px);">
              <iframe
                v-if="pdfPreviewUrl"
                :src="pdfPreviewUrl"
                style="width: 100%; height: 100%; border: none;"
                title="RIS PDF Preview">
              </iframe>
              <div v-else class="text-center q-pa-xl">
                <q-spinner color="primary" size="50px" />
                <div class="q-mt-md">Loading PDF preview...</div>
              </div>
            </div>

            <!-- Form View Mode -->
            <div v-else>
            <div v-if="loadingRis" class="text-center q-pa-xl">
              <q-spinner color="primary" size="50px" />
              <div class="q-mt-md">Loading RIS...</div>
            </div>
            <div v-else-if="risData">
              <!-- RIS Header -->
              <div class="text-center q-mb-lg">
                <div class="text-h5 text-weight-bold">REQUISITION AND ISSUE SLIP</div>
                <div class="text-subtitle1">{{ risData.ris_number }}</div>
              </div>

              <!-- RIS Details -->
              <div class="row q-col-gutter-md q-mb-lg">
                <div class="col-12 col-md-6">
                  <div class="q-pa-md border">
                    <div><strong>Office/Division:</strong> {{ risData.office_name }}</div>
                    <div><strong>Fund Cluster:</strong> {{ risData.fund_cluster }}</div>
                    <div><strong>Status:</strong>
                      <q-badge :color="getStatusColor(risData.status)">{{ risData.status }}</q-badge>
                    </div>
                  </div>
                </div>
                <div class="col-12 col-md-6">
                  <div class="q-pa-md border">
                    <div><strong>Requested By:</strong> {{ risData.requestor_name }}</div>
                    <div><strong>Date Submitted:</strong> {{ formatDate(risData.created_at) }}</div>
                  </div>
                </div>
                <div class="col-12">
                  <div class="q-pa-md border">
                    <strong>Purpose:</strong><br>
                    {{ risData.purpose }}
                  </div>
                </div>
              </div>

              <!-- Items Table -->
              <div class="q-mb-lg">
                <div class="text-h6 q-mb-md">Requisition Items</div>
                <q-markup-table bordered flat>
                  <thead class="bg-grey-3">
                    <tr>
                      <th class="text-left">Description</th>
                      <th class="text-left">Specification</th>
                      <th class="text-center">Unit</th>
                      <th class="text-center">Qty Requested</th>
                      <th class="text-right">Est. Unit Cost</th>
                      <th class="text-right">Total Cost</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="item in risData.items" :key="item.id">
                      <td>{{ item.description }}</td>
                      <td>{{ item.specification }}</td>
                      <td class="text-center">{{ item.unit }}</td>
                      <td class="text-center">{{ item.quantity_requested }}</td>
                      <td class="text-right">₱ {{ Number(item.estimated_unit_cost).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}</td>
                      <td class="text-right text-weight-bold">₱ {{ (item.quantity_requested * item.estimated_unit_cost).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}</td>
                    </tr>
                    <tr class="bg-grey-2">
                      <td colspan="5" class="text-right text-weight-bold">GRAND TOTAL:</td>
                      <td class="text-right text-weight-bold text-h6">₱ {{ calculateTotal(risData.items).toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}</td>
                    </tr>
                  </tbody>
                </q-markup-table>
              </div>

              <!-- Uploaded Files -->
              <div v-if="risData.files && risData.files.length > 0" class="q-mb-lg">
                <div class="text-h6 q-mb-md">Attached Requirements</div>
                <div class="q-gutter-sm">
                  <q-chip
                    v-for="file in risData.files"
                    :key="file.id"
                    color="secondary"
                    text-color="white"
                    icon="attach_file"
                    clickable
                    @click="downloadFile(file)">
                    {{ file.filename }}
                  </q-chip>
                </div>
              </div>
            </div>
            <div v-else class="text-center q-pa-xl text-grey">
              No RIS data available
            </div>
            </div>
          </q-card-section>
        </q-card>
      </q-dialog>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useUserStore } from 'stores/user-store';
import { useQuasar } from 'quasar';

const $q = useQuasar();
const userStore = useUserStore();
const loading = ref(true);
const risRequests = ref([]);
const baseUrl = process.env.API_BASE_URL || 'http://localhost:8080/ascotinventory/api/v1';

const statusDescriptions = {
  Submitted: 'Request submitted and awaiting validation.',
  Validated: 'Request validated and ready for PR creation.',
  PR_Created: 'Purchase Request created.',
  VPAA_Signed_to_Procurement: 'VPAA signed and sent to Procurement.',
  Reverted_to_Enduser: 'Request reverted to end user for correction.',
  Proceed_to_Purchase: 'Proceeding to purchase.',
  For_Inspection: 'Items ready for inspection.',
  Items_Preparation: 'Items are being prepared.',
  Issuance_of_Items: 'Items are being issued.',
  Budget_allocated: 'Budget has been allocated.'
};

function getStatusDescription(row) {
  return statusDescriptions[row.status] || row.status;
}

const columns = [
  { name: 'ris_number', label: 'RIS No.', field: 'ris_number', align: 'left', required: true },
  { name: 'office_id', label: 'Office', field: 'office_id', align: 'left' },
  { name: 'fund_cluster', label: 'Fund Cluster', field: 'fund_cluster', align: 'left' },
  { name: 'purpose', label: 'Purpose', field: 'purpose', align: 'left' },
  { name: 'status', label: 'Status', field: getStatusDescription, align: 'left' },
  { name: 'action', label: 'Action', field: () => '', align: 'center' },
];

const showDetails = ref(false);
const selectedRequest = ref({});
const requestItems = ref([]);
const uploadedFiles = ref([]);

onMounted(fetchRisRequests);

async function fetchRisRequests() {
  loading.value = true;
  try {
    const userId = userStore.details?.id;
    const res = await api.get(`/requests/ris/list?user_id=${userId}&status=Submitted,Validated,PR_Created,VPAA_Signed_to_Procurement,Reverted_to_Enduser,Proceed_to_Purchase,For_Inspection,Items_Preparation,Issuance_of_Items,Budget_allocated`);
    risRequests.value = res.data;
  } catch (error) {
    $q.notify({ type: 'negative', message: 'Failed to load RIS requests.' + error });
    risRequests.value = [];
  } finally {
    loading.value = false;
  }
}

async function viewDetails(row) {
  selectedRequest.value = row;
  showDetails.value = true;
  // Fetch request items
  try {
    const itemsRes = await api.get(`/requests/ris/items/${row.id}`);
    requestItems.value = itemsRes.data;
  } catch (e) {
    console.error('Error fetching request items:', e);
    requestItems.value = [];
  }
  // Fetch uploaded files
  try {
    const filesRes = await api.get(`/requests/ris/requirements/${row.id}`);
    uploadedFiles.value = Array.isArray(filesRes.data) ? filesRes.data : [];
  } catch (e) {
    console.error('Error fetching uploaded files:', e);
    uploadedFiles.value = [];
  }
}

const showRisViewer = ref(false);
const selectedRisId = ref(null);
const loadingRis = ref(false);
const risData = ref(null);
const viewMode = ref('form'); // 'form' or 'pdf'
const pdfPreviewUrl = ref(null);

async function viewRisForm(risId) {
  selectedRisId.value = risId;
  showRisViewer.value = true;
  loadingRis.value = true;
  risData.value = null;
  viewMode.value = 'form';
  pdfPreviewUrl.value = null;

  try {
    // Fetch RIS details for form view
    const res = await api.get(`/requests/ris/view/${risId}`);
    risData.value = res.data;

    // Fetch attached files
    try {
      const filesRes = await api.get(`/ris/requirements/${risId}`);
      risData.value.files = Array.isArray(filesRes.data) ? filesRes.data : [];
    } catch (e) {
      console.error('Error fetching files:', e);
      risData.value.files = [];
    }

    // Prepare PDF preview URL (for when user switches to PDF mode)
    pdfPreviewUrl.value = `${baseUrl}/forms/pdf/preview/ris/${risId}`;
  } catch (error) {
    console.error('Error fetching RIS:', error);
    $q.notify({ type: 'negative', message: 'Failed to load RIS details' });
  } finally {
    loadingRis.value = false;
  }
}

function downloadRisPdf() {
  if (!selectedRisId.value) return;

  // Use the unified PDF download endpoint
  const downloadUrl = `${baseUrl}/forms/pdf/download/ris/${selectedRisId.value}`;
  window.open(downloadUrl, '_blank');

  $q.notify({
    type: 'positive',
    message: 'Downloading RIS PDF...',
    icon: 'download'
  });
}

function getStatusColor(status) {
  const colorMap = {
    'Submitted': 'blue',
    'Validated': 'teal',
    'PR_Created': 'purple',
    'VPAA_Signed_to_Procurement': 'deep-purple',
    'Proceed_to_Purchase': 'indigo',
    'For_Inspection': 'orange',
    'Items_Preparation': 'amber',
    'Issuance_of_Items': 'green',
    'Budget_allocated': 'positive',
    'Declined': 'negative'
  };
  return colorMap[status] || 'grey';
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

function calculateTotal(items) {
  if (!items || !Array.isArray(items)) return 0;
  return items.reduce((sum, item) => sum + (item.quantity_requested * item.estimated_unit_cost), 0);
}

function downloadFile(file) {
  window.open(`/backend/writable/${file.filepath}`, '_blank');
}
</script>

<style scoped>
.border {
  border: 1px solid #e0e0e0;
  border-radius: 4px;
}
</style>
