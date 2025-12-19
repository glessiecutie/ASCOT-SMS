<template>
  <q-dialog v-model="showDialog" maximized>
    <q-card>
      <q-card-section class="row items-center q-pb-none bg-primary text-white">
        <div class="text-h6">RIS Details - {{ risData?.ris_number }}</div>
        <q-space />
        <q-btn icon="print" label="Print RIS" flat @click="printRIS" />
        <q-btn icon="picture_as_pdf" label="Download PDF" flat @click="downloadPDF" />
        <q-btn icon="close" flat round dense v-close-popup />
      </q-card-section>

      <q-card-section v-if="loading" class="text-center">
        <q-spinner color="primary" size="3em" />
        <div class="q-mt-md">Loading RIS details...</div>
      </q-card-section>

      <q-card-section v-else-if="risData">
        <div class="row q-col-gutter-md">
          <!-- RIS Information -->
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="text-h6 q-mb-md">
                  <q-icon name="info" color="primary" />
                  RIS Information
                </div>
                <q-list dense>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>RIS Number</q-item-label>
                      <q-item-label>{{ risData.ris_number }}</q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Office</q-item-label>
                      <q-item-label>{{ risData.office_name }}</q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Fund Cluster</q-item-label>
                      <q-item-label>{{ risData.fund_cluster_display || risData.fund_cluster }}</q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Requestor</q-item-label>
                      <q-item-label>{{ risData.requestor_name }}</q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Status</q-item-label>
                      <q-item-label>
                        <q-badge :color="getStatusColor(risData.status)">
                          {{ risData.status }}
                        </q-badge>
                      </q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Date Submitted</q-item-label>
                      <q-item-label>{{ formatDate(risData.created_at) }}</q-item-label>
                    </q-item-section>
                  </q-item>
                  <q-item>
                    <q-item-section>
                      <q-item-label caption>Total Amount</q-item-label>
                      <q-item-label class="text-h6 text-primary">
                        ₱{{ formatNumber(risData.total_amount) }}
                      </q-item-label>
                    </q-item-section>
                  </q-item>
                </q-list>
              </q-card-section>
            </q-card>
          </div>

          <!-- Purpose -->
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="text-h6 q-mb-md">
                  <q-icon name="description" color="primary" />
                  Purpose
                </div>
                <div class="text-body1">{{ risData.purpose }}</div>
              </q-card-section>
            </q-card>

            <!-- Uploaded Documents -->
            <q-card flat bordered class="q-mt-md">
              <q-card-section>
                <div class="text-h6 q-mb-md">
                  <q-icon name="attach_file" color="primary" />
                  Additional Documents
                  <q-badge v-if="risData.files?.length" color="orange">
                    {{ risData.files.length }}
                  </q-badge>
                </div>

                <div v-if="risData.files?.length > 0">
                  <q-list bordered separator>
                    <q-item
                      v-for="doc in risData.files"
                      :key="doc.id"
                      clickable
                      @click="viewDocument(doc)"
                    >
                      <q-item-section avatar>
                        <q-avatar color="primary" text-color="white" icon="description" />
                      </q-item-section>
                      <q-item-section>
                        <q-item-label>{{ doc.filename }}</q-item-label>
                        <q-item-label caption>
                          Uploaded: {{ formatDate(doc.uploaded_at) }}
                        </q-item-label>
                      </q-item-section>
                      <q-item-section side>
                        <div class="row q-gutter-sm">
                          <q-btn
                            icon="visibility"
                            size="sm"
                            flat
                            round
                            color="primary"
                            @click.stop="viewDocument(doc)"
                          >
                            <q-tooltip>View</q-tooltip>
                          </q-btn>
                          <q-btn
                            icon="download"
                            size="sm"
                            flat
                            round
                            color="green"
                            @click.stop="downloadDocument(doc)"
                          >
                            <q-tooltip>Download</q-tooltip>
                          </q-btn>
                        </div>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </div>
                <div v-else class="text-center text-grey-7 q-pa-md">
                  <q-icon name="folder_open" size="3em" />
                  <div class="q-mt-sm">No documents uploaded</div>
                </div>
              </q-card-section>
            </q-card>
          </div>

          <!-- Items Table -->
          <div class="col-12">
            <q-card flat bordered class="q-pa-md bg-blue-1 shadow-2" style="border-radius: 18px;">
              <q-card-section>
                <div class="text-h6 q-mb-md">
                  <q-icon name="list_alt" color="primary" />
                  Requested Items
                </div>
              </q-card-section>
              <q-card-section class="q-pa-none">
                <q-table
                  :rows="risData.items"
                  :columns="itemColumns"
                  row-key="id"
                  flat
                  bordered
                  dense
                  class="property-table"
                  table-class="bg-white text-blue-9"
                  header-class="property-header"
                  separator="cell"
                  :pagination="{ rowsPerPage: 10 }"
                  :loading="loading"
                  hide-bottom="false"
                  style="border-radius: 14px; overflow: hidden;"
                >
                  <template v-slot:body-cell-description="props">
                    <q-td :props="props" class="text-weight-medium">
                      {{ props.row.description }}
                    </q-td>
                  </template>
                  <template v-slot:body-cell-estimated_cost="props">
                    <q-td :props="props" class="text-right">
                      ₱{{ formatNumber(props.row.estimated_unit_cost) }}
                    </q-td>
                  </template>
                  <template v-slot:body-cell-total="props">
                    <q-td :props="props" class="text-right text-weight-bold text-blue-8">
                      ₱{{ formatNumber(props.row.estimated_unit_cost * props.row.quantity_requested) }}
                    </q-td>
                  </template>
                  <template v-slot:body-cell-quantity="props">
                    <q-td :props="props" class="text-center">
                      {{ props.row.quantity_requested }}
                    </q-td>
                  </template>
                </q-table>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Document Viewer Dialog -->
    <q-dialog v-model="showDocViewer" maximized>
      <q-card>
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">{{ currentDoc?.filename }}</div>
          <q-space />
          <q-btn icon="download" label="Download" flat @click="downloadDocument(currentDoc)" />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="q-pa-none" style="height: calc(100vh - 100px);">
          <iframe
            v-if="currentDoc"
            :src="currentDoc.url"
            width="100%"
            height="100%"
            style="border: none;"
          />
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-dialog>
</template>

