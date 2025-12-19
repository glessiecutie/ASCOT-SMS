<template>
  <q-page padding>
    <div class="q-pa-md">
      <div class="text-h4 q-mb-md">IAR - Inspection & Acceptance Report</div>
      <div class="text-subtitle1 text-grey-7 q-mb-lg">
        Create and complete Inspection & Acceptance Reports for delivered items
      </div>

      <!-- Stats Cards -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-md-4">
          <q-card class="bg-orange-2">
            <q-card-section>
              <div class="text-h6">{{ stats.awaiting_delivery }}</div>
              <div class="text-caption">Awaiting Delivery</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-md-4">
          <q-card class="bg-blue-2">
            <q-card-section>
              <div class="text-h6">{{ stats.iar_created }}</div>
              <div class="text-caption">IAR Created (Pending Inspection)</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-md-4">
          <q-card class="bg-green-2">
            <q-card-section>
              <div class="text-h6">{{ stats.completed }}</div>
              <div class="text-caption">Completed This Month</div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Filters -->
      <div class="row q-col-gutter-md q-mb-md">
        <div class="col-12 col-md-4">
          <q-select
            v-model="statusFilter"
            :options="statusOptions"
            label="Filter by Status"
            outlined
            dense
            @update:model-value="fetchRequests"
          />
        </div>
        <div class="col-12 col-md-4">
          <q-input
            v-model="searchQuery"
            label="Search RIS Number"
            outlined
            dense
            clearable
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
        </div>
      </div>

      <!-- Requests Table -->
      <q-table
        :rows="filteredRequests"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        bordered
      >
        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="formatStatus(props.row.status)"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <div class="q-gutter-sm">
              <q-btn
                v-if="props.row.status === 'Awaiting_Delivery' && !props.row.iar_created"
                size="sm"
                color="primary"
                label="Create IAR"
                @click="openCreateIARDialog(props.row)"
                dense
              />
              <q-btn
                v-else-if="props.row.status === 'IAR_Created'"
                size="sm"
                color="orange"
                label="Complete Inspection"
                @click="openInspectionDialog(props.row)"
                dense
              />
              <q-btn
                v-if="props.row.iar_created"
                size="sm"
                color="grey"
                label="View IAR"
                @click="viewIAR(props.row)"
                dense
                flat
              />
            </div>
          </q-td>
        </template>
      </q-table>

      <!-- Create IAR Dialog -->
      <q-dialog v-model="showCreateIARDialog" persistent>
        <q-card style="min-width: 600px">
          <q-card-section class="bg-primary text-white">
            <div class="text-h6">Create Inspection & Acceptance Report</div>
            <div class="text-subtitle2">RIS: {{ selectedRequest?.ris_number }}</div>
          </q-card-section>

          <q-card-section>
            <div class="q-gutter-md">
              <q-input
                v-model="iarForm.iar_number"
                label="IAR Number *"
                outlined
                dense
                :rules="[val => !!val || 'IAR Number is required']"
              />

              <q-input
                v-model="iarForm.supplier_name"
                label="Supplier Name *"
                outlined
                dense
                :rules="[val => !!val || 'Supplier name is required']"
              />

              <q-input
                v-model="iarForm.date_received"
                label="Date Received *"
                type="date"
                outlined
                dense
                :rules="[val => !!val || 'Date is required']"
              />

              <q-select
                v-model="iarForm.inspected_by_user_id"
                :options="inspectorOptions"
                label="Inspector *"
                outlined
                dense
                option-label="full_name"
                option-value="id"
                emit-value
                map-options
              />

              <q-input
                v-model="iarForm.sub_inspectors"
                label="Sub-Inspectors (comma-separated)"
                outlined
                dense
                hint="Enter names separated by commas"
              />
            </div>
          </q-card-section>

          <q-card-actions align="right">
            <q-btn label="Cancel" color="grey" flat @click="showCreateIARDialog = false" />
            <q-btn label="Create IAR" color="primary" @click="createIAR" :loading="submitting" />
          </q-card-actions>
        </q-card>
      </q-dialog>

      <!-- Complete Inspection Dialog -->
      <q-dialog v-model="showInspectionDialog" persistent fullWidth fullHeight>
        <q-card style="max-width: 1200px; width: 100%">
          <q-card-section class="bg-orange text-white">
            <div class="text-h6">Complete Inspection</div>
            <div class="text-subtitle2">IAR: {{ selectedRequest?.iar_number }}</div>
          </q-card-section>

          <q-card-section class="q-pa-none">
            <q-splitter v-model="splitterModel" style="height: 70vh">
              <template v-slot:before>
                <div class="q-pa-md">
                  <div class="text-h6 q-mb-md">Items to Inspect</div>

                  <q-list bordered separator>
                    <q-item
                      v-for="item in inspectionItems"
                      :key="item.id"
                      clickable
                      :active="selectedItemId === item.id"
                      @click="selectItem(item)"
                    >
                      <q-item-section>
                        <q-item-label>{{ item.description }}</q-item-label>
                        <q-item-label caption>
                          Qty Ordered: {{ item.quantity_ordered }} {{ item.unit }}
                        </q-item-label>
                      </q-item-section>
                      <q-item-section side>
                        <q-icon
                          :name="item.acceptance_status === 'Accepted' ? 'check_circle' : 'pending'"
                          :color="item.acceptance_status === 'Accepted' ? 'green' : 'grey'"
                        />
                      </q-item-section>
                    </q-item>
                  </q-list>
                </div>
              </template>

              <template v-slot:after>
                <div class="q-pa-md" v-if="selectedItem">
                  <div class="text-h6 q-mb-md">Inspection Details</div>

                  <div class="q-gutter-md">
                    <q-input
                      v-model.number="selectedItem.quantity_delivered"
                      label="Quantity Delivered"
                      type="number"
                      outlined
                      dense
                    />

                    <q-input
                      v-model.number="selectedItem.quantity_accepted"
                      label="Quantity Accepted"
                      type="number"
                      outlined
                      dense
                    />

                    <q-input
                      v-model.number="selectedItem.quantity_defective"
                      label="Quantity Defective"
                      type="number"
                      outlined
                      dense
                    />

                    <q-select
                      v-model="selectedItem.acceptance_status"
                      :options="['Accepted', 'Rejected', 'Partial']"
                      label="Acceptance Status"
                      outlined
                      dense
                    />

                    <q-input
                      v-model="selectedItem.remarks"
                      label="Remarks"
                      type="textarea"
                      outlined
                      rows="3"
                    />

                    <q-input
                      v-if="selectedItem.quantity_defective > 0"
                      v-model="selectedItem.defective_remarks"
                      label="Defective Item Remarks"
                      type="textarea"
                      outlined
                      rows="2"
                    />

                    <q-btn
                      label="Save Item Inspection"
                      color="primary"
                      @click="saveItemInspection"
                      class="full-width"
                    />
                  </div>
                </div>
                <div v-else class="q-pa-md text-center text-grey-6">
                  Select an item to inspect
                </div>
              </template>
            </q-splitter>
          </q-card-section>

          <q-card-actions align="right" class="q-pa-md">
            <q-btn label="Close" color="grey" flat @click="showInspectionDialog = false" />
            <q-btn
              label="Complete & Submit IAR"
              color="orange"
              @click="completeInspection"
              :loading="submitting"
              :disable="!allItemsInspected"
            />
          </q-card-actions>
        </q-card>
      </q-dialog>
    </div>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { api } from 'src/boot/axios';
