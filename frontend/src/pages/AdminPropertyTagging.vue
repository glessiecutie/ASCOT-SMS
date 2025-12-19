<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Admin Officer - Property Tag Generation & Printing</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchIssuedDocuments"
        :loading="loading"
      >
        <q-tooltip>Refresh</q-tooltip>
      </q-btn>
    </div>

    <!-- Document Type Tabs -->
    <q-tabs
      v-model="docTypeFilter"
      dense
      class="text-grey q-mb-md"
      active-color="primary"
      indicator-color="primary"
      align="left"
      narrow-indicator
      @update:model-value="fetchIssuedDocuments"
    >
      <q-tab name="ICS" label="ICS (Inventory Custodian Slips)" />
      <q-tab name="PAR" label="PAR (Property Acknowledgement Receipts)" />
      <q-tab name="all" label="All Documents" />
    </q-tabs>

    <!-- Issued Documents Table -->
    <q-card flat bordered>
      <q-table
        :rows="issuedDocuments"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        :filter="searchFilter"
        flat
        bordered
        selection="multiple"
        v-model:selected="selectedDocs"
      >
        <template v-slot:top>
          <q-input
            v-model="searchFilter"
            outlined
            dense
            debounce="300"
            placeholder="Search document number, office, accountable person..."
            style="min-width: 400px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-btn
            color="primary"
            icon="qr_code_2"
            label="Generate Property Tags"
            @click="openTagGenerationDialog"
            :disable="selectedDocs.length === 0"
            class="q-mr-sm"
          />
          <q-btn
            color="green"
            icon="print"
            label="Print Selected Tags"
            @click="printPropertyTags"
            :disable="selectedDocs.length === 0"
          />
        </template>

        <template v-slot:body-cell-document_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.document_number }}</div>
            <div class="text-caption text-grey">{{ props.row.document_type }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-items_count="props">
          <q-td :props="props">
            <q-badge color="blue" :label="`${props.row.items_count} items`" />
          </q-td>
        </template>

        <template v-slot:body-cell-tags_generated="props">
          <q-td :props="props">
            <q-badge
              :color="props.row.tags_generated ? 'green' : 'orange'"
              :label="props.row.tags_generated ? 'Generated' : 'Pending'"
            />
            <div v-if="props.row.tags_generated" class="text-caption text-grey q-mt-xs">
              {{ props.row.tags_generated_date }}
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
                @click="viewDocumentItems(props.row)"
              >
                <q-tooltip>View Items</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.tags_generated"
                dense
                flat
                round
                color="green"
                icon="print"
                @click="printSingleDocument(props.row)"
              >
                <q-tooltip>Print Tags</q-tooltip>
              </q-btn>

              <q-btn
                dense
                flat
                round
                color="blue"
                icon="picture_as_pdf"
                @click="viewDocumentPDF(props.row)"
              >
                <q-tooltip>View Document PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Tag Generation Dialog -->
    <q-dialog v-model="showTagDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="qr_code_2" />
          <div class="text-h6 q-ml-sm">Generate Property Tags with QR Codes</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedDocs.length">
            <div class="col-12">
              <q-banner class="bg-blue-1 text-blue-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="info" color="blue" size="md" />
                </template>
                <div class="text-weight-bold">Property Tag Configuration</div>
                <div class="q-mt-sm">
                  Selected {{ selectedDocs.length }} document(s) with {{ getTotalItemsCount() }} total items for tag generation.
                  Each item will have a unique property tag with QR code containing property number, description, and accountable person details.
                </div>
              </q-banner>
            </div>

            <!-- Tag Configuration -->
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-grey-2">
                  <div class="text-subtitle1 text-weight-bold">Tag Settings</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-md">
                    <q-select
                      v-model="tagConfig.size"
                      :options="tagSizeOptions"
                      label="Tag Size"
                      outlined
                      dense
                    />
                    <q-select
                      v-model="tagConfig.layout"
                      :options="['2 columns', '3 columns', '4 columns']"
                      label="Print Layout"
                      outlined
                      dense
                    />
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Preview -->
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section class="bg-grey-2">
                  <div class="text-subtitle1 text-weight-bold">Tag Preview</div>
                </q-card-section>
                <q-card-section>
                  <div class="property-tag-preview">
                    <div v-if="tagConfig.includeLogo" class="tag-header">
                      <img src="/icons/favicon-128x128.png" alt="Logo" style="width:40px;" />
                      <div class="text-weight-bold q-ml-sm">ASCOT PROPERTY</div>
                    </div>
                    <div class="tag-content q-mt-sm">
                      <div><strong>Property No:</strong> PAR-000001-123</div>
                      <div><strong>Date Acquired:</strong> 2025-12-03</div>
                    </div>
                    <div v-if="tagConfig.includeQRCode" class="tag-qr q-mt-sm">
                      <q-icon name="qr_code_2" size="80px" color="grey-6" />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items to Tag -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Items for Tag Generation</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Document</th>
                        <th>Property Number</th>
                        <th>Description</th>
                        <th>Quantity</th>
                        <th>Accountable Person</th>
                        <th>Office</th>
                      </tr>
                    </thead>
                    <tbody>
                      <template v-for="(doc, docIndex) in selectedDocs" :key="doc.id">
                        <tr v-for="(item, itemIndex) in doc.items" :key="item.id" class="bg-blue-1">
                          <td>{{ docIndex * 10 + itemIndex + 1 }}</td>
                          <td>{{ doc.document_number }}</td>
                          <td><strong>{{ item.property_number }}</strong></td>
                          <td>{{ item.description }}</td>
                          <td class="text-center">{{ item.quantity }}</td>
                          <td>{{ doc.accountable_person }}</td>
                          <td>{{ doc.office_name }}</td>
                        </tr>
                      </template>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Generate & Print Tags"
            color="primary"
            icon="print"
            @click="generateAndPrintTags"
            :loading="generating"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- View Items Dialog -->
    <q-dialog v-model="showItemsDialog" maximized>
      <q-card>
        <q-bar class="bg-blue text-white">
          <q-icon name="inventory_2" />
          <div class="text-h6 q-ml-sm">Document Items</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" v-if="viewDocument">
          <div class="row q-col-gutter-md q-mb-md">
            <div class="col-12 col-md-3">
              <div class="text-caption text-grey">Document Number</div>
              <div class="text-weight-bold">{{ viewDocument.document_number }}</div>
            </div>
            <div class="col-12 col-md-3">
              <div class="text-caption text-grey">Accountable Person</div>
              <div>{{ viewDocument.accountable_person }}</div>
            </div>
            <div class="col-12 col-md-3">
              <div class="text-caption text-grey">Office</div>
              <div>{{ viewDocument.office_name }}</div>
            </div>
            <div class="col-12 col-md-3">
              <div class="text-caption text-grey">Date</div>
              <div>{{ viewDocument.date }}</div>
            </div>
          </div>

          <q-markup-table flat bordered dense>
            <thead>
              <tr>
                <th>#</th>
                <th>Property Number</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Unit Value</th>
                <th>Total Value</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in viewDocument.items" :key="item.id">
                <td>{{ index + 1 }}</td>
                <td><strong>{{ item.property_number }}</strong></td>
                <td>{{ item.description }}</td>
                <td class="text-center">{{ item.quantity }}</td>
                <td class="text-center">{{ item.unit }}</td>
                <td class="text-right">₱{{ formatMoney(item.unit_value || item.unit_cost || item.amount) }}</td>
                <td class="text-right">₱{{ formatMoney((item.unit_value || item.unit_cost || item.amount) * item.quantity) }}</td>
              </tr>
            </tbody>
          </q-markup-table>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const $q = useQuasar();

// Data
const loading = ref(false);
const generating = ref(false);
const issuedDocuments = ref([]);
const selectedDocs = ref([]);
const docTypeFilter = ref('all');
const searchFilter = ref('');
const showTagDialog = ref(false);
const showItemsDialog = ref(false);
const viewDocument = ref(null);

const pagination = ref({
  rowsPerPage: 15
});

const tagConfig = ref({
  size: '2.5" x 1.5"',
  layout: '3 columns',
  includeQRCode: true,
  includeBarcode: false,
  includeLogo: true
});

const tagSizeOptions = [
  '2" x 1"',
  '2.5" x 1.5"',
  '3" x 2"',
  '4" x 2"'
];

const columns = [
  {
    name: 'document_number',
    label: 'Document Number',
    field: 'document_number',
    align: 'left',
    sortable: true
  },
  {
    name: 'accountable_person',
    label: 'Accountable Person',
    field: 'accountable_person',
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
    name: 'date',
    label: 'Date Issued',
    field: 'date',
    align: 'center',
    sortable: true
  },
  {
    name: 'items_count',
    label: 'Items',
    align: 'center'
  },
  {
    name: 'tags_generated',
    label: 'Tag Status',
    align: 'center'
  },
  {
    name: 'actions',
    label: 'Actions',
    align: 'center',
    style: 'width: 200px'
  }
];

// Methods
const fetchIssuedDocuments = async () => {
  loading.value = true;
  try {
    let docType = docTypeFilter.value;
    if (docType === 'all') {
      docType = 'ICS,PAR';
    }

    const response = await api.get('/property-tags/issued-documents', {
      params: { doc_type: docType }
    });

    issuedDocuments.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load issued documents',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewDocumentItems = async (doc) => {
  try {
    const endpoint = doc.document_type === 'ICS' ? '/property-tags/ics-items' : '/property-tags/par-items';
    const response = await api.get(`${endpoint}/${doc.id}`);

    viewDocument.value = {
      ...doc,
      items: response.data
    };
    showItemsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load document items',
      caption: error.response?.data?.message || error.message
    });
  }
};