<script setup>
import { ref, watch } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const props = defineProps({
  risId: {
    type: Number,
    default: null
  },
  modelValue: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['update:modelValue', 'validated']);

const $q = useQuasar();
const showDialog = ref(false);
const loading = ref(false);
const risData = ref(null);
const showDocViewer = ref(false);
const currentDoc = ref(null);

const itemColumns = [
  { name: 'description', label: 'Description', field: 'description', align: 'left' },
  { name: 'specification', label: 'Specification', field: 'specification', align: 'left' },
  { name: 'unit', label: 'Unit', field: 'unit', align: 'center' },
  { name: 'quantity', label: 'Quantity', field: 'quantity_requested', align: 'center' },
  { name: 'estimated_cost', label: 'Unit Cost', field: 'estimated_unit_cost', align: 'right' },
  { name: 'total', label: 'Total', field: '', align: 'right' }
];

watch(() => props.modelValue, (newVal) => {
  showDialog.value = newVal;
  if (newVal && props.risId) {
    loadRisDetails();
  }
});

watch(showDialog, (newVal) => {
  if (!newVal) {
    emit('update:modelValue', false);
  }
});

async function loadRisDetails() {
  loading.value = true;
  try {
    const response = await api.get(`/requests/ris/view/${props.risId}`);
    // Ensure each document has a valid URL for inline viewing
    if (response.data && Array.isArray(response.data.files)) {
      response.data.files = response.data.files.map(doc => ({
        ...doc,
        url: doc.url || `${api.defaults.baseURL}/requests/ris/view-requirement/${doc.id}`
      }));
    }
    risData.value = response.data;
  } catch (error) {
    console.error('Error loading RIS details:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load RIS details'
    });
  } finally {
    loading.value = false;
  }
}

function getStatusColor(status) {
  const colors = {
    'Submitted': 'blue',
    'Validated': 'green',
    'For_Inspection': 'orange',
    'Completed': 'positive',
    'Declined': 'negative'
  };
  return colors[status] || 'grey';
}

function formatDate(dateString) {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  });
}

function formatNumber(value) {
  if (!value) return '0.00';
  return parseFloat(value).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

function viewDocument(doc) {
  currentDoc.value = doc;
  showDocViewer.value = true;
}

function downloadDocument(doc) {
  window.open(`${api.defaults.baseURL}/requests/ris/download-requirement/${doc.id}`, '_blank');
}

function printRIS() {
  window.open(`${api.defaults.baseURL}/forms/pdf/preview/ris/${props.risId}`, '_blank');
}

function downloadPDF() {
  window.open(`${api.defaults.baseURL}/forms/pdf/download/ris/${props.risId}`, '_blank');
}
</script>

<style scoped>
.elegant-table .q-table__top, .elegant-table .q-table__bottom {
  background: #f5f7fa;
}
.elegant-table .q-table__title {
  font-size: 1.2rem;
  font-weight: 600;
}
.elegant-table .q-table__container {
  border-radius: 8px;
  overflow: hidden;
}
.elegant-table .q-table__th, .elegant-table .q-table__td {
  font-size: 1rem;
  padding: 10px 12px;
}
.elegant-table .q-table__th {
  background: #1976d2;
  color: #fff;
  font-weight: 700;
  letter-spacing: 0.5px;
}
.elegant-table .q-table__tr--odd {
  background: #f9fafb;
}
.elegant-table .q-table__tr--even {
  background: #fff;
}

.property-table .q-table__container {
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 4px 24px 0 rgba(25, 118, 210, 0.08);
}
.property-header {
  background: #e3eafc;
  color: #3a4a6b;
  font-weight: 700;
  font-size: 1.08rem;
  letter-spacing: 0.5px;
  border-top-left-radius: 14px;
  border-top-right-radius: 14px;
}
.property-table .q-table__th, .property-table .q-table__td {
  font-size: 1rem;
  padding: 10px 14px;
}
.property-table .q-table__tr--odd {
  background: #f7faff;
}
.property-table .q-table__tr--even {
  background: #fff;
}
.property-table .q-table__bottom {
  background: #f5f7fa;
  border-bottom-left-radius: 14px;
  border-bottom-right-radius: 14px;
}
</style>
