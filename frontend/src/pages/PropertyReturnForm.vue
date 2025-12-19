<template>
  <q-page padding>
    <div class="row q-col-gutter-md">
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="row items-center">
              <div class="col">
                <div class="text-h5">Property Return Slip (PRS)</div>
                <div class="text-caption text-grey-7">Return property for disposal, repair, or other purposes</div>
              </div>
              <div class="col-auto">
                <q-btn label="Back" icon="arrow_back" flat @click="$router.back()" />
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- PRS Form -->
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <q-form @submit="submitPRS" class="q-gutter-md">
              <!-- Header Information -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.prs_no"
                    label="PRS No. *"
                    outlined
                    dense
                    :rules="[val => !!val || 'PRS No. is required']"
                  />
                </div>
                <div class="col-12 col-md-6">
                  <q-input
                    v-model="form.date"
                    label="Date *"
                    type="date"
                    outlined
                    dense
                    :rules="[val => !!val || 'Date is required']"
                  />
                </div>
              </div>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-4">
                  <q-select
                    v-model="form.office_id"
                    :options="offices"
                    option-value="id"
                    option-label="name"
                    emit-value
                    map-options
                    label="Office *"
                    outlined
                    dense
                    :rules="[val => !!val || 'Office is required']"
                  />
                </div>
                <div class="col-12 col-md-4">
                  <q-select
                    v-model="form.fund_cluster_id"
                    :options="fundClusters"
                    option-value="id"
                    option-label="name"
                    emit-value
                    map-options
                    label="Fund Cluster *"
                    outlined
                    dense
                    :rules="[val => !!val || 'Fund cluster is required']"
                  />
                </div>
                <div class="col-12 col-md-4">
                  <q-input
                    v-model="form.place_of_storage"
                    label="Place of Storage *"
                    outlined
                    dense
                    :rules="[val => !!val || 'Place of storage is required']"
                  />
                </div>
              </div>

              <!-- Purpose -->
              <div class="q-gutter-sm">
                <div class="text-subtitle2">Purpose *</div>
                <q-option-group
                  v-model="form.purpose"
                  :options="purposeOptions"
                  color="primary"
                  inline
                />
                <q-input
                  v-if="form.purpose === 'OTHERS'"
                  v-model="form.purpose_others"
                  label="Please specify"
                  outlined
                  dense
                  class="q-mt-sm"
                />
              </div>

              <!-- Items Table -->
              <div class="q-mt-md">
                <div class="row items-center q-mb-sm">
                  <div class="text-subtitle2">Items</div>
                  <q-space />
                  <q-btn
                    label="Add Item"
                    icon="add"
                    color="primary"
                    size="sm"
                    @click="addItem"
                  />
                </div>
                <q-table
                  :rows="form.items"
                  :columns="itemColumns"
                  row-key="id"
                  flat
                  bordered
                  dense
                >
                  <template v-slot:body-cell-item="props">
                    <q-td :props="props">
                      {{ props.rowIndex + 1 }}
                    </q-td>
                  </template>

                  <template v-slot:body-cell-quantity="props">
                    <q-td :props="props">
                      <q-input
                        v-model.number="props.row.quantity"
                        type="number"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-unit="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.unit"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-description="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.description"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-property_no="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.property_no"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-ics_par_no="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.ics_par_no"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-unit_value="props">
                    <q-td :props="props">
                      <q-input
                        v-model.number="props.row.unit_value"
                        type="number"
                        dense
                        borderless
                        prefix="₱"
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-total_value="props">
                    <q-td :props="props">
                      ₱{{ (props.row.quantity * props.row.unit_value).toFixed(2) }}
                    </q-td>
                  </template>

                  <template v-slot:body-cell-actions="props">
                    <q-td :props="props">
                      <q-btn
                        icon="delete"
                        size="sm"
                        flat
                        color="negative"
                        @click="removeItem(props.rowIndex)"
                      />
                    </q-td>
                  </template>
                </q-table>
              </div>

              <!-- Certification -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <div class="text-subtitle2 q-mb-sm">Returned by:</div>
                  <q-input v-model="form.returned_by" label="Name and Signature" outlined dense />
                  <q-input v-model="form.returned_date" label="Date" type="date" outlined dense class="q-mt-sm" />
                </div>
                <div class="col-12 col-md-6">
                  <div class="text-subtitle2 q-mb-sm">Accepted by:</div>
                  <q-input
                    v-model="form.accepted_by"
                    label="Name"
                    outlined
                    dense
                    readonly
                    hint="SHERYL ROSE F. TECUICO - AO I/Acting Supply Officer"
                  />
                  <q-input v-model="form.accepted_date" label="Date" type="date" outlined dense class="q-mt-sm" />
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="row q-gutter-sm justify-end">
                <q-btn label="Cancel" color="grey" outline @click="$router.back()" />
                <q-btn label="Preview PDF" color="secondary" outline @click="previewPDF" />
                <q-btn label="Submit PRS" type="submit" color="primary" :loading="submitting" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- PDF Preview Dialog -->
    <q-dialog v-model="showPdfPreview" maximized>
      <q-card>
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">PRS Preview</div>
          <q-space />
          <q-btn icon="download" label="Download" flat @click="downloadPDF" />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="q-pa-none" style="height: calc(100vh - 100px);">
          <iframe :src="pdfPreviewUrl" width="100%" height="100%" style="border: none;"></iframe>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const $q = useQuasar();