const openTagGenerationDialog = async () => {
  // Load items for all selected documents
  try {
    loading.value = true;
    for (const doc of selectedDocs.value) {
      const endpoint = doc.document_type === 'ICS' ? '/property-tags/ics-items' : '/property-tags/par-items';
      const response = await api.get(`${endpoint}/${doc.id}`);
      doc.items = response.data;
    }
    showTagDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load items',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const getTotalItemsCount = () => {
  return selectedDocs.value.reduce((total, doc) => total + (doc.items?.length || 0), 0);
};

const generateAndPrintTags = async () => {
  generating.value = true;
  try {
    const documentIds = selectedDocs.value.map(doc => ({
      id: doc.id,
      type: doc.document_type
    }));

    const response = await api.post('/property-tags/generate', {
      documents: documentIds,
      config: tagConfig.value
    });

    $q.notify({
      type: 'positive',
      message: 'Property tags generated successfully',
      icon: 'check_circle'
    });

    // Open print preview with updated request IDs and config
    const requestIds = response.data.updated_requests?.join(',') || '';
    if (requestIds) {
      const params = new URLSearchParams({
        includeQRCode: tagConfig.value.includeQRCode,
        includeBarcode: tagConfig.value.includeBarcode,
        includeLogo: tagConfig.value.includeLogo,
        size: tagConfig.value.size,
        layout: tagConfig.value.layout
      });
      const pdfUrl = `${api.defaults.baseURL}/property-tags/print/${requestIds}?${params.toString()}`;
      window.open(pdfUrl, '_blank');
    } else {
      $q.notify({
        type: 'warning',
        message: 'Tags generated but no request IDs returned'
      });
    }

    showTagDialog.value = false;
    selectedDocs.value = [];
    await fetchIssuedDocuments();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to generate tags',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    generating.value = false;
  }
};

const printSingleDocument = async (doc) => {
  try {
    const pdfUrl = `${api.defaults.baseURL}/property-tags/print/${doc.id}?includeQRCode=${tagConfig.value.includeQRCode}&includeBarcode=${tagConfig.value.includeBarcode}&includeLogo=${tagConfig.value.includeLogo}&size=${encodeURIComponent(tagConfig.value.size)}&layout=${encodeURIComponent(tagConfig.value.layout)}`;
    window.open(pdfUrl, '_blank');
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to print tags',
      caption: error.response?.data?.message || error.message
    });
  }
};

const printPropertyTags = async () => {
  await generateAndPrintTags();
};

const viewDocumentPDF = (doc) => {
  const endpoint = doc.document_type === 'ICS' ? 'ics' : 'par';
  const url = `${api.defaults.baseURL}/forms/pdf/preview/${endpoint}/${doc.id}`;
  window.open(url, '_blank');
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
  fetchIssuedDocuments();
});
</script>

<style scoped>
.property-tag-preview {
  border: 2px dashed #ccc;
  padding: 16px;
  border-radius: 8px;
  background: white;
}

.tag-header {
  display: flex;
  align-items: center;
  border-bottom: 1px solid #ddd;
  padding-bottom: 8px;
}

.tag-content {
  font-size: 12px;
  line-height: 1.6;
}

.tag-qr {
  text-align: center;
  padding-top: 8px;
  border-top: 1px solid #ddd;
}

.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
