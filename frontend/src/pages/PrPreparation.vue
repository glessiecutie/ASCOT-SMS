<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Prepare Purchase Request (PR)</div>
      <q-space />
      <q-btn
        flat
        round
        dense
        icon="refresh"
        @click="fetchValidatedRIS"
        :loading="loading"
      >
        <q-tooltip>Refresh</q-tooltip>
      </q-btn>
    </div>

    <q-card flat bordered class="q-mb-md">
      <q-card-section>
        <div class="text-subtitle1 text-weight-bold q-mb-sm">
          <q-icon name="info" color="primary" size="sm" class="q-mr-xs" />
          Validated RIS Ready for PR Creation
        </div>
        <div class="text-caption text-grey">
          Select a validated RIS to prepare and create a Purchase Request document.
        </div>
      </q-card-section>
    </q-card>

    <!-- Validated RIS List -->
    <q-card flat bordered>
      <q-table
        :rows="validatedRIS"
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
            placeholder="Search RIS Number, Office, Purpose..."
            style="min-width: 350px"
          >
            <template v-slot:append>
              <q-icon name="search" />
            </template>
          </q-input>
          <q-space />
          <q-chip color="primary" text-color="white" icon="check_circle">
            {{ validatedRIS.length }} Validated RIS
          </q-chip>
        </template>

        <template v-slot:body-cell-ris_number="props">
          <q-td :props="props">
            <div class="text-weight-bold text-primary">{{ props.row.ris_number }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-total_amount="props">
          <q-td :props="props">
            <div class="text-weight-bold">₱{{ formatMoney(props.row.total_amount) }}</div>
          </q-td>
        </template>

        <template v-slot:body-cell-validated_at="props">
          <q-td :props="props">
            {{ formatDate(props.row.validated_at) }}
          </q-td>
        </template>

        <template v-slot:body-cell-pr_status="props">
          <q-td :props="props">
            <q-badge
              v-if="props.row.has_pr"
              color="green"
              label="PR Created"
            />
            <q-badge
              v-else
              color="orange"
              label="No PR Yet"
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
                @click="viewRISDetails(props.row)"
              >
                <q-tooltip>View RIS</q-tooltip>
              </q-btn>

              <q-btn
                v-if="!props.row.has_pr"
                dense
                flat
                round
                color="positive"
                icon="add_shopping_cart"
                @click="preparePR(props.row)"
              >
                <q-tooltip>Prepare PR</q-tooltip>
              </q-btn>

              <q-btn
                v-if="props.row.has_pr"
                dense
                flat
                round
                color="secondary"
                icon="description"
                @click="viewPR(props.row)"
              >
                <q-tooltip>View PR</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- RIS View Dialog -->
    <RisViewDialog
      v-model="showRISDialog"
      :ris-id="selectedRISId"
    />

    <!-- PR Preparation Dialog -->
    <q-dialog v-model="showPRDialog" persistent maximized transition-show="slide-up" transition-hide="slide-down">
      <q-card>
        <q-bar class="bg-primary text-white">
          <q-icon name="shopping_cart" />
          <div class="text-h6 q-ml-sm">Prepare Purchase Request</div>
          <q-space />
          <q-btn flat dense icon="close" v-close-popup>
            <q-tooltip>Close</q-tooltip>
          </q-btn>
        </q-bar>

        <q-card-section class="q-pa-md" style="max-height: calc(100vh - 120px); overflow-y: auto;">
          <div class="row q-col-gutter-md">
            <!-- RIS Information Section -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-blue-1">
                  <div class="text-subtitle1 text-weight-bold">RIS Information</div>
                </q-card-section>
                <q-card-section>
                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-md-4">
                      <div class="text-caption text-grey">RIS Number</div>
                      <div class="text-weight-bold">{{ prForm.ris_number }}</div>
                    </div>
                    <div class="col-12 col-md-4">
                      <div class="text-caption text-grey">PR Number</div>
                      <div class="text-weight-bold">{{ prForm.pr_number }}</div>
                    </div>
                    <div class="col-12 col-md-4">
                      <div class="text-caption text-grey">Office</div>
                      <div>{{ prForm.office_name }}</div>
                    </div>
                    <div class="col-12 col-md-4">
                      <div class="text-caption text-grey">Fund Cluster</div>
                      <div>{{ prForm.fund_cluster }}</div>
                    </div>
                    <div class="col-12">
                      <div class="text-caption text-grey">Purpose</div>
                      <div>{{ prForm.purpose }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Items Section -->
            <div class="col-12">
              <q-card flat bordered>
                <q-card-section class="bg-orange-1">
                  <div class="text-subtitle1 text-weight-bold">Request Items</div>
                  <div class="text-caption">Review and update item details, costs, and form types</div>
                </q-card-section>
                <q-card-section class="q-pa-none">
                  <q-markup-table flat bordered dense>
                    <thead>
                      <tr>
                        <th style="width: 30px">#</th>
                        <th style="width: 250px">Description</th>
                        <th style="width: 150px">Specification</th>
                        <th style="width: 80px">Unit</th>
                        <th style="width: 80px">Qty</th>
                        <th style="width: 120px">Unit Cost</th>
                        <th style="width: 120px">Total</th>
                        <th style="width: 150px">Remarks</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in prForm.items" :key="item.id">
                        <td>{{ index + 1 }}</td>
                        <td>{{ item.description }}</td>
                        <td>{{ item.specification }}</td>
                        <td class="text-center">{{ item.unit }}</td>
                        <td class="text-center">{{ item.quantity_requested }}</td>
                        <td>
                          <q-input
                            disable
                            v-model.number="item.estimated_unit_cost"
                            type="number"
                            dense
                            borderless
                            prefix="₱"
                            @update:model-value="calculateItemTotal(item)"
                          />
                        </td>
                        <td class="text-right text-weight-bold">
                          ₱{{ formatMoney(item.total_cost) }}
                        </td>
                        <td>
                          <q-input
                            v-model="item.remarks"
                            dense
                            borderless
                            placeholder="Optional notes"
                          />
                        </td>
                      </tr>
                    </tbody>
                    <tfoot>
                      <tr>
                        <td colspan="6" class="text-right text-weight-bold">Grand Total:</td>
                        <td class="text-right text-weight-bold text-primary">
                          ₱{{ formatMoney(grandTotal) }}
                        </td>
                        <td colspan="2"></td>
                      </tr>
                    </tfoot>
                  </q-markup-table>
                </q-card-section>
              </q-card>
            </div>

            <!-- Remarks -->
            <div class="col-12">
              <q-input
                v-model="prForm.remarks"
                label="PR Remarks / Notes"
                type="textarea"
                outlined
                rows="3"
                hint="Optional: Add any special instructions or notes for this PR"
              />
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancel" color="grey" v-close-popup />
          <q-btn
            label="Create PR & Forward to VPAA"
            color="primary"
            icon="send"
            @click="createAndForwardPR"
            :loading="submitting"
            :disable="!canSubmitPR"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';
import { useUserStore } from 'stores/user-store';
import RisViewDialog from 'components/RisViewDialog.vue';

const $q = useQuasar();
const userStore = useUserStore();

// Data
const loading = ref(false);
const submitting = ref(false);
const validatedRIS = ref([]);
const searchFilter = ref('');
const showRISDialog = ref(false);
const selectedRISId = ref(null);
const showPRDialog = ref(false);

const pagination = ref({
  rowsPerPage: 15
});

const prForm = ref({
  request_id: null,
  ris_number: '',
  office_name: '',
  fund_cluster: '',
  purpose: '',
  pr_number: '',
  supplier_name: '',
  delivery_terms: '',
  payment_terms: '',
  mode_of_procurement: '',
  remarks: '',
  items: []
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
    name: 'purpose',
    label: 'Purpose',
    field: 'purpose',
    align: 'left',
    style: 'max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;'
  },
  {
    name: 'total_amount',
    label: 'Estimated Total',
    field: 'total_amount',
    align: 'right',
    sortable: true
  },
  {
    name: 'validated_by_name',
    label: 'Validated By',
    field: 'validated_by_name',
    align: 'left'
  },
  {
    name: 'validated_at',
    label: 'Validated Date',
    field: 'validated_at',
    align: 'center',
    sortable: true
  },
  {
    name: 'pr_status',
    label: 'PR Status',
    align: 'center'
  },
  {
    name: 'actions',
    label: 'Actions',
    align: 'center',
    style: 'width: 150px'
  }
];

// Computed
const grandTotal = computed(() => {
  return prForm.value.items.reduce((sum, item) => {
    return sum + (item.total_cost || 0);
  }, 0);
});

const canSubmitPR = computed(() => {
  return prForm.value.pr_number && prForm.value.items.length > 0;
});

// Methods
const fetchValidatedRIS = async () => {
  loading.value = true;
  try {
    const response = await api.get('/ris/list', {
      params: { status: 'Validated' }
    });

    // Fetch items for each RIS and calculate total
    const risWithDetails = await Promise.all(
      response.data.map(async (ris) => {
        try {
          const itemsResponse = await api.get(`/requests/ris/view/${ris.id}`);
          const items = itemsResponse.data.items || [];

          const totalAmount = items.reduce((sum, item) => {
            const cost = parseFloat(item.estimated_unit_cost || 0);
            const qty = parseInt(item.quantity_requested || 0);
            return sum + (cost * qty);
          }, 0);

          // Check if PR already exists
          const prCheckResponse = await api.get('/requests/pr/list', {
            params: { status: 'Pending_Approval,Approved,Declined' }
          }).catch(() => ({ data: [] }));

          const hasPR = prCheckResponse.data.some(pr => pr.request_id === ris.id);

          return {
            ...ris,
            total_amount: totalAmount,
            has_pr: hasPR
          };
        } catch (error) {
          console.error(`Error fetching details for RIS ${ris.id}:`, error);
          return {
            ...ris,
            total_amount: 0,
            has_pr: false
          };
        }
      })
    );

    validatedRIS.value = risWithDetails;
  } catch (error) {
    console.error('Error fetching validated RIS:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load validated RIS',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const viewRISDetails = (ris) => {
  selectedRISId.value = ris.id;
  showRISDialog.value = true;
};

const viewPR = async (ris) => {
  console.log('View PR for RIS:', ris);
  $q.notify({
    type: 'info',
    message: 'Opening PR details...',
    timeout: 1000
  });
  // TODO: Navigate to PR details page or open PR view dialog
};

const preparePR = async (ris) => {
  loading.value = true;
  try {
    const response = await api.get(`/requests/pr/generate/${ris.id}`);

    // Calculate grand total for all items
    const items = response.data.items.map(item => ({
      ...item,
      total_cost: (item.estimated_unit_cost || 0) * (item.quantity_requested || 0),
      remarks: ''
    }));
    const grandTotal = items.reduce((sum, item) => sum + (item.total_cost || 0), 0);
    const formType = grandTotal < 15000 ? 'ICS' : 'PAR';
    prForm.value = {
      request_id: ris.id,
      ris_number: response.data.ris_data.ris_number,
      office_name: response.data.ris_data.office_name,
      fund_cluster: response.data.ris_data.fund_cluster,
      purpose: response.data.ris_data.purpose,
      pr_number: response.data.suggested_pr_no,
      supplier_name: '',
      delivery_terms: '30 days upon receipt of Purchase Order',
      payment_terms: 'Upon delivery and acceptance',
      mode_of_procurement: 'Public Bidding',
      remarks: '',
      items: items.map(item => ({
        ...item,
        form_type: formType
      }))
    };

    showPRDialog.value = true;
  } catch (error) {
    console.error('Error preparing PR:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to prepare PR',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    loading.value = false;
  }
};

const calculateItemTotal = (item) => {
  const cost = parseFloat(item.estimated_unit_cost || 0);
  const qty = parseInt(item.quantity_requested || 0);
  item.total_cost = cost * qty;
};

const createAndForwardPR = async () => {
  if (!canSubmitPR.value) return;

  submitting.value = true;
  try {
    const payload = {
      request_id: prForm.value.request_id,
      pr_number: prForm.value.pr_number,
      supplier_name: prForm.value.supplier_name,
      delivery_terms: prForm.value.delivery_terms,
      payment_terms: prForm.value.payment_terms,
      mode_of_procurement: prForm.value.mode_of_procurement,
      remarks: prForm.value.remarks,
      user_id: userStore.details.id,
      items: prForm.value.items
    };

    await api.post('/requests/pr/create', payload);

    $q.notify({
      type: 'positive',
      message: 'Purchase Request created successfully',
      caption: 'PR has been forwarded to VPAA for approval',
      icon: 'check_circle'
    });

    showPRDialog.value = false;
    await fetchValidatedRIS();
  } catch (error) {
    console.error('Error creating PR:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to create PR',
      caption: error.response?.data?.message || error.message
    });
  } finally {
    submitting.value = false;
  }
};

const formatMoney = (amount) => {
  if (!amount) return '0.00';
  return parseFloat(amount).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

// Lifecycle
onMounted(() => {
  fetchValidatedRIS();
});
</script>

<style scoped>
.q-table th {
  font-weight: bold;
  background-color: #f5f5f5;
}

.q-markup-table tbody td {
  padding: 4px 8px;
}
</style>
