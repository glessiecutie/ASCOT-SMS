<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Procurement - Price Canvassing & Verification</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchApprovedPRs"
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
      @update:model-value="fetchApprovedPRs"
    >
      <q-tab name="Approved" label="Pending Canvassing" />
      <q-tab name="Canvassed" label="Canvassed" />
      <q-tab name="all" label="All PRs" />
    </q-tabs>

    <!-- PRs Table -->
    <q-card flat bordered>
      <q-table
        :rows="purchaseRequests"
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
            placeholder="Search PR Number, Office, Supplier..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-chip color="primary" text-color="white" icon="shopping_bag">
            {{ purchaseRequests.length }} Purchase Requests
          </q-chip>
        </template>

        <template v-slot:body-cell-pr_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.pr_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-estimated_total="props">
          <q-td :props="props">
            <div class="text-weight-bold">₱{{ formatMoney(props.row.estimated_total) }}</div>
            <div class="text-caption text-grey">End-User Estimate</div>
          </q-td>
        </template>

        <template v-slot:body-cell-canvassed_total="props">
          <q-td :props="props">
            <div class="text-weight-bold" :class="getCostClass(props.row)">
              ₱{{ formatMoney(props.row.canvassed_total) }}
            </div>
            <div class="text-caption text-grey">Actual Cost</div>
          </q-td>
        </template>

        <template v-slot:body-cell-variance="props">
          <q-td :props="props">
            <q-badge
              :color="getVarianceColor(props.row.variance_percentage)"
              :label="formatVariance(props.row.variance_percentage)"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="props.row.status || 'Pending'"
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
                @click="viewPRDetails(props.row)"
              >
                <q-tooltip>View PR Details</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Approved' || props.row.status === 'Pending_Approval'"
                dense
                flat
                round
                color="orange"
                icon="price_check"
                @click="openCanvassingDialog(props.row)"
              >
                <q-tooltip>Canvas Supplier Prices</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.status === 'Canvassed'"
                dense
                flat
                round
                color="positive"
                icon="check_circle"
                @click="verifyAndProceed(props.row)"
              >
                <q-tooltip>Verify & Proceed</q-tooltip>
              </q-btn>

              <q-btn
                dense
                flat
                round
                color="secondary"
                icon="picture_as_pdf"
                @click="viewPRPDF(props.row.id)"
              >
                <q-tooltip>View PR PDF</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Price Canvassing Dialog -->
    <q-dialog v-model="showCanvassingDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-orange text-white">
          <q-icon name="price_check" />
          <div class="text-h6 q-ml-sm">Supplier Price Canvassing</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="selectedPR">
            <!-- PR Header -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">Purchase Request Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold text-h6">{{ selectedPR.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ selectedPR.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Estimated Total</div>
                      <div class="text-weight-bold">₱{{ formatMoney(selectedPR.estimated_total) }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Mode of Procurement</div>
                      <div>{{ selectedPR.mode_of_procurement }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Supplier Information -->
            <div class="col-12 col-md-6">
              <q-input
                v-model="canvassingForm.supplier_name"
                label="Supplier Name *"
                outlined
                dense
                :rules="[val => !!val || 'Supplier name is required']"
              />
            </div>
            <div class="col-12 col-md-6">
              <q-input
                v-model="canvassingForm.supplier_contact"
                label="Supplier Contact"
                outlined
                dense
              />
            </div>
            <div class="col-12 col-md-6">
              <q-input
                v-model="canvassingForm.quotation_number"
                label="Quotation Number"
                outlined
                dense
              />
            </div>
            <div class="col-12 col-md-6">
              <q-input
                v-model="canvassingForm.quotation_date"
                label="Quotation Date"
                type="date"
                outlined
                dense
              />
            </div>

            <!-- Items Pricing Table -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Item Pricing - Canvas Actual Costs</div>
                  <div class="text-caption">Enter the actual quoted prices from the supplier</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th>Description</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 80px">Qty</th>
                        <th style="width: 130px">Est. Unit Cost</th>
                        <th style="width: 130px">Actual Unit Cost *</th>
                        <th style="width: 130px">Total Cost</th>
                        <th style="width: 100px">Variance</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in canvassingForm.items" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td class="text-right">₱{{ formatMoney(item.estimated_unit_cost) }}</td>
                        <td>
                          <q-input
                            v-model.number="item.actual_unit_cost"
                            type="number"
                            step="0.01"
                            dense
                            borderless
                            prefix="₱"
                            @update:model-value="calculateItemCost(item)"
                            :rules="[val => val > 0 || 'Required']"
                          />
                        </td>
                        <td class="text-right text-weight-bold" :class="getItemCostClass(item)">
                          ₱{{ formatMoney(item.total_actual_cost) }}
                        </td>
                        <td class="text-center">
                          <q-badge
                            :color="getItemVarianceColor(item)"
                            :label="formatItemVariance(item)"
                          />
                        </td>
                      </tr>
                    </tbody>
                    <tfoot>
                      <tr>
                        <td colspan="4" class="text-right text-weight-bold">Estimated Total:</td>
                        <td class="text-right text-weight-bold">₱{{ formatMoney(estimatedGrandTotal) }}</td>
                        <td colspan="3"></td>
                      </tr>
                      <tr>
                        <td colspan="4" class="text-right text-weight-bold text-h6">Actual Total:</td>
                        <td colspan="2" class="text-right text-weight-bold text-primary text-h6">
                          ₱{{ formatMoney(actualGrandTotal) }}
                        </td>
                        <td class="text-center">
                          <q-badge
                            :color="getTotalVarianceColor()"
                            :label="formatTotalVariance()"
                            size="lg"
                          />
                        </td>
                      </tr>
                    </tfoot>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Cost Analysis Alert -->
            <div class="col-12" v-if="actualGrandTotal > estimatedGrandTotal">
              <q-banner class="bg-red-1 text-red-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="warning" color="red" size="md" />
                </template>
                <div class="text-weight-bold">Cost Exceeded Notice</div>
                <div>
                  Actual cost (₱{{ formatMoney(actualGrandTotal) }}) exceeds end-user estimate
                  (₱{{ formatMoney(estimatedGrandTotal) }}) by ₱{{ formatMoney(actualGrandTotal - estimatedGrandTotal) }}
                  ({{ formatTotalVariance() }}).
                </div>
                <div class="q-mt-sm text-caption">
                  This PR will be sent back to SPMU Head for review and approval of the cost difference.
                </div>
              </q-banner>
            </div>

            <div class="col-12" v-else-if="actualGrandTotal > 0">
              <q-banner class="bg-green-1 text-green-9" rounded>
                <template v-slot:avatar>
                  <q-icon name="check_circle" color="green" size="md" />
                </template>
                <div class="text-weight-bold">Cost Within Budget</div>
                <div>
                  Actual cost is within or below the estimated budget. This PR can proceed directly to purchasing.
                </div>
              </q-banner>
            </div>

            <!-- Remarks -->
            <div class="col-12">
              <q-input
                v-model="canvassingForm.remarks"
                label="Procurement Remarks / Notes"
                type="textarea"
                outlined
                rows="3"
                hint="Optional: Add any procurement notes or supplier information"
              />
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Save Canvassed Prices"
            color="primary"
            icon="save"
            @click="saveCanvassedPrices"
            :loading="submitting"
            :disable="!canSubmitCanvassing"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- PR Details View Dialog -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="description" />
          <div class="text-h6 q-ml-sm">Purchase Request Details</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup />
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md" v-if="viewPR">
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold text-h6">{{ viewPR.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Supplier</div>
                      <div>{{ viewPR.supplier_name || 'N/A' }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Estimated Total</div>
                      <div class="text-weight-bold">₱{{ formatMoney(viewPR.estimated_total) }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="text-caption text-grey">Canvassed Total</div>
                      <div class="text-weight-bold text-primary">₱{{ formatMoney(viewPR.canvassed_total) }}</div>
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
                    <th>Qty</th>
                    <th>Estimated Cost</th>
                    <th>Actual Cost</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in viewPR.items" :key="item.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.description }}</td>
                    <td>{{ item.unit }}</td>
                    <td class="text-center">{{ item.quantity_requested }}</td>
                    <td class="text-right">₱{{ formatMoney(item.estimated_unit_cost) }}</td>
                    <td class="text-right">₱{{ formatMoney(item.actual_unit_cost) }}</td>
                    <td class="text-right text-weight-bold">
                      ₱{{ formatMoney((item.actual_unit_cost || 0) * item.quantity_requested) }}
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
const purchaseRequests = ref([]);
const statusFilter = ref('Approved');
const searchFilter = ref('');
const showCanvassingDialog = ref(false);
const showDetailsDialog = ref(false);
const selectedPR = ref(null);
const viewPR = ref(null);

const pagination = ref({
  rowsPerPage: 15
});

const canvassingForm = ref({
  supplier_name: '',
  supplier_contact: '',
  quotation_number: '',
  quotation_date: '',
  remarks: '',
  items: []
});

const columns = [
  {
    name: 'pr_number',
    label: 'PR Number',
    field: 'pr_number',
    align: 'left',
    sortable: true
  },
  {
    name: 'requestor',
    label: 'Requestor',
    field: 'requestor',
    align: 'left',
    format: (val) => val.full_name || 'N/A',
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
    name: 'supplier_name',
    label: 'Supplier',
    field: 'supplier_name',
    align: 'left'
  },
  {
    name: 'estimated_total',
    label: 'Estimated Total',
    field: 'estimated_total',
    align: 'right',
    sortable: true
  },
  {
    name: 'canvassed_total',
    label: 'Canvassed Total',
    field: 'canvassed_total',
    align: 'right',
    sortable: true
  },
  {
    name: 'variance',
    label: 'Variance',
    field: 'variance_percentage',
    align: 'center',
    sortable: true
  },
  {
    name: 'status',
    label: 'Status',
    field: 'procurement_status',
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

// Computed
const estimatedGrandTotal = computed(() => {
  return canvassingForm.value.items.reduce((sum, item) => {
    return sum + (parseFloat(item.estimated_unit_cost || 0) * parseInt(item.quantity_requested || 0));
  }, 0);
});

const actualGrandTotal = computed(() => {
  return canvassingForm.value.items.reduce((sum, item) => {
    return sum + (parseFloat(item.actual_unit_cost || 0) * parseInt(item.quantity_requested || 0));
  }, 0);
});

const canSubmitCanvassing = computed(() => {
  return canvassingForm.value.supplier_name &&
         actualGrandTotal.value > 0 &&
         canvassingForm.value.items.every(item => item.actual_unit_cost > 0);
});

// Methods
const fetchApprovedPRs = async () => {
  loading.value = true;
  try {
    let status = 'Approved';
    if (statusFilter.value === 'all') {
      status = 'Approved,Canvassed,Verified';
    } else if (statusFilter.value !== 'Approved') {
      status = statusFilter.value;
    }

    const response = await api.get('/requests/pr/list', {
      params: {
        status,
        division: 'admin,academic'
      }
    });

    const prsWithDetails = await Promise.all(
      response.data.map(async (pr) => {
        try {
          const detailsResponse = await api.get(`/requests/pr/details/${pr.id}`);
          const details = detailsResponse.data;

          const estimatedTotal = details.items.reduce((sum, item) => {
            return sum + (parseFloat(item.estimated_unit_cost || 0) * parseInt(item.quantity_requested || 0));
          }, 0);

          const canvassedTotal = details.items.reduce((sum, item) => {
            return sum + (parseFloat(item.actual_unit_cost || 0) * parseInt(item.quantity_requested || 0));
          }, 0);

          const variance = estimatedTotal > 0 ? ((canvassedTotal - estimatedTotal) / estimatedTotal * 100) : 0;

          return {
            ...pr,
            ...details.pr,
            office_name: details.office?.name || 'N/A',
            items: details.items || [],
            estimated_total: estimatedTotal,
            canvassed_total: canvassedTotal,
            variance_percentage: variance,
            procurement_status: pr.procurement_status || (pr.status === 'Approved' ? 'Approved' : pr.status)
          };
        } catch (error) {
          return { ...pr, items: [], estimated_total: 0, canvassed_total: 0, error: error };
        }
      })
    );

    purchaseRequests.value = prsWithDetails;
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to load PRs',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewPRDetails = (pr) => {
  viewPR.value = pr;
  showDetailsDialog.value = true;
};

const viewPRPDF = (prId) => {
  const url = `${api.defaults.baseURL}/forms/pdf/preview/pr/${prId}`;
  window.open(url, '_blank');
};

const openCanvassingDialog = (pr) => {
  selectedPR.value = pr;
  canvassingForm.value = {
    supplier_name: pr.supplier_name || '',
    supplier_contact: '',
    quotation_number: '',
    quotation_date: new Date().toISOString().split('T')[0],
    remarks: '',
    items: pr.items.map(item => ({
      ...item,
      actual_unit_cost: item.actual_unit_cost || item.canvassed_unit_cost || item.estimated_unit_cost || 0,
      total_actual_cost: 0
    }))
  };

  canvassingForm.value.items.forEach(item => calculateItemCost(item));
  showCanvassingDialog.value = true;
};

const calculateItemCost = (item) => {
  item.total_actual_cost = (parseFloat(item.actual_unit_cost || 0) * parseInt(item.quantity_requested || 0));
};

const saveCanvassedPrices = async () => {
  if (!canSubmitCanvassing.value) return;

  submitting.value = true;
  try {
    await api.post(`/procurement/canvass/${selectedPR.value.id}`, {
      supplier_name: canvassingForm.value.supplier_name,
      supplier_contact: canvassingForm.value.supplier_contact,
      quotation_number: canvassingForm.value.quotation_number,
      quotation_date: canvassingForm.value.quotation_date,
      remarks: canvassingForm.value.remarks,
      items: canvassingForm.value.items.map(item => ({
        id: item.id,
        actual_unit_cost: item.actual_unit_cost
      })),
      processed_by: userStore.details.id
    });

    $q.notify({
      type: 'positive',
      message: 'Canvassed prices saved successfully',
      icon: 'check_circle'
    });

    showCanvassingDialog.value = false;
    await fetchApprovedPRs();
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: 'Failed to save canvassed prices',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const verifyAndProceed = async (pr) => {
  $q.dialog({
    title: 'Verify & Proceed',
    message: `Verify canvassed prices and proceed with purchasing for PR ${pr.pr_number}?`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    try {
      await api.post(`/procurement/verify/${pr.id}`, {
        processed_by: userStore.details.id
      });

      $q.notify({
        type: 'positive',
        message: pr.canvassed_total > pr.estimated_total
          ? 'Cost exceeded - Notification sent to SPMU Head'
          : 'Verified - Proceeding to purchasing',
        icon: 'check_circle'
      });

      await fetchApprovedPRs();
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: 'Failed to verify PR',
        caption: error.response?.data?.message || error.message
      });
    }
  });
};

const getCostClass = (pr) => {
  if (!pr.canvassed_total) return '';
  return pr.canvassed_total > pr.estimated_total ? 'text-red' : 'text-green';
};

const getItemCostClass = (item) => {
  const actualCost = parseFloat(item.actual_unit_cost || 0);
  const estimatedCost = parseFloat(item.estimated_unit_cost || 0);
  if (actualCost > estimatedCost) return 'text-red';
  return '';
};

const getVarianceColor = (variance) => {
  if (variance > 10) return 'red';
  if (variance > 0) return 'orange';
  return 'green';
};

const getTotalVarianceColor = () => {
  const variance = estimatedGrandTotal.value > 0
    ? ((actualGrandTotal.value - estimatedGrandTotal.value) / estimatedGrandTotal.value * 100)
    : 0;
  return getVarianceColor(variance);
};

const getItemVarianceColor = (item) => {
  const est = parseFloat(item.estimated_unit_cost || 0);
  const act = parseFloat(item.actual_unit_cost || 0);
  const variance = est > 0 ? ((act - est) / est * 100) : 0;
  return getVarianceColor(variance);
};

const formatVariance = (variance) => {
  if (!variance) return '0%';
  return `${variance > 0 ? '+' : ''}${variance.toFixed(1)}%`;
};

const formatTotalVariance = () => {
  const variance = estimatedGrandTotal.value > 0
    ? ((actualGrandTotal.value - estimatedGrandTotal.value) / estimatedGrandTotal.value * 100)
    : 0;
  return formatVariance(variance);
};

const formatItemVariance = (item) => {
  const est = parseFloat(item.estimated_unit_cost || 0);
  const act = parseFloat(item.actual_unit_cost || 0);
  const variance = est > 0 ? ((act - est) / est * 100) : 0;
  return formatVariance(variance);
};

const getStatusColor = (status) => {
  const colorMap = {
    'Approved': 'orange',
    'Canvassed': 'blue',
    'Cost_Exceeded': 'red',
    'Proceed_to_Purchase': 'green'
  };
  return colorMap[status] || 'grey';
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
  fetchApprovedPRs();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}
</style>
