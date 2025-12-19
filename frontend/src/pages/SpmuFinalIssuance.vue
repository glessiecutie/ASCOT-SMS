<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">SPMU Head - Final Review & Item Issuance</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchReadyForIssuance"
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
      @update:model-value="fetchReadyForIssuance"
    >
      <q-tab name="Documents_Issued" label="Ready for Issuance" />
      <q-tab name="Items_Issued" label="Issued to End User" />
      <q-tab name="Sent_to_Budget" label="Sent to Budget Office" />
      <q-tab name="all" label="All Records" />
    </q-tabs>

    <!-- Requests Table -->
    <q-card flat bordered>
      <q-table
        :rows="requests"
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
            {{ requests.length }} Requests
          </q-chip>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
            <div class="text-caption text-grey">{{ props.row.office_name }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-documents="props">
          <q-td :props="props">
            <div class="q-gutter-xs">
              <q-badge v-if="props.row.has_ris" color="blue" label="RIS" />
              <q-badge v-if="props.row.has_pr" color="purple" label="PR" />
              <q-badge v-if="props.row.has_iar" color="orange" label="IAR" />
              <q-badge v-if="props.row.has_ics" color="teal" label="ICS" />
              <q-badge v-if="props.row.has_rsmi" color="green" label="RSMI" />
              <q-badge v-if="props.row.has_par" color="indigo" label="PAR" />
              <q-badge v-if="props.row.has_rsepi" color="pink" label="RSEPI" />
              <q-badge v-if="props.row.has_rpci" color="brown" label="RPCI" />
              <q-badge v-if="props.row.has_rpcppe" color="cyan" label="RPCPPE" />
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
                @click="viewRequestDetails(props.row)"
              >
                <q-tooltip>View Full Details & Documents</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Documents_Issued'"
                dense
                flat
                round
                color="green"
                icon="check_circle"
                @click="issueToEndUser(props.row)"
              >
                <q-tooltip>Issue to End User</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Items_Issued'"
                dense
                flat
                round
                color="orange"
                icon="send"
                @click="sendToBudget(props.row)"
              >
                <q-tooltip>Send Documents to Budget Office</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Request Details Dialog -->
    <q-dialog v-model="showDetailsDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Complete Request Details & Documents</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedRequest">
            <!-- Request Summary -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-h6 text-weight-bold">Request Summary</div>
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
                      <div class="text-caption text-grey">Requested By</div>
                      <div>{{ selectedRequest.requested_by_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Status</div>
                      <q-badge :color="getStatusColor(selectedRequest.status)" :label="formatStatus(selectedRequest.status)" />
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items List -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-green-1">
                  <div class="text-subtitle1 text-weight-bold">Requested Items</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th>Unit</th>
                        <th>Qty Requested</th>
                        <th>Qty Delivered</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                        <th>Property Number</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in selectedRequest.items" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td class="text-center">{{ item.quantity_delivered || item.quantity_accepted || '-' }}</td>
                        <td class="text-right">₱{{ formatMoney(item.actual_unit_cost || item.estimated_unit_cost) }}</td>
                        <td class="text-right">₱{{ formatMoney((item.actual_unit_cost || item.estimated_unit_cost) * item.quantity_requested) }}</td>
                        <td>{{ item.property_number || '-' }}</td>
                      </tr>
                    </tbody>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Generated Documents -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Generated Documents</div>
                  <div class="text-caption">All documents related to this request</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <!-- Primary Documents -->
                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.ris">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-blue-2">
                          <div class="text-weight-bold">RIS - Requisition & Issue Slip</div>
                          <div class="text-caption">{{ selectedRequest.ris_number }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="blue"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('ris', selectedRequest.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.pr">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-purple-2">
                          <div class="text-weight-bold">PR - Purchase Request</div>
                          <div class="text-caption">{{ selectedRequest.documents.pr.pr_number }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="purple"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('pr', selectedRequest.documents.pr.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.iar">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-orange-2">
                          <div class="text-weight-bold">IAR - Inspection & Acceptance Report</div>
                          <div class="text-caption">{{ selectedRequest.documents.iar.iar_number }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="orange"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('iar', selectedRequest.documents.iar.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <!-- Issuance Documents -->
                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.ics">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-teal-2">
                          <div class="text-weight-bold">ICS - Inventory Custodian Slip</div>
                          <div class="text-caption">{{ selectedRequest.documents.ics.ics_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="teal"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('ics', selectedRequest.documents.ics.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.rsmi">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-green-2">
                          <div class="text-weight-bold">RSMI - Report of Supplies & Materials Issued</div>
                          <div class="text-caption">{{ selectedRequest.documents.rsmi.rsmi_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="green"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('rsmi', selectedRequest.documents.rsmi.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.par">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-indigo-2">
                          <div class="text-weight-bold">PAR - Property Acknowledgement Receipt</div>
                          <div class="text-caption">{{ selectedRequest.documents.par.par_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="indigo"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('par', selectedRequest.documents.par.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.rsepi">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-pink-2">
                          <div class="text-weight-bold">RSEPI - Report of Semi-Expendable Property Issued</div>
                          <div class="text-caption">{{ selectedRequest.documents.rsepi.serial_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="pink"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('rsepi', selectedRequest.documents.rsepi.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.rpci">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-brown-2">
                          <div class="text-weight-bold">RPCI - Report of Physical Count of Inventory</div>
                          <div class="text-caption">{{ selectedRequest.documents.rpci.rpci_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="brown"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('rpci', selectedRequest.documents.rpci.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <div class="col-12 col-md-4" v-if="selectedRequest.documents.rpcppe">
                      <q-card flat bordered class="document-card">
                        <q-card-section class="bg-cyan-2">
                          <div class="text-weight-bold">RPCPPE - Report of Physical Count of PPE</div>
                          <div class="text-caption">{{ selectedRequest.documents.rpcppe.rpcppe_no }}</div>
                        </q-card-section>
                        <q-card-section>
                          <q-btn
                            color="cyan"
                            icon="picture_as_pdf"
                            label="View PDF"
                            size="sm"
                            @click="viewDocument('rpcppe', selectedRequest.documents.rpcppe.id)"
                            flat
                          />
                        </q-card-section>
                      </q-card>
                    </div>

                    <!-- Additional Documents -->
                    <div class="col-12" v-if="selectedRequest.additional_documents && selectedRequest.additional_documents.length">
                      <q-separator class="q-my-md" />
                      <div class="text-subtitle2 text-weight-bold q-mb-md">Additional Documents</div>
                      <div class="row q-col-gutter-sm">
                        <div class="col-12 col-md-4" v-for="doc in selectedRequest.additional_documents" :key="doc.id">
                          <q-card flat bordered>
                            <q-card-section>
                              <div class="row items-center">
                                <q-icon name="attach_file" size="sm" class="q-mr-sm" />
                                <div>{{ doc.filename }}</div>
                              </div>
                            </q-card-section>
                            <q-card-section>
                              <q-btn
                                color="grey-7"
                                icon="download"
                                label="Download"
                                size="sm"
                                @click="downloadAdditionalDocument(doc.id)"
                                flat
                              />
                              <q-btn
                                color="grey-7"
                                icon="visibility"
                                label="View"
                                size="sm"
                                @click="viewAdditionalDocument(doc.id)"
                                flat
                              />
                            </q-card-section>
                          </q-card>
                        </div>
                      </div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Issuance Confirmation -->
            <div class="col-12" v-if="selectedRequest.status === 'Documents_Issued'">
              <q-banner class="bg-green-1 text-green-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="check_circle" color="green" size="md" />
                </template>
                <div class="text-weight-bold">Ready for Item Issuance</div>
                <div class="q-mt-sm">
                  All documents have been generated. Review the documents above and confirm issuance to the end user.
                  After issuance, the documents will be sent to the Budget Office for record keeping.
                </div>
              </q-banner>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Close" color="grey" v-close-popup />
          <q-btn
            v-if="selectedRequest && selectedRequest.status === 'Documents_Issued'"
            label="Issue to End User"
            color="green"
            icon="check_circle"
            @click="confirmIssuance"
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
import { useUserStore } from 'stores/user-store';

const $q = useQuasar();
const userStore = useUserStore();

// Data
const loading = ref(false);
const submitting = ref(false);
const requests = ref([]);
const selectedRequest = ref(null);
const statusFilter = ref('Documents_Issued');
const searchFilter = ref('');
const showDetailsDialog = ref(false);

const pagination = ref({
  rowsPerPage: 15
});

const columns = [
  {
    name: 'ris_number',
    label: 'RIS Number',
    align: 'left',
    sortable: true
  },
  {
    name: 'requested_by_name',
    label: 'Requested By',
    field: 'requested_by_name',
    align: 'left',
    sortable: true
  },
  {
    name: 'documents',
    label: 'Documents Generated',
    align: 'center'
  },
  {
    name: 'date_created',
    label: 'Date Created',
    field: 'created_at',
    align: 'center',
    sortable: true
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
    style: 'width: 200px'
  }
];

// Methods
function viewAdditionalDocument(file) {
  // Open the backend endpoint for inline viewing
  let baseUrl = api.defaults.baseURL;
  const url = `${baseUrl}/ris-requirements/view/${file}`;
  window.open(url, '_blank');
}

const fetchReadyForIssuance = async () => {
  loading.value = true;
  try {
    let status = statusFilter.value;
    if (status === 'all') {
      status = 'Documents_Issued,Items_Issued,Sent_to_Budget';
    }

    const response = await api.get('/spmu/ready-for-issuance', {
      params: { status }
    });

    requests.value = response.data;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load requests',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewRequestDetails = async (request) => {
  try {
    loading.value = true;
    const response = await api.get(`/spmu/request-full-details/${request.id}`);
    selectedRequest.value = response.data;
    showDetailsDialog.value = true;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load request details',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewDocument = (docType, docId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/${docType}/${docId}`;
  window.open(url, '_blank');
};

const downloadAdditionalDocument = (docId) => {
  const url = `${api.defaults.baseURL}/ris/download-requirement/${docId}`;
  window.open(url, '_blank');
};

const issueToEndUser = (request) => {
  selectedRequest.value = request;
  confirmIssuance();
};

const confirmIssuance = async () => {
  $q.dialog({
    title: 'Confirm Issuance',
    message: `Issue items for RIS ${selectedRequest.value.ris_number} to ${selectedRequest.value.office_name}?`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    submitting.value = true;
    try {
      await api.post('/spmu/issue-to-end-user', {
        request_id: selectedRequest.value.id,
        issued_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: 'Items issued to end user successfully',
        caption: 'Documents are now ready to be sent to Budget Office',
        icon: 'check_circle'
      });

      showDetailsDialog.value = false;
      await fetchReadyForIssuance();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to issue items',
        caption: error.response?.data?.message || error.message
      });
    } finally {
      submitting.value = false;
    }
  });
};

const sendToBudget = async (request) => {
  $q.dialog({
    title: 'Send to Budget Office',
    message: `Send all documents for RIS ${request.ris_number} to Budget Office for record keeping?`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    try {
      await api.post('/spmu/send-to-budget', {
        request_id: request.id,
        sent_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: 'Documents sent to Budget Office successfully',
        icon: 'send'
      });

      await fetchReadyForIssuance();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to send documents',
        caption: error.response?.data?.message || error.message
      });
    }
  });
};

const getStatusColor = (status) => {
  const colorMap = {
    'Documents_Issued': 'orange',
    'Items_Issued': 'green',
    'Sent_to_Budget': 'blue',
    'Completed': 'positive'
  };
  return colorMap[status] || 'grey';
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
  fetchReadyForIssuance();
});
</script>

<style scoped>
.document-card {
  height: 100%;
  transition: transform 0.2s;
}

.document-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