import { useQuasar } from 'quasar';

const $q = useQuasar();

const requests = ref([]);
const loading = ref(false);
const submitting = ref(false);
const statusFilter = ref('all');
const searchQuery = ref('');
const showCreateIARDialog = ref(false);
const showInspectionDialog = ref(false);
const selectedRequest = ref(null);
const selectedItem = ref(null);
const selectedItemId = ref(null);
const splitterModel = ref(40);
const inspectionItems = ref([]);
const inspectorOptions = ref([]);

const statusOptions = [
  { label: 'All', value: 'all' },
  { label: 'Awaiting Delivery', value: 'Awaiting_Delivery' },
  { label: 'IAR Created', value: 'IAR_Created' }
];

const iarForm = ref({
  iar_number: '',
  supplier_name: '',
  date_received: new Date().toISOString().split('T')[0],
  inspected_by_user_id: null,
  sub_inspectors: ''
});

const columns = [
  { name: 'ris_number', label: 'RIS Number', field: 'ris_number', align: 'left', sortable: true },
  { name: 'office_name', label: 'Office', field: 'office_name', align: 'left' },
  { name: 'pr_number', label: 'PR Number', field: 'pr_number', align: 'left' },
  { name: 'canvassed_total_cost', label: 'Total Cost', field: 'canvassed_total_cost', align: 'right', format: val => `₱${parseFloat(val || 0).toLocaleString()}` },
  { name: 'iar_number', label: 'IAR Number', field: 'iar_number', align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'center' },
  { name: 'actions', label: 'Actions', align: 'center' }
];

const stats = computed(() => ({
  awaiting_delivery: requests.value.filter(r => r.status === 'Awaiting_Delivery').length,
  iar_created: requests.value.filter(r => r.status === 'IAR_Created').length,
  completed: 0 // TODO: Add monthly completion count
}));

