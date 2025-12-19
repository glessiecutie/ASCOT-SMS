<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Admin Officer - Unserviceable Property & Waste Materials</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchUnserviceableItems"
        :loading="loading"
      >
        <q-tooltip>Refresh</q-tooltip>
      </q-btn>
    </div>

    <!-- Form Type Tabs -->
    <q-tabs
      v-model="formTypeFilter"
      dense
      class="text-grey q-mb-md"
      active-color="primary"
      indicator-color="primary"
      align="left"
      narrow-indicator
      @update:model-value="fetchUnserviceableItems"
    >
      <q-tab name="pending" label="Unserviceable Items (Pending Forms)" />
      <q-tab name="IIRUP" label="IIRUP Forms" />
      <q-tab name="WMR" label="WMR Forms" />
      <q-tab name="all" label="All Records" />
    </q-tabs>

    <!-- Unserviceable Items Table -->
    <q-card flat bordered>
      <q-table
        :rows="unserviceableItems"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        :filter="searchFilter"
        flat
        bordered
        selection="multiple"
        v-model:selected="selectedItems"
      >
        <template v-slot:top>
          <q-input
            v-model="searchFilter"
            outlined
            dense
            debounce="300"
            placeholder="Search property number, description..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-btn
            color="orange"
            icon="inventory"
            label="Prepare IIRUP"
            @click="openIIRUPDialog"
            :disable="selectedItems.length === 0"
            class="q-mr-sm"
          />
          <q-btn
            color="red"
            icon="delete_sweep"
            label="Prepare WMR"
            @click="openWMRDialog"
            :disable="selectedItems.length === 0"
          />
        </template>

        <template v-slot:body-cell-property_info="props">
          <q-td :props="props">
            <div class="text-weight-bold">{{ props.row.property_number }}</div>
            <div class="text-caption">{{ props.row.description }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-financial="props">
          <q-td :props="props">
            <div><strong>Cost:</strong> ₱{{ formatMoney(props.row.unit_cost) }}</div>
            <div v-if="props.row.accumulated_depreciation" class="text-caption text-grey">
              Depreciation: ₱{{ formatMoney(props.row.accumulated_depreciation) }}
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-condition="props">
          <q-td :props="props">
            <q-badge :color="getConditionColor(props.row.condition_status)" :label="props.row.condition_status" />
          </q-td>
        </template>

        <template v-slot:body-cell-form_status="props">
          <q-td :props="props">
            <div v-if="props.row.iirup_id">
              <q-badge color="orange" label="IIRUP" />
            </div>
            <div v-if="props.row.wmr_id" class="q-mt-xs">
              <q-badge color="red" label="WMR" />
            </div>
            <div v-if="!props.row.iirup_id && !props.row.wmr_id">
              <q-badge color="grey" label="No Form" />
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <div class="q-gutter-sm">
              <q-btn
                v-if="props.row.iirup_id"
                dense
                flat
                round
                color="orange"
                icon="picture_as_pdf"
                @click="viewIIRUPPDF(props.row.iirup_id)"
              >
                <q-tooltip>View IIRUP PDF</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.wmr_id"
                dense
                flat
                round
                color="red"
                icon="picture_as_pdf"
                @click="viewWMRPDF(props.row.wmr_id)"
              >
                <q-tooltip>View WMR PDF</q-tooltip>
              </q-btn>

              <q-btn
                v-if="!props.row.iirup_id && !props.row.wmr_id"
                dense
                flat
                round
                color="primary"
                icon="add_circle"
                @click="prepareFormForItem(props.row)"
              >
                <q-tooltip>Prepare Form</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- IIRUP Dialog -->
    <q-dialog v-model="showIIRUPDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-orange text-white">
          <q-icon name="inventory" />
          <div class="text-h6 q-ml-sm">Prepare IIRUP (Inventory and Inspection Report of Unserviceable Property)</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md">
            <!-- IIRUP Header Information -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Report Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="iirupForm.entity_name"
                        label="Entity Name *"
                        outlined
                        dense
                        hint="e.g., AURORA STATE COLLEGE OF TECHNOLOGY"
                      />
                    </div>
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="iirupForm.fund_cluster"
                        label="Fund Cluster"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="iirupForm.report_date"
                        label="Report Date *"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.accountable_officer_name"
                        label="Accountable Officer Name *"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.accountable_officer_designation"
                        label="Designation"
                        outlined
                        dense
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Table -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-grey-2">
                  <div class="text-subtitle1 text-weight-bold">Unserviceable Property Items</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th style="width: 100px">Date Acquired</th>
                        <th>Property Number</th>
                        <th>Description</th>
                        <th style="width: 80px">Qty</th>
                        <th style="width: 100px">Unit Cost</th>
                        <th style="width: 100px">Total Cost</th>
                        <th style="width: 120px">Accumulated Depreciation</th>
                        <th style="width: 150px">Disposal Method *</th>
                        <th style="width: 120px">Appraised Value</th>
                        <th style="width: 200px">Remarks</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in selectedItems" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>
                          <q-input
                            v-model="item.date_acquired"
                            type="date"
                            dense
                            borderless
                          />
                        </td>
                        <td>{{ item.property_number }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.quantity }}</td>
                        <td class="text-right">₱{{ formatMoney(item.unit_cost) }}</td>
                        <td class="text-right">₱{{ formatMoney(item.unit_cost * item.quantity) }}</td>
                        <td>
                          <q-input
                            v-model="item.accumulated_depreciation"
                            type="number"
                            dense
                            borderless
                            prefix="₱"
                          />
                        </td>
                        <td>
                          <q-select
                            v-model="item.disposal_method"
                            :options="disposalMethods"
                            dense
                            borderless
                          />
                        </td>
                        <td>
                          <q-input
                            v-model="item.appraised_value"
                            type="number"
                            dense
                            borderless
                            prefix="₱"
                          />
                        </td>
                        <td>
                          <q-input
                            v-model="item.remarks"
                            dense
                            borderless
                            placeholder="Condition, reason..."
                          />
                        </td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Approval Section -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Approval & Certification</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.inspection_officer_name"
                        label="Inspection Officer Name"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.inspection_date"
                        label="Inspection Date"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.witness_name"
                        label="Witness Name"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="iirupForm.approved_by_name"
                        label="Approved By (President/Authorized Official)"
                        outlined
                        dense
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Generate IIRUP Report"
            color="orange"
            icon="inventory"
            @click="generateIIRUP"
            :loading="submitting"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- WMR Dialog -->
    <q-dialog v-model="showWMRDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-red text-white">
          <q-icon name="delete_sweep" />
          <div class="text-h6 q-ml-sm">Prepare WMR (Waste Materials Report)</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md">
            <!-- WMR Header -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-red-1">
                  <div class="text-subtitle1 text-weight-bold">Waste Materials Report Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="wmrForm.entity_name"
                        label="Entity Name *"
                        outlined
                        dense
                        hint="e.g., AURORA STATE COLLEGE OF TECHNOLOGY"
                      />
                    </div>
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="wmrForm.fund_cluster"
                        label="Fund Cluster"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-4">
                      <q-input
                        v-model="wmrForm.report_number"
                        label="Report Number *"
                        outlined
                        dense
                        hint="e.g., WMR-2025-001"
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="wmrForm.place_of_storage"
                        label="Place of Storage *"
                        outlined
                        dense
                        hint="e.g., SUPPLY OFFICE"
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="wmrForm.report_date"
                        label="Date *"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items for Disposal -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-grey-2">
                  <div class="text-subtitle1 text-weight-bold">Items for Disposal</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th style="width: 80px">Quantity</th>
                        <th style="width: 80px">Unit</th>
                        <th>Description</th>
                        <th style="width: 150px">Disposal Method *</th>
                        <th>Official Receipt (Record of Sales)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in selectedItems" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td class="text-center">{{ item.quantity }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td>{{ item.description }}</td>
                        <td>
                          <q-select
                            v-model="item.disposal_method_wmr"
                            :options="wmrDisposalMethods"
                            dense
                            borderless
                          />
                        </td>
                        <td>
                          <div class="row q-col-gutter-xs">
                            <div class="col-4">
                              <q-input
                                v-model="item.receipt_no"
                                dense
                                borderless
                                placeholder="No."
                              />
                            </div>
                            <div class="col-4">
                              <q-input
                                v-model="item.receipt_date"
                                type="date"
                                dense
                                borderless
                              />
                            </div>
                            <div class="col-4">
                              <q-input
                                v-model="item.receipt_amount"
                                type="number"
                                dense
                                borderless
                                prefix="₱"
                              />
                            </div>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Certification Section -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Certification & Approval</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="wmrForm.certified_correct_by"
                        label="Certified Correct By (Supply Custodian) *"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="wmrForm.disposal_approved_by"
                        label="Disposal Approved By (Agency Head) *"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12">
                      <q-separator class="q-my-md" />
                      <div class="text-subtitle2 text-weight-bold q-mb-sm">Certificate of Inspection</div>
                      <q-select
                        v-model="wmrForm.disposal_type"
                        :options="['Destroyed', 'Sold at private sale', 'Sold at public auction', 'Transferred without cost to ___']"
                        label="Disposal Type *"
                        outlined
                        dense
                        class="q-mb-md"
                      />
                      <div class="row q-col-gutter-md">
                        <div class="col-12 col-md-6">
                          <q-input
                            v-model="wmrForm.certified_correct_inspection"
                            label="Certified Correct (Inspection Officer)"
                            outlined
                            dense
                          />
                        </div>
                        <div class="col-12 col-md-6">
                          <q-input
                            v-model="wmrForm.witness"
                            label="Witness"
                            outlined
                            dense
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Generate WMR Report"
            color="red"
            icon="delete_sweep"
            @click="generateWMR"
            :loading="submitting"
          />
        </q-card-actions>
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
const submitting = ref(false);
const unserviceableItems = ref([]);
const selectedItems = ref([]);
const formTypeFilter = ref('pending');
const searchFilter = ref('');
const showIIRUPDialog = ref(false);
const showWMRDialog = ref(false);