const router = useRouter();
const route = useRoute();

const submitting = ref(false);
const showPdfPreview = ref(false);
const pdfPreviewUrl = ref('');
const offices = ref([]);
const fundClusters = ref([]);

const form = ref({
  prs_no: '',
  date: new Date().toISOString().split('T')[0],
  office_id: null,
  fund_cluster_id: null,
  place_of_storage: '',
  purpose: 'DISPOSAL',
  purpose_others: '',
  items: [],
  returned_by: '',
  returned_date: '',
  accepted_by: 'SHERYL ROSE F. TECUICO',
  accepted_date: ''
});

const purposeOptions = [
  { label: 'DISPOSAL', value: 'DISPOSAL' },
  { label: 'REPAIR', value: 'REPAIR' },
  { label: 'RETURNED', value: 'RETURNED' },
  { label: 'OTHERS', value: 'OTHERS' }
];

const itemColumns = [
  { name: 'item', label: 'Item', field: '', align: 'center' },
  { name: 'quantity', label: 'Qty', field: 'quantity', align: 'center' },
  { name: 'unit', label: 'Unit', field: 'unit', align: 'center' },
  { name: 'description', label: 'Description', field: 'description', align: 'left' },
  { name: 'property_no', label: 'Property No.', field: 'property_no', align: 'left' },
  { name: 'ics_par_no', label: 'ICS/PAR No.', field: 'ics_par_no', align: 'left' },
  { name: 'unit_value', label: 'Unit Value', field: 'unit_value', align: 'right' },
  { name: 'total_value', label: 'Total Value', field: '', align: 'right' },
  { name: 'actions', label: 'Actions', field: '', align: 'center' }
];

onMounted(async () => {
  await Promise.all([fetchOffices(), fetchFundClusters()]);

  // If items were selected from previous page
  if (route.query.items) {
    const itemIds = route.query.items.split(',');
    await loadSelectedItems(itemIds);
  }
});

async function fetchOffices() {
  try {
    const response = await api.get('/offices');
    offices.value = response.data;
  } catch (error) {
    console.error('Error fetching offices:', error);
  }
}

async function fetchFundClusters() {
  try {
    const response = await api.get('/fund-clusters');
    fundClusters.value = response.data;
  } catch (error) {
    console.error('Error fetching fund clusters:', error);
  }
}

async function loadSelectedItems(itemIds) {
  try {
    const response = await api.get('/inventory/items', {
      params: { ids: itemIds.join(',') }
    });
    form.value.items = response.data.map(item => ({
      id: item.id,
      quantity: item.quantity || 1,
      unit: item.unit || '',
      description: item.description || '',
      property_no: item.property_no || '',
      ics_par_no: item.ics_par_no || '',
      unit_value: item.unit_value || 0
    }));
  } catch (error) {
    console.error('Error loading items:', error);
  }
}

function addItem() {
  form.value.items.push({
    id: Date.now(),
    quantity: 1,
    unit: '',
    description: '',
    property_no: '',
    ics_par_no: '',
    unit_value: 0
  });
}

function removeItem(index) {
  form.value.items.splice(index, 1);
}

async function submitPRS() {
  if (form.value.items.length === 0) {
    $q.notify({
      type: 'warning',
      message: 'Please add at least one item'
    });
    return;
  }

  submitting.value = true;
  try {
    await api.post('/property-return-slips', form.value);
    $q.notify({
      type: 'positive',
      message: 'PRS submitted successfully',
      icon: 'check_circle'
    });
    router.push({ name: 'PropertyActionDecision' });
  } catch (error) {
    console.error('Error submitting PRS:', error);
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Failed to submit PRS'
    });
  } finally {
    submitting.value = false;
  }
}

async function previewPDF() {
  try {
    // For now, create a temporary PRS to preview
    const response = await api.post('/property-return-slips/preview', form.value);
    pdfPreviewUrl.value = `${api.defaults.baseURL}/forms/pdf/preview/prs/${response.data.id}`;
    showPdfPreview.value = true;
  } catch (error) {
    console.error('Error generating preview:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to generate preview'
    });
  }
}

function downloadPDF() {
  window.open(pdfPreviewUrl.value.replace('preview', 'download'), '_blank');
}
</script>
