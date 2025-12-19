<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">SPMU Head - Inspected Item Processing</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchInspectedItems"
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
      @update:model-value="fetchInspectedItems"
    >
      <q-tab name="IAR_Completed" label="Pending Processing" />
      <q-tab name="Documents_Issued" label="Documents Issued" />
      <q-tab name="all" label="All Items" />
    </q-tabs>

    <!-- Inspected Items Table -->
    <q-card flat bordered>
      <q-table
        :rows="inspectedItems"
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
            placeholder="Search RIS Number, Office..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-chip color="primary" text-color="white" icon="inventory_2">
            {{ inspectedItems.length }} Requests
          </q-chip>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-inspection_summary="props">
          <q-td :props="props">
            <div class="q-gutter-xs">
              <q-badge color="green" :label="`Good: ${props.row.good_items_count || 0}`" />
              <q-badge color="red" :label="`Defective: ${props.row.defective_items_count || 0}`" />
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-documents="props">
          <q-td :props="props">
            <div class="q-gutter-xs">
              <q-badge v-if="props.row.scar_id !== null" color="red" label="SCAR ✓" />
              <q-badge v-if="props.row.ics_id !== null" color="blue" label="ICS ✓" />
              <q-badge v-if="props.row.rsepi_id !== null" color="purple" label="RSEPI ✓" />
              <q-badge v-if="props.row.par_id !== null" color="green" label="PAR ✓" />
            </div>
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

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <div class="q-gutter-sm">
              <q-btn
                dense
                flat
                round
                color="primary"
                icon="visibility"
                @click="viewInspectionDetails(props.row)"
              >
                <q-tooltip>View Inspection Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'IAR_Completed'"
                dense
                flat
                round
                color="orange"
                icon="assignment"
                @click="openProcessingDialog(props.row)"
              >
                <q-tooltip>Process Items & Issue Documents</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.scar_id"
                dense
                flat
                round
                color="red"
                icon="picture_as_pdf"
                @click="viewSCARPDF(props.row.scar_id)"
              >
                <q-tooltip>View SCAR PDF</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.ics_id"
                dense
                flat
                round
                color="blue"
                icon="picture_as_pdf"
                @click="viewICSPDF(props.row.ics_id)"
              >
                <q-tooltip>View ICS PDF</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.par_id"
                dense
                flat
                round
                color="green"
                icon="picture_as_pdf"
                @click="viewPARPDF(props.row.par_id)"
              >
                <q-tooltip>View PAR PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Processing Dialog -->
    <q-dialog v-model="showProcessingDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-orange text-white">
          <q-icon name="assignment" />
          <div class="text-h6 q-ml-sm">Process Inspected Items & Issue Documents</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedRequest">
            <!-- Request Header -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Request & Inspection Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedRequest.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedRequest.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Inspection Date</div>
                      <div>{{ selectedRequest.inspection_date }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Overall Condition</div>
                      <q-badge :color="getConditionColor(selectedRequest.overall_condition)" :label="selectedRequest.overall_condition" />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Item Classification & Processing -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Item Classification & Document Assignment</div>
                  <div class="text-caption">Classify items and assign appropriate documents (SCAR, ICS, RSEPI, PAR)</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th>Description</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 80px">Qty Accepted</th>
                        <th style="width: 100px">Condition</th>
                        <th style="width: 120px">Unit Cost</th>
                        <th style="width: 150px">Document Type *</th>
                        <th style="width: 200px">Remarks</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in processingItems" :key="item.id" :class="getItemRowClass(item)">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_accepted }}</td>
                        <td>
                          <q-badge :color="getConditionColor(item.condition)" :label="item.condition" />
                        </td>
                        <td class="text-right">₱{{ formatMoney(item.unit_cost) }}</td>
                        <td>
                          <q-select
                            v-model="item.document_type"
                            :options="getDocumentOptions(item)"
                            dense
                            borderless
                            :bg-color="getDocumentBgColor(item.document_type)"
                          >
                            <template v-slot:prepend>
                              <q-icon :name="getDocumentIcon(item.document_type)" />
                            </template>
                          </q-select>
                        </td>
                        <td>
                          <q-input
                            v-model="item.processing_remarks"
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

            <!-- Document Forms -->
            <div class="col-12" v-if="hasDefectiveItems">
              <q-card flat bordered>
                <q-card-section class="bg-red-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="warning" color="red" /> SCAR - Supplies/Equipment Condition and Action Report
                  </div>
                  <div class="text-caption">Issue SCAR for defective/damaged items</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="scarForm.scar_number"
                        label="SCAR Number *"
                        outlined
                        dense
                        :rules="[val => !!val || 'SCAR number is required']"
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="scarForm.issue_date"
                        label="Issue Date *"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12">
                      <q-input
                        v-model="scarForm.action_required"
                        label="Action Required/Recommendation"
                        type="textarea"
                        outlined
                        rows="3"
                        hint="Specify actions for supplier (replacement, repair, credit)"
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12 col-md-6" v-if="hasGoodSemiExpendableItems">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="inventory_2" color="blue" /> ICS - Inventory Custodian Slip
                  </div>
                  <div class="text-caption">For semi-expendable items (SPLV/SPHV - good condition)</div>
                  <div class="q-mt-sm text-caption text-blue-9">
                    <strong>SPLV</strong> (Low Value): &lt; &#8369;{{ formatMoney(splvThreshold) }}<br>
                    <strong>SPHV</strong> (High Value): &ge; &#8369;{{ formatMoney(splvThreshold) }} and &lt; &#8369;{{ formatMoney(parThreshold) }}
                  </div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-md">
                    <q-input
                      v-model="icsForm.ics_no"
                      label="ICS Number *"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="icsForm.date"
                      label="Date *"
                      type="date"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="icsForm.accountable_person"
                      label="Accountable Person *"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="icsForm.entity_name"
                      label="Entity Name"
                      outlined
                      dense
                    />
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12 col-md-6" v-if="hasGoodSemiExpendableItems">
              <q-card flat bordered>
                <q-card-section class="bg-purple-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="assignment" color="purple" /> RSEPI - Report of Semi-Expendable Property Issued
                  </div>
                  <div class="text-caption">Additional report for ICS items</div>
                </q-card-section>
                <q-card-section>
                  <div class="q-gutter-md">
                    <q-input
                      v-model="rsepiForm.serial_no"
                      label="Serial Number *"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="rsepiForm.date"
                      label="Date *"
                      type="date"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="rsepiForm.entity_name"
                      label="Entity Name"
                      outlined
                      dense
                    />
                    <q-input
                      v-model="rsepiForm.certified_by"
                      label="Certified By"
                      outlined
                      dense
                    />
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12" v-if="hasGoodPropertyItems">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">
                    <q-icon name="apartment" color="green" /> PAR - Property Acknowledgement Receipt
                  </div>
                  <div class="text-caption">For property/equipment items meeting unit price threshold (good condition)</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="parForm.par_no"
                        label="PAR Number *"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="parForm.date"
                        label="Date *"
                        type="date"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-12">
                      <q-input
                        type="textarea"
                        v-model="parForm.location"
                        label="Location"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="parForm.issued_by"
                        label="Issued By"
                        outlined
                        dense
                      />
                    </div>
                    <div class="col-12 col-md-6">
                      <q-input
                        v-model="parForm.issued_by_position"
                        label="Issued By Position"
                        outlined
                        dense
                      />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Processing Instructions -->
            <div class="col-12">
              <q-banner class="bg-blue-1 text-blue-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="info" color="blue" size="md" />
                </template>
                <div class="text-weight-bold">Processing Instructions</div>
                <div class="q-mt-sm">
                  <strong>Document Assignment Rules:</strong><br>
                  • <strong class="text-red">SCAR</strong> - For defective, damaged, incomplete, or missing items<br>
                  • <strong class="text-blue">ICS (SPLV)</strong> - Semi-Expendable Property, Low Value: &lt; &#8369;{{ formatMoney(splvThreshold) }}<br>
                  • <strong class="text-blue">ICS (SPHV)</strong> - Semi-Expendable Property, High Value: &ge; &#8369;{{ formatMoney(splvThreshold) }} and &lt; &#8369;{{ formatMoney(parThreshold) }}<br>
                  • <strong class="text-purple">RSEPI</strong> - Additional report issued along with ICS<br>
                  • <strong class="text-green">PAR</strong> - Property/Plant/Equipment: Unit cost &ge; &#8369;{{ formatMoney(parThreshold) }}<br><br>
                  <strong>Classification Criteria:</strong><br>
                  All items in good/acceptable condition are classified by unit cost thresholds.
                </div>
              </q-banner>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Process & Issue Documents"
            color="primary"
            icon="check_circle"
            @click="processAndIssueDocuments"
            :loading="submitting"
            :disable="!canProcessDocuments"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Inspection Details View Dialog -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Inspection Details</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="viewRequest">
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold text-h6">{{ viewRequest.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Inspector</div>
                      <div>{{ viewRequest.inspector_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Inspection Date</div>
                      <div>{{ viewRequest.inspection_date }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Overall Condition</div>
                      <q-badge :color="getConditionColor(viewRequest.overall_condition)" :label="viewRequest.overall_condition" />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12" v-if="viewRequest.inspector_notes">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle2 text-weight-bold">Inspector's Notes</div>
                  <div class="q-mt-sm">{{ viewRequest.inspector_notes }}</div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12">
              <q-markup-table flat bordered dense>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>Qty Ordered</th>
                    <th>Qty Delivered</th>
                    <th>Qty Accepted</th>
                    <th>Condition</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in viewRequest.items" :key="item.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.description }}</td>
                    <td class="text-center">{{ item.quantity_requested }}</td>
                    <td class="text-center">{{ item.quantity_delivered }}</td>
                    <td class="text-center">{{ item.quantity_accepted }}</td>
                    <td>
                      <q-badge :color="getConditionColor(item.condition)" :label="item.condition" />
                    </td>
                    <td>{{ item.inspection_remarks || '-' }}</td>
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
const inspectedItems = ref([]);
const statusFilter = ref('IAR_Completed');
const searchFilter = ref('');
const showProcessingDialog = ref(false);
const showDetailsDialog = ref(false);
const selectedRequest = ref(null);
const viewRequest = ref(null);
const processingItems = ref([]);
const parThreshold = ref(15000); // ₱15,000 threshold for PAR
const splvThreshold = ref(5000); // ₱5,000 threshold for SPLV/SPHV classification

const pagination = ref({
  rowsPerPage: 15
});

const scarForm = ref({
  scar_number: '',
  issue_date: new Date().toISOString().split('T')[0],
  action_required: ''
});

const icsForm = ref({
  ics_no: '',
  date: new Date().toISOString().split('T')[0],
  accountable_person: '',
  entity_name: ''
});

const rsepiForm = ref({
  serial_no: '',
  date: new Date().toISOString().split('T')[0],
  entity_name: '',
  certified_by: ''
});

const parForm = ref({
  par_no: '',
  date: new Date().toISOString().split('T')[0],
  accountable_person: '',
  location: '',
  entity_name: 'AURORA STATE COLLEGE OF TECHNOLOGY',
  issued_by: '',
  issued_by_position: ''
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
    name: 'inspection_summary',
    label: 'Inspection Summary',
    align: 'center'
  },
  {
    name: 'documents',
    label: 'Documents Issued',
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
const hasDefectiveItems = computed(() => {
  return processingItems.value.some(item => item.document_type === 'SCAR');
});

const hasGoodSemiExpendableItems = computed(() => {
  return processingItems.value.some(item =>
    item.document_type === 'ICS' ||
    item.document_type === 'ICS (SPLV)' ||
    item.document_type === 'ICS (SPHV)'
  );
});

const hasGoodPropertyItems = computed(() => {
  return processingItems.value.some(item => item.document_type === 'PAR');
});

const canProcessDocuments = computed(() => {
  const allItemsClassified = processingItems.value.every(item => item.document_type);

  if (!allItemsClassified) return false;

  if (hasDefectiveItems.value && !scarForm.value.scar_number) return false;
  if (hasGoodSemiExpendableItems.value && (!icsForm.value.ics_no || !rsepiForm.value.serial_no)) return false;
  if (hasGoodPropertyItems.value && !parForm.value.par_no) return false;

  return true;
});

// Methods
const getDocumentOptions = (item) => {
  const options = [];

  // Defective items -> SCAR
  if (['Damaged', 'Defective', 'Incomplete', 'Missing'].includes(item.condition)) {
    options.push('SCAR');
  }

  // Good/Acceptable items
  if (['Good', 'Acceptable'].includes(item.condition)) {
    const unitCost = parseFloat(item.unit_cost);

    // Check if meets PAR threshold
    if (unitCost >= parThreshold.value) {
      options.push('PAR');
    }

    // Semi-expendable (ICS + RSEPI) with SPLV/SPHV classification
    if (unitCost < splvThreshold.value) {
      options.push('ICS (SPLV)');
    } else if (unitCost < parThreshold.value) {
      options.push('ICS (SPHV)');
    }
  }

  return options;
};

const getDocumentIcon = (docType) => {
  const icons = {
    'SCAR': 'warning',
    'ICS': 'inventory_2',
    'ICS (SPLV)': 'inventory_2',
    'ICS (SPHV)': 'inventory_2',
    'PAR': 'apartment'
  };
  return icons[docType] || 'description';
};

const getDocumentBgColor = (docType) => {
  const colors = {
    'SCAR': 'red-1',
    'ICS': 'blue-1',
    'ICS (SPLV)': 'blue-1',
    'ICS (SPHV)': 'indigo-1',
    'PAR': 'green-1'
  };
  return colors[docType] || '';
};

const getItemRowClass = (item) => {
  if (['Damaged', 'Defective', 'Incomplete', 'Missing'].includes(item.condition)) {
    return 'bg-red-1';
  }
  return '';
};

const fetchInspectedItems = async () => {
  loading.value = true;
  try {
    let status = statusFilter.value;
    if (status === 'all') {
      status = 'IAR_Completed,Processed,Documents_Issued';
    }

    const response = await api.get('/spmu/inspected-items', {
      params: { status }
    });

    inspectedItems.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load inspected items',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewInspectionDetails = async (request) => {
  try {
    const response = await api.get(`/spmu/inspection-details/${request.id}`);
    viewRequest.value = response.data;
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load inspection details',
      caption: error.response?.data?.message || error.message
    });
  }
};

const openProcessingDialog = async (request) => {
  try {
    const response = await api.get(`/spmu/inspection-details/${request.id}`);
    selectedRequest.value = response.data;

    processingItems.value = (response.data.items || []).map(item => {
      const unitCost = parseFloat(item.unit_cost || item.actual_unit_cost || item.estimated_unit_cost || 0);
      let suggestedDoc = '';

      if (['Damaged', 'Defective', 'Incomplete', 'Missing'].includes(item.condition)) {
        suggestedDoc = 'SCAR';
      } else if (['Good', 'Acceptable'].includes(item.condition)) {
        if (unitCost >= parThreshold.value) {
          suggestedDoc = 'PAR';
        } else if (unitCost >= splvThreshold.value) {
          suggestedDoc = 'ICS (SPHV)';
        } else {
          suggestedDoc = 'ICS (SPLV)';
        }
      }

      return {
        ...item,
        unit_cost: unitCost,
        document_type: suggestedDoc,
        processing_remarks: ''
      };
    });

    // Generate document numbers
    const timestamp = Date.now();
    scarForm.value.scar_number = `SCAR-${timestamp}`;
    icsForm.value.ics_no = `ICS-${timestamp}`;
    rsepiForm.value.serial_no = `RSEPI-${timestamp}`;
    parForm.value.par_no = `PAR-${timestamp}`;

    showProcessingDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to open processing dialog',
      caption: error.response?.data?.message || error.message
    });
  }
};

const processAndIssueDocuments = async () => {
  if (!canProcessDocuments.value) return;

  submitting.value = true;
  try {
    // Normalize ICS variations to base 'ICS' for backend processing
    const normalizedItems = processingItems.value.map(item => ({
      id: item.id,
      document_type: item.document_type.startsWith('ICS') ? 'ICS' : item.document_type,
      processing_remarks: item.processing_remarks,
      quantity: item.quantity_accepted,
      unit_cost: item.unit_cost,
      classification: item.document_type // Keep original classification for logging
    }));

    await api.post('/spmu/process-and-issue', {
      request_id: selectedRequest.value.id,
      office_id: selectedRequest.value.office_id,
      fund_cluster_id: selectedRequest.value.fund_cluster_id,
      scar: hasDefectiveItems.value ? scarForm.value : null,
      ics: hasGoodSemiExpendableItems.value ? icsForm.value : null,
      rsepi: hasGoodSemiExpendableItems.value ? rsepiForm.value : null,
      par: hasGoodPropertyItems.value ? parForm.value : null,
      items: normalizedItems,
      processed_by: userStore.details.id
    });

    $q.notify({
      type: 'positive',
      message: 'Items processed and documents issued successfully',
      icon: 'check_circle'
    });

    showProcessingDialog.value = false;
    await fetchInspectedItems();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to process items',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const viewSCARPDF = (scarId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/scar/${scarId}`;
  window.open(url, '_blank');
};

const viewICSPDF = (icsId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/ics/${icsId}`;
  window.open(url, '_blank');
};

const viewPARPDF = (parId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/par/${parId}`;
  window.open(url, '_blank');
};

const getStatusColor = (status) => {
  const colorMap = {
    'Forwarded_to_SPMU': 'orange',
    'Processed': 'blue',
    'Documents_Issued': 'green',
    'Completed': 'positive'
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
  fetchInspectedItems();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}

.bg-red-1 {
  background-color: #ffebee;
}
</style>