const pagination = ref({
  rowsPerPage: 15
});

const disposalMethods = [
  'Sale',
  'Transfer',
  'Destruction',
  'Others (Specify)'
];

const wmrDisposalMethods = [
  'Destroyed',
  'Sold at private sale',
  'Sold at public auction',
  'Transferred without cost'
];

const iirupForm = ref({
  entity_name: 'AURORA STATE COLLEGE OF TECHNOLOGY',
  fund_cluster: '',
  report_date: new Date().toISOString().split('T')[0],
  accountable_officer_name: '',
  accountable_officer_designation: '',
  station: '',
  inspection_officer_name: '',
  inspection_date: new Date().toISOString().split('T')[0],
  witness_name: '',
  approved_by_name: ''
});

const wmrForm = ref({
  entity_name: 'AURORA STATE COLLEGE OF TECHNOLOGY',
  fund_cluster: '101',
  report_number: `WMR-${new Date().getFullYear()}-${String(Date.now()).slice(-3)}`,
  place_of_storage: 'SUPPLY OFFICE',
  report_date: new Date().toISOString().split('T')[0],
  certified_correct_by: 'JUNE DL. ESPINOSA',
  disposal_approved_by: 'ENGR. OSCAR C. BARAWID JR., PhD.',
  disposal_type: 'Destroyed',
  certified_correct_inspection: 'CYNTHIA D. MACOSE',
  witness: 'ENGR. MARCO A. SOLLANO'
});