const filteredRequests = computed(() => {
  let filtered = requests.value;

  if (statusFilter.value !== 'all') {
    filtered = filtered.filter(r => r.status === statusFilter.value);
  }

  if (searchQuery.value) {
    filtered = filtered.filter(r =>
      r.ris_number?.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
  }

  return filtered;
});

const allItemsInspected = computed(() => {
  return inspectionItems.value.length > 0 &&
         inspectionItems.value.every(item => item.acceptance_status && item.quantity_delivered >= 0);
});

const fetchRequests = async () => {
  loading.value = true;
  try {
    const response = await api.get('/receiving/iar/awaiting-delivery');
    requests.value = response.data;
  } catch (error) {
    console.error('Failed to load requests', error);
    $q.notify({ type: 'negative', message: 'Failed to load requests' });
  } finally {
    loading.value = false;
  }
};

const fetchInspectors = async () => {
  try {
    const response = await api.get('/users', { params: { role: 'inspector' } });
    inspectorOptions.value = response.data;
  } catch (error) {
    console.error('Failed to load inspectors', error);
  }
};

const openCreateIARDialog = (request) => {
  selectedRequest.value = request;
  iarForm.value.iar_number = `IAR-${request.pr_number}-${Date.now()}`;
  showCreateIARDialog.value = true;
};

const createIAR = async () => {
  if (!iarForm.value.iar_number || !iarForm.value.supplier_name) {
    $q.notify({ type: 'warning', message: 'Please fill all required fields' });
    return;
  }

  submitting.value = true;
  try {
    await api.post('/receiving/iar/create', {
      pr_id: selectedRequest.value.pr_id,
      ...iarForm.value
    });

    $q.notify({ type: 'positive', message: 'IAR created successfully' });
    showCreateIARDialog.value = false;
    fetchRequests();

    // Reset form
    iarForm.value = {
      iar_number: '',
      supplier_name: '',
      date_received: new Date().toISOString().split('T')[0],
      inspected_by_user_id: null,
      sub_inspectors: ''
    };
  } catch (error) {
    console.error('Failed to create IAR', error);
    $q.notify({ type: 'negative', message: error.response?.data?.message || 'Failed to create IAR' });
  } finally {
    submitting.value = false;
  }
};

const openInspectionDialog = async (request) => {
  selectedRequest.value = request;

  try {
    // Fetch PR items for inspection
    const response = await api.get(`/pr/${request.pr_id}/items`);
    inspectionItems.value = response.data.map(item => ({
      ...item,
      quantity_delivered: item.quantity_ordered,
      quantity_accepted: item.quantity_ordered,
      quantity_defective: 0,
      acceptance_status: 'Accepted',
      remarks: '',
      defective_remarks: ''
    }));

    showInspectionDialog.value = true;
  } catch (error) {
    console.error('Failed to load items', error);
    $q.notify({ type: 'negative', message: 'Failed to load items' });
  }
};

const selectItem = (item) => {
  selectedItem.value = item;
  selectedItemId.value = item.id;
};

const saveItemInspection = () => {
  $q.notify({ type: 'positive', message: 'Item inspection saved' });
};

const completeInspection = async () => {
  if (!allItemsInspected.value) {
    $q.notify({ type: 'warning', message: 'Please inspect all items' });
    return;
  }

  submitting.value = true;
  try {
    await api.post('/receiving/iar/submit', {
      pr_id: selectedRequest.value.pr_id,
      iar_number: selectedRequest.value.iar_number,
      supplier_name: selectedRequest.value.supplier_name || 'Unknown',
      passed: inspectionItems.value.every(item => item.acceptance_status === 'Accepted'),
      inspected_by_user_id: selectedRequest.value.inspected_by,
      items: inspectionItems.value
    });

    $q.notify({ type: 'positive', message: 'Inspection completed successfully' });
    showInspectionDialog.value = false;
    fetchRequests();
  } catch (error) {
    console.error('Failed to complete inspection', error);
    $q.notify({ type: 'negative', message: error.response?.data?.message || 'Failed to complete inspection' });
  } finally {
    submitting.value = false;
  }
};

const viewIAR = (request) => {
  console.log('View IAR for request', request);
  $q.notify({ type: 'info', message: 'View IAR - Coming soon' });
};

const getStatusColor = (status) => {
  const colors = {
    'Awaiting_Delivery': 'orange',
    'IAR_Created': 'blue',
    'IAR_Completed': 'green'
  };
  return colors[status] || 'grey';
};

const formatStatus = (status) => {
  return status?.replace(/_/g, ' ') || '';
};

onMounted(() => {
  fetchRequests();
  fetchInspectors();
});
</script>
