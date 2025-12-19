<template>
  <q-page class="q-pa-md bg-grey-1">
    <div class="row items-center q-mb-md">
      <q-icon name="assignment_turned_in" size="32px" class="q-mr-sm text-primary" />
      <div class="text-h5 text-weight-bold">My Accounted/Released Items</div>
    </div>
    <q-tabs v-model="activeTab" class="q-mb-md" dense align="left" indicator-color="primary">
      <q-tab name="accounted" label="Accounted/Released Items" />
      <q-tab name="received_ptr" label="Received PTRs" />
    </q-tabs>
    <q-separator />
    <q-tab-panels v-model="activeTab" animated>
      <q-tab-panel name="accounted">
        <q-table
          :rows="items"
          :columns="columns"
          row-key="id"
          :loading="loading"
          flat
          bordered
          separator="horizontal"
          :pagination="{ rowsPerPage: 10 }"
          class="bg-white shadow-2 rounded-borders"
        >
          <template v-slot:body-cell-status="props">
            <q-td :props="props">
              <q-badge :color="props.row.status === 'Completed' ? 'green' : (props.row.status === 'Documents_Issued' ? 'blue' : 'grey')" outline>
                {{ props.row.status }}
              </q-badge>
            </q-td>
          </template>
          <template v-slot:body-cell-unit_cost="props">
            <q-td :props="props">
              <span v-if="props.row.unit_cost">₱{{ Number(props.row.unit_cost).toLocaleString() }}</span>
            </q-td>
          </template>
          <template v-slot:body-cell-total_cost="props">
            <q-td :props="props">
              <span v-if="props.row.total_cost">₱{{ Number(props.row.total_cost).toLocaleString() }}</span>
            </q-td>
          </template>
          <template v-slot:body-cell-date_acquired="props">
            <q-td :props="props">
              <q-tooltip v-if="props.row.date_acquired">Date Acquired</q-tooltip>
              {{ props.row.date_acquired || '-' }}
            </q-td>
          </template>
          <template v-slot:body-cell-issued_at="props">
            <q-td :props="props">
              <q-tooltip v-if="props.row.issued_at">Issued At</q-tooltip>
              {{ props.row.issued_at ? new Date(props.row.issued_at).toLocaleDateString() : '-' }}
            </q-td>
          </template>
          <template v-slot:body-cell-actions="props">
            <q-td :props="props">
              <q-btn
                v-if="props.row.prs_id"
                color="primary"
                size="sm"
                icon="picture_as_pdf"
                label="PRS PDF"
                @click="openPrsPdf(props.row.prs_id)"
                flat
              />
              <q-btn
                color="orange"
                size="sm"
                icon="swap_horiz"
                label="Request PTR"
                class="q-ml-sm"
                @click="openPtrDialog(props.row)"
                flat
              />
              <!-- End User Approval Button -->
              <q-btn
                v-if="canApproveEndUser(props.row)"
                color="teal"
                size="sm"
                icon="check_circle"
                label="End User Approve"
                class="q-ml-sm"
                @click="approveEndUser(props.row)"
                flat
              />
            </q-td>
          </template>
        </q-table>
      </q-tab-panel>
      <q-tab-panel name="received_ptr">
        <q-table
          :rows="receivedPtrItems"
          :columns="receivedPtrColumns"
          row-key="id"
          :loading="loadingReceivedPtr"
          flat
          bordered
          separator="horizontal"
          :pagination="{ rowsPerPage: 10 }"
          class="bg-white shadow-2 rounded-borders"
        >
          <template v-slot:body-cell-status="props">
            <q-td :props="props">
              <q-badge :color="props.row.status === 'SPMU_Approved' ? 'blue' : 'grey'" outline>
                {{ props.row.status }}
              </q-badge>
            </q-td>
          </template>
          <template v-slot:body-cell-actions="props">
            <q-td :props="props">
              <q-btn
                v-if="canApproveEndUser(props.row)"
                color="teal"
                size="sm"
                icon="check_circle"
                label="Receive"
                class="q-ml-sm"
                @click="approveEndUser(props.row)"
                flat
              />
            </q-td>
          </template>
        </q-table>
      </q-tab-panel>
    </q-tab-panels>

    <PropertyTransferFormDialog
      v-model="showPtrDialog"
      :item="selectedPtrItem"
      :offices="offices"
      :fundClusters="fundClusters"
      @submitted="onPtrSubmitted"
    />
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'src/boot/axios';
import { useUserStore } from 'stores/user-store';
import PropertyTransferFormDialog from 'components/PropertyTransferFormDialog.vue';