const columns = [
  {
    name: 'property_info',
    label: 'Property Information',
    align: 'left',
    style: 'min-width: 250px'
  },
  {
    name: 'quantity',
    label: 'Qty',
    field: 'quantity',
    align: 'center'
  },
  {
    name: 'unit',
    label: 'Unit',
    field: 'unit',
    align: 'center'
  },
  {
    name: 'financial',
    label: 'Financial Info',
    align: 'left'
  },
  {
    name: 'condition',
    label: 'Condition',
    field: 'condition_status',
    align: 'center'
  },
  {
    name: 'form_status',
    label: 'Form Status',
    align: 'center'
  },
  {
    name: 'actions',
    label: 'Actions',
    align: 'center',
    style: 'width: 150px'
  }
];

// Methods
const fetchUnserviceableItems = async () => {
  loading.value = true;
  try {
    const response = await api.get('/unserviceable-property/items', {
      params: { filter: formTypeFilter.value }
    });

    unserviceableItems.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load unserviceable items',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const openIIRUPDialog = () => {
  showIIRUPDialog.value = true;
};

const openWMRDialog = () => {
  showWMRDialog.value = true;
};

const prepareFormForItem = (item) => {
  selectedItems.value = [item];
  openIIRUPDialog();
};

const generateIIRUP = async () => {
  submitting.value = true;
  try {
    const response = await api.post('/unserviceable-property/iirup/generate', {
      header: iirupForm.value,
      items: selectedItems.value.map(item => ({
        property_id: item.id,
        date_acquired: item.date_acquired,
        property_number: item.property_number,
        description: item.description,
        quantity: item.quantity,
        unit_cost: item.unit_cost,
        accumulated_depreciation: item.accumulated_depreciation || 0,
        disposal_method: item.disposal_method,
        appraised_value: item.appraised_value || 0,
        remarks: item.remarks
      }))
    });

    $q.notify({
      type: 'positive',
      message: 'IIRUP report generated successfully',
      icon: 'check_circle'
    });

    // Open PDF preview
    const pdfUrl = `${api.defaults.baseURL}/unserviceable-property/iirup/pdf/${response.data.iirup_id}`;
    window.open(pdfUrl, '_blank');

    showIIRUPDialog.value = false;
    selectedItems.value = [];
    await fetchUnserviceableItems();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to generate IIRUP',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const generateWMR = async () => {
  submitting.value = true;
  try {
    const response = await api.post('/unserviceable-property/wmr/generate', {
      header: wmrForm.value,
      items: selectedItems.value.map(item => ({
        property_id: item.id,
        quantity: item.quantity,
        unit: item.unit,
        description: item.description,
        disposal_method: item.disposal_method_wmr,
        receipt_no: item.receipt_no,
        receipt_date: item.receipt_date,
        receipt_amount: item.receipt_amount || 0
      }))
    });

    $q.notify({
      type: 'positive',
      message: 'WMR report generated successfully',
      icon: 'check_circle'
    });

    // Open PDF preview
    const pdfUrl = `${api.defaults.baseURL}/unserviceable-property/wmr/pdf/${response.data.wmr_id}`;
    window.open(pdfUrl, '_blank');

    showWMRDialog.value = false;
    selectedItems.value = [];
    await fetchUnserviceableItems();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to generate WMR',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const viewIIRUPPDF = (iirupId) => {
  const url = `${api.defaults.baseURL}/unserviceable-property/iirup/pdf/${iirupId}`;
  window.open(url, '_blank');
};

const viewWMRPDF = (wmrId) => {
  const url = `${api.defaults.baseURL}/unserviceable-property/wmr/pdf/${wmrId}`;
  window.open(url, '_blank');
};

const getConditionColor = (condition) => {
  const colorMap = {
    'Unserviceable': 'red',
    'Poor': 'orange',
    'Fair': 'yellow',
    'For Disposal': 'red-10'
  };
  return colorMap[condition] || 'grey';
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
  fetchUnserviceableItems();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
