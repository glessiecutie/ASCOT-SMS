<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Inspector - Item Receiving & Inspection</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchDeliveredItems"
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
      @update:model-value="fetchDeliveredItems"
    >
      <q-tab name="For_Inspection" label="Pending Inspection" />
      <q-tab name="Inspected" label="Inspected" />
      <q-tab name="IAR_Completed" label="Forwarded to SPMU" />
      <q-tab name="all" label="All Items" />
    </q-tabs>

    <!-- Delivered Items Table -->
    <q-card flat bordered>
      <q-table
        :rows="deliveredItems"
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
          <q-chip color="primary" text-color="white" icon="inventory">
            {{ deliveredItems.length }} Items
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

        <template v-slot:body-cell-inspection_status="props">
          <q-td :props="props">
            <div class="q-gutter-xs">
              <q-badge
                v-if="props.row.inspection_completed"
                color="green"
                label="Inspection completed ✓"
              />
              <q-badge
                v-else-if="props.row.status === 'For_Inspection'"
                color="orange"
                label="Pending"
              />
              <q-badge
                v-if="props.row.status === 'IAR_Completed'"
                color="blue"
                label="Forwarded ✓"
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
                @click="viewItemDetails(props.row)"
              >
                <q-tooltip>View Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'For_Inspection' && !props.row.inspection_completed"
                dense
                flat
                round
                color="orange"
                icon="fact_check"
                @click="openInspectionDialog(props.row)"
              >
                <q-tooltip>Inspect Items</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.inspection_completed && props.row.status === 'Inspected'"
                dense
                flat
                round
                color="positive"
                icon="forward"
                @click="forwardToSPMU(props.row)"
              >
                <q-tooltip>Forward to SPMU Head</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.iar_id"
                dense
                flat
                round
                color="indigo"
                icon="picture_as_pdf"
                @click="viewIARPDF(props.row.iar_id)"
              >
                <q-tooltip>View IAR PDF</q-tooltip>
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

    <!-- Inspection Dialog -->
    <q-dialog v-model="showInspectionDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-orange text-white">
          <q-icon name="fact_check" />
          <div class="text-h6 q-ml-sm">Item Inspection</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedItem">
            <!-- Item Header -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Delivery Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedItem.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold">{{ selectedItem.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedItem.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Total Cost</div>
                      <div class="text-weight-bold">₱{{ formatMoney(selectedItem.canvassed_total) }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Inspection Form -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Inspection Details</div>
                  <div class="text-caption">Record inspection information for delivered items</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="inspectionForm.inspection_date"
                        label="Inspection Date *"
                        type="date"
                        outlined
                        dense
                        :rules="[val => !!val || 'Inspection date is required']"
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="inspectionForm.delivery_date"
                        label="Delivery Date"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="inspectionForm.supplier_name"
                        label="Supplier Name"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="inspectionForm.invoice_number"
                        label="Invoice Number"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="inspectionForm.delivery_receipt"
                        label="Delivery Receipt Number"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-select
                        v-model="inspectionForm.overall_condition"
                        :options="conditionOptions"
                        label="Overall Condition *"
                        outlined
                        dense
                        :rules="[val => !!val || 'Overall condition is required']"
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Inspection Table -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Item-by-Item Inspection</div>
                  <div class="text-caption">Verify each item's condition, quantity, and quality</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th>Description</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 100px">Qty Ordered</th>
                        <th style="width: 100px">Qty Delivered *</th>
                        <th style="width: 100px">Qty Accepted *</th>
                        <th style="width: 150px">Condition *</th>
                        <th style="width: 200px">Remarks</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in inspectionItems" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td>
                          <q-input
                            v-model.number="item.quantity_delivered"
                            type="number"
                            min="0"
                            dense
                            borderless
                            :rules="[val => val >= 0 || 'Must be >= 0']"
                          />
                        </td>
                        <td>
                          <q-input
                            v-model.number="item.quantity_accepted"
                            type="number"
                            min="0"
                            :max="item.quantity_delivered"
                            dense
                            borderless
                            :rules="[val => val >= 0 && val <= item.quantity_delivered || 'Invalid']"
                          />
                        </td>
                        <td>
                          <q-select
                            v-model="item.condition"
                            :options="itemConditionOptions"
                            dense
                            borderless
                          />
                        </td>
                        <td>
                          <q-input
                            v-model="item.inspection_remarks"
                            dense
                            borderless
                            placeholder="Notes..."
                          />
                        </td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Inspection Summary -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Inspector's Notes & Summary</div>
                </q-card-section>
                <q-card-section>
                  <q-input
                    v-model="inspectionForm.inspector_notes"
                    label="Inspector's Notes"
                    type="textarea"
                    outlined
                    rows="4"
                    hint="Any additional observations, defects, or issues found during inspection"
                  />
                </q-card-section>
              </q-card>
            </div>

            <!-- Inspection Instructions -->
            <div class="col-12">
              <q-banner class="bg-blue-1 text-blue-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="info" color="blue" size="md" />
                </template>
                <div class="text-weight-bold">Inspection Instructions</div>
                <div class="q-mt-sm">
                  1. Verify delivery date and supplier information<br>
                  2. Inspect each item for quality, condition, and specifications<br>
                  3. Record actual quantity delivered and quantity accepted<br>
                  4. Note item condition (Good, Damaged, Incomplete, Defective)<br>
                  5. Add remarks for any discrepancies or issues<br>
                  6. Complete inspection and forward to SPMU Head for final approval
                </div>
              </q-banner>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Complete Inspection"
            color="primary"
            icon="check_circle"
            @click="completeInspection"
            :loading="submitting"
            :disable="!canCompleteInspection"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Item Details View Dialog -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Item Details</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="viewItem">
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ viewItem.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold">{{ viewItem.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ viewItem.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Status</div>
                      <q-badge :color="getStatusColor(viewItem.status)" :label="formatStatus(viewItem.status)" />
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
                    <th>Qty Ordered</th>
                    <th>Qty Delivered</th>
                    <th>Qty Accepted</th>
                    <th>Condition</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in viewItem.items" :key="item.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.description }}</td>
                    <td>{{ item.unit }}</td>
                    <td class="text-center">{{ item.quantity_requested }}</td>
                    <td class="text-center">{{ item.quantity_delivered || 'N/A' }}</td>
                    <td class="text-center">{{ item.quantity_accepted || 'N/A' }}</td>
                    <td>
                      <q-badge
                        v-if="item.item_condition"
                        :color="getConditionColor(item.item_condition)"
                        :label="item.item_condition"
                      />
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
const deliveredItems = ref([]);
const statusFilter = ref('For_Inspection');
const searchFilter = ref('');
const showInspectionDialog = ref(false);
const showDetailsDialog = ref(false);
const selectedItem = ref(null);
const viewItem = ref(null);
const inspectionItems = ref([]);