const userStore = useUserStore();
const items = ref([]);
const receivedPtrItems = ref([]);
const loading = ref(false);
const loadingReceivedPtr = ref(false);
const showPtrDialog = ref(false);
const selectedPtrItem = ref(null);
const offices = ref([]);
const fundClusters = ref([]);
const activeTab = ref('accounted');

function openPtrDialog(item) {
  selectedPtrItem.value = item;
  showPtrDialog.value = true;
}

function onPtrSubmitted() {
  showPtrDialog.value = false;
  fetchItems();
}



    function canApproveEndUser(row) {
      // Only EndUser recipient can approve, and only if status is 'Pending_EndUser'
      return userStore.details?.role === 'EndUser' && row.status === 'SPMU_Approved' && row.to_user_id === userStore.details?.id;
    }

    async function approveEndUser(row) {
      try {
        loading.value = true;
        await api.post(`/property-transfer/approve-enduser/${row.id}`);
        await fetchItems();
      } catch (e) {
        console.error('End User Approval Error:', e);
      } finally {
        loading.value = false;
      }
    }
const columns = [
  { name: 'ris_number', label: 'RIS #', field: 'ris_number', align: 'left', sortable: true },
  { name: 'property_number', label: 'Property #', field: 'property_number', align: 'left', sortable: true },
  { name: 'description', label: 'Description', field: 'description', align: 'left', sortable: true },
  { name: 'quantity', label: 'Qty', field: 'quantity', align: 'right', sortable: true },
  { name: 'unit', label: 'Unit', field: 'unit', align: 'left', sortable: true },
  { name: 'unit_cost', label: 'Unit Cost', field: 'unit_cost', align: 'right', sortable: true, format: val => val ? `₱${Number(val).toLocaleString()}` : '' },
  { name: 'total_cost', label: 'Total Cost', field: 'total_cost', align: 'right', sortable: true, format: val => val ? `₱${Number(val).toLocaleString()}` : '' },
  { name: 'date_acquired', label: 'Date Acquired', field: 'date_acquired', align: 'left', sortable: true },
  { name: 'issued_at', label: 'Issued At', field: 'issued_at', align: 'left', sortable: true },
  { name: 'status', label: 'Status', field: 'status', align: 'left', sortable: true },
  { name: 'purpose', label: 'Purpose', field: 'purpose', align: 'left', sortable: true },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' },
];

const receivedPtrColumns = [
  { name: 'ptr_no', label: 'PTR No.', field: 'ptr_no', align: 'left', sortable: true },
  { name: 'item_description', label: 'Item', field: 'item_description', align: 'left', sortable: true },
  { name: 'item_property_number', label: 'Property #', field: 'item_property_number', align: 'left', sortable: true },
  { name: 'item_date_acquired', label: 'Date Acquired', field: 'item_date_acquired', align: 'left', sortable: true },
  { name: 'status', label: 'Status', field: 'status', align: 'left', sortable: true },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' },
];

function openPrsPdf(prsId) {
  const url = `/ascotinventory/api/v1/forms/pdf/generate/prs/${prsId}`;
  window.open(url, '_blank');
}

async function fetchItems() {
  loading.value = true;
  try {
    const { data } = await api.get('/enduser/accounted-items', {
      params: {
        user_id: userStore.details?.id,
        include: 'office_id,fund_cluster_id' // request these fields if supported by backend
      }
    });
    items.value = data;
  } catch (e) {
    console.error(e);
    items.value = [];
  } finally {

    loading.value = false;
  }
}

async function fetchPtrForEndUserApproval() {
  loadingReceivedPtr.value = true;
  try {
    const { data } = await api.get('/property-transfer/requests', {
      params: {
        status: 'SPMU_Approved',
        to_user_id: userStore.details?.id
      }
    });
    receivedPtrItems.value = data;
  } catch (e) {
    console.error('Failed to fetch SPMU_Approved PTRs:', e);
    receivedPtrItems.value = [];
  } finally {
    loadingReceivedPtr.value = false;
  }
}

onMounted(async () => {
  await fetchItems();
  await fetchPtrForEndUserApproval();
  // Fetch offices and fund clusters for PTR form
  try {
    const [officesRes, fundClustersRes] = await Promise.all([
      api.get('/offices'),
      api.get('/fund-clusters')
    ]);
    offices.value = officesRes.data;
    fundClusters.value = fundClustersRes.data;
  } catch (e) {
    console.error('Failed to fetch offices or fund clusters:', e);
    offices.value = [];
    fundClusters.value = [];
  }
});
</script>

<style scoped>
</style>
