<template>
  <q-page padding>
    <div class="row q-col-gutter-md">
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <div class="row items-center">
              <div class="col">
                <div class="text-h5">Property Transfer Report (PTR)</div>
                <div class="text-caption text-grey-7">Transfer property from one office/person to another</div>
              </div>
              <div class="col-auto">
                <q-btn label="Back" icon="arrow_back" flat @click="$router.back()" />
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- PTR Form -->
      <div class="col-12">
        <q-card flat bordered>
          <q-card-section>
            <q-form @submit="submitPTR">
              <!-- Header Information -->
              <div class="row">
                <div class="col-12 col-md-6 q-pa-xs">
                  <q-input
                    v-model="form.ptr_no"
                    label="PTR No. *"
                    outlined
                    dense
                    :rules="[val => !!val || 'PTR No. is required']"
                  />
                </div>
                <div class="col-12 col-md-6 q-pa-xs">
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

              <div class="row">
                <div class="col-12 col-md-4 q-pa-xs">
                  <q-select
                    v-model="form.from_office_id"
                    :options="offices"
                    option-value="id"
                    option-label="name"
                    emit-value
                    map-options
                    label="From (Office/Officer) *"
                    outlined
                    dense
                    :rules="[val => !!val || 'From office is required']"
                  />
                </div>
                <div class="col-12 col-md-4 q-pa-xs">
                  <q-select
                    v-model="form.to_office_id"
                    :options="offices"
                    option-value="id"
                    option-label="name"
                    emit-value
                    map-options
                    label="To (Office/Officer) *"
                    outlined
                    dense
                    :rules="[val => !!val || 'To office is required']"
                  />
                </div>
                <div class="col-12 col-md-4 q-pa-xs">
                  <q-select
                    v-model="form.fund_cluster_id"
                    :options="fundClusters.map(fc => ({ label: `${fc.code} - ${fc.description}`.trim(), value: fc.id }))"
                    label="Fund Cluster *"
                    outlined
                    dense
                    emit-value
                    map-options
                    :rules="[val => !!val || 'Fund cluster is required']"
                  />
                </div>
              </div>

              <!-- Transfer Type -->
              <div class="q-gutter-sm">
                <div class="text-subtitle2">Transfer Type *</div>
                <q-option-group
                  v-model="form.transfer_type"
                  :options="transferTypes"
                  color="primary"
                  inline
                />
                <q-input
                  v-if="form.transfer_type === 'Others'"
                  v-model="form.transfer_type_others"
                  label="Please specify"
                  outlined
                  dense
                  class="q-mt-sm"
                />
              </div>

              <!-- Items Table -->
              <div class="q-mt-md">
                <div class="row items-center q-mb-sm">
                  <div class="text-subtitle2">Property Items</div>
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
                  <template v-slot:body-cell-date_acquired="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.date_acquired"
                        type="date"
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

                  <template v-slot:body-cell-description="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.description"
                        dense
                        borderless
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-amount="props">
                    <q-td :props="props">
                      <q-input
                        v-model.number="props.row.amount"
                        type="number"
                        dense
                        borderless
                        prefix="₱"
                      />
                    </q-td>
                  </template>

                  <template v-slot:body-cell-condition="props">
                    <q-td :props="props">
                      <q-input
                        v-model="props.row.condition"
                        dense
                        borderless
                      />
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

              <!-- Reason for Transfer -->
              <q-input
                class="q-mt-md"
                v-model="form.reason"
                label="Reason for Transfer *"
                outlined
                type="textarea"
                rows="3"
                :rules="[val => !!val || 'Reason is required']"
              />

              <!-- Signature Fields -->
              <div class="row q-col-gutter-md">
                <div class="col-12 col-md-6">
                  <div class="text-subtitle2 q-mb-sm">Released/Turn Over by:</div>
                  <q-input v-model="form.released_by_name" label="Name" outlined dense />
                  <q-input v-model="form.released_by_position" label="Position" outlined dense class="q-mt-sm" />
                  <q-input v-model="form.released_date" label="Date" type="date" outlined dense class="q-mt-sm" />
                </div>
                <div class="col-12 col-md-6">
                  <div class="text-subtitle2 q-mb-sm">Received/Accepted by:</div>
                  <q-input
                    v-model="form.received_by_name"
                    label="Name"
                    outlined
                    dense
                    readonly
                    hint="SHERYL ROSE F. TECUICO"
                  />
                  <q-input
                    v-model="form.received_by_position"
                    label="Position"
                    outlined
                    dense
                    class="q-mt-sm"
                    readonly
                    hint="AO I/Acting Supply Officer"
                  />
                  <q-input v-model="form.received_date" label="Date" type="date" outlined dense class="q-mt-sm" />
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="row q-gutter-sm justify-end q-mt-md">
                <q-btn label="Cancel" color="grey" outline @click="$router.back()" />
                <q-btn label="Preview PDF" color="secondary" outline @click="previewPDF" />
                <q-btn label="Submit PTR" type="submit" color="primary" :loading="submitting" />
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
          <div class="text-h6">PTR Preview</div>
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
import { useUserStore } from 'stores/user-store';