const pagination = ref({
  rowsPerPage: 15
});

const inspectionForm = ref({
  inspection_date: new Date().toISOString().split('T')[0],
  delivery_date: '',
  supplier_name: '',
  invoice_number: '',
  delivery_receipt: '',
  overall_condition: 'Good',
  inspector_notes: ''
});

const conditionOptions = ['Good', 'Acceptable', 'Damaged', 'Incomplete', 'Defective'];
const itemConditionOptions = ['Good', 'Acceptable', 'Damaged', 'Incomplete', 'Defective', 'Missing'];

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
    format: (val) => val?.full_name || 'N/A',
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
    name: 'inspection_status',
    label: 'Inspection Status',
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
const canCompleteInspection = computed(() => {
  return inspectionForm.value.inspection_date &&
         inspectionForm.value.overall_condition &&
         inspectionItems.value.every(item =>
           item.quantity_delivered >= 0 &&
           item.quantity_accepted >= 0 &&
           item.condition
         );
});

// Methods
const fetchDeliveredItems = async () => {
  loading.value = true;
  try {
    let status = statusFilter.value;
    if (status === 'all') {
      status = 'For_Inspection,Inspected,IAR_Completed';
    }

    const response = await api.get('/inspector/delivered-items', {
      params: { status }
    });

    deliveredItems.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load delivered items',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewItemDetails = async (item) => {
  try {
    const response = await api.get(`/requests/ris/view/${item.id}`);
    viewItem.value = {
      ...item,
      items: response.data.items || []
    };
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load item details',
      caption: error.response?.data?.message || error.message
    });
  }
};

const openInspectionDialog = async (item) => {
  try {
    const response = await api.get(`/requests/ris/view/${item.id}`);
    selectedItem.value = item;
    inspectionItems.value = (response.data.items || []).map(i => ({
      ...i,
      quantity_delivered: i.quantity_requested,
      quantity_accepted: i.quantity_requested,
      condition: 'Good',
      inspection_remarks: ''
    }));
    console.log(item);
    // Pre-fill supplier info if available
    inspectionForm.value.supplier_name = response.data.linked_pr_supplier || '';

    showInspectionDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to open inspection dialog',
      caption: error.response?.data?.message || error.message
    });
  }
};

const completeInspection = async () => {
  if (!canCompleteInspection.value) return;

  submitting.value = true;
  try {
    await api.post('/inspector/complete-inspection', {
      request_id: selectedItem.value.id,
      inspection: {
        ...inspectionForm.value,
        inspected_by: userStore.details.id,
        inspector_name: userStore.details.full_name || userStore.details.name || userStore.details.username
      },
      items: inspectionItems.value.map(item => ({
        id: item.id,
        quantity_delivered: item.quantity_delivered,
        quantity_accepted: item.quantity_accepted,
        condition: item.condition,
        inspection_remarks: item.inspection_remarks,
        unit_cost: item.actual_unit_cost || item.estimated_unit_cost || 0
      }))
    });

    $q.notify({
      type: 'positive',
      message: 'Inspection completed successfully',
      icon: 'check_circle'
    });

    showInspectionDialog.value = false;
    await fetchDeliveredItems();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to complete inspection',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const forwardToSPMU = async (item) => {
  $q.dialog({
    title: 'Forward to SPMU Head',
    message: `Forward inspected items from ${item.ris_number} to SPMU Head for final approval?`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    try {
      await api.post(`/inspector/forward-to-spmu/${item.id}`, {
        forwarded_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: 'Items forwarded to SPMU Head successfully',
        icon: 'check_circle'
      });

      await fetchDeliveredItems();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to forward to SPMU',
        caption: error.response?.data?.message || error.message
      });
    }
  });
};

const viewIARPDF = (iarId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/iar/${iarId}`;
  window.open(url, '_blank');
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
    'For_Inspection': 'orange',
    'Inspected': 'blue',
    'IAR_Completed': 'green',
    'Processed': 'positive'
  };
  return colorMap[status] || 'grey';
};

const getConditionColor = (condition) => {
  const colorMap = {
    'Good': 'green',
    'Acceptable': 'blue',
    'Damaged': 'red',
    'Incomplete': 'orange',
    'Defective': 'red',
    'Missing': 'red'
  };
  return colorMap[condition] || 'grey';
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
  fetchDeliveredItems();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