const $q = useQuasar();
const router = useRouter();
const route = useRoute();
const userStore = useUserStore();

const submitting = ref(false);
const showPdfPreview = ref(false);
const pdfPreviewUrl = ref('');
const offices = ref([]);
const fundClusters = ref([]);

const form = ref({
  ptr_no: '',
  date: new Date().toISOString().split('T')[0],
  from_office_id: null,
  to_office_id: null,
  fund_cluster_id: null,
  transfer_type: 'Reassignment',
  transfer_type_others: '',
  reason: '',
  items: [],
  released_by_name: '',
  released_by_position: '',
  released_date: '',
  received_by_name: 'SHERYL ROSE F. TECUICO',
  received_by_position: 'AO I/Acting Supply Officer',
  received_date: ''
});

const transferTypes = [
  { label: 'Reassignment', value: 'Reassignment' },
  { label: 'Relocate', value: 'Relocate' },
  { label: 'Others (specify)', value: 'Others' }
];

const itemColumns = [
  { name: 'date_acquired', label: 'Date Acquired', field: 'date_acquired', align: 'left' },
  { name: 'property_no', label: 'Property No.', field: 'property_no', align: 'left' },
  { name: 'description', label: 'Description', field: 'description', align: 'left' },
  { name: 'amount', label: 'Amount', field: 'amount', align: 'right' },
  { name: 'condition', label: 'Condition of PPE', field: 'condition', align: 'left' },
  { name: 'actions', label: 'Actions', field: '', align: 'center' }
];

onMounted(async () => {
  await Promise.all([fetchOffices(), fetchFundClusters()]);

  // Auto-generate PTR No.
  const today = new Date();
  const yyyymmdd = today.toISOString().slice(0, 10).replace(/-/g, '');
  form.value.ptr_no = `PTR-${yyyymmdd}-${Math.floor(1000 + Math.random() * 9000)}`;

  // Auto-fill From Office from query param if provided, else use user info
  if (route.query.from_office_id) {
    form.value.from_office_id = route.query.from_office_id;
  } else if (userStore.details?.office_id) {
    form.value.from_office_id = userStore.details.office_id;
  }

  // Fund Cluster auto-fill: match by id if available, else default to first
  if (userStore.details?.fund_cluster_id) {
    const match = fundClusters.value.find(fc => fc.id == userStore.details.fund_cluster_id);
    form.value.fund_cluster_id = match ? match.id : '';
  } else if (fundClusters.value.length > 0) {
    form.value.fund_cluster_id = fundClusters.value[0].id;
  }

  // Auto-fill Turn Over By fields
  if (userStore.details?.name) {
    form.value.released_by_name = userStore.details.name;
  }
  if (userStore.details?.position) {
    form.value.released_by_position = userStore.details.position;
  }

  // If items were selected from previous page
  if (route.query.item_id) {
    await loadSelectedItems([route.query.item_id]);
  } else if (route.query.items) {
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
      date_acquired: item.date_acquired || '',
      property_no: item.property_no || '',
      description: item.description || '',
      amount: item.amount || 0,
      condition: item.condition || 'Good'
    }));
  } catch (error) {
    console.error('Error loading items:', error);
  }
}

function addItem() {
  form.value.items.push({
    id: Date.now(),
    date_acquired: '',
    property_no: '',
    description: '',
    amount: 0,
    condition: 'Good'
  });
}

function removeItem(index) {
  form.value.items.splice(index, 1);
}

async function submitPTR() {
  if (form.value.items.length === 0) {
    $q.notify({
      type: 'warning',
      message: 'Please add at least one item'
    });
    return;
  }

  submitting.value = true;
  try {
    await api.post('/property-transfers', form.value);
    $q.notify({
      type: 'positive',
      message: 'PTR submitted successfully',
      icon: 'check_circle'
    });
    router.push({ name: 'PropertyActionDecision' });
  } catch (error) {
    console.error('Error submitting PTR:', error);
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Failed to submit PTR'
    });
  } finally {
    submitting.value = false;
  }
}

async function previewPDF() {
  try {
    // For now, create a temporary PTR to preview
    const response = await api.post('/property-transfers/preview', form.value);
    pdfPreviewUrl.value = `${api.defaults.baseURL}/forms/pdf/preview/ptr/${response.data.id}`;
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
