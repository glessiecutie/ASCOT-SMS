<template>
  <q-page class="q-pa-md bg-grey-1">
    <div class="row items-center q-mb-md">
      <q-icon name="assignment_turned_in" size="32px" class="q-mr-sm text-primary" />
      <div class="text-h5 text-weight-bold">SPMU Approval - Property Transfer Requests</div>
    </div>
    <q-table
      :rows="ptrRequests"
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
          <q-badge :color="props.row.status === 'Pending' ? 'orange' : (props.row.status === 'Pending_EndUser' ? 'blue' : (props.row.status === 'Completed' ? 'green' : 'grey'))" outline>
            {{ props.row.status }}
          </q-badge>
        </q-td>
      </template>
      <template v-slot:body-cell-actions="props">
        <q-td :props="props">
          <q-btn
            v-if="props.row.status === 'Pending'"
            color="primary"
            size="sm"
            icon="check_circle"
            label="Approve"
            @click="approveSpmu(props.row)"
            flat
          />
        </q-td>
      </template>
    </q-table>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'src/boot/axios';

const ptrRequests = ref([]);
const loading = ref(false);

const columns = [
  { name: 'ptr_no', label: 'PTR No.', field: 'ptr_no', align: 'left', sortable: true },
  { name: 'date', label: 'Date', field: 'date', align: 'left', sortable: true },
  { name: 'from_user_name', label: 'From User', field: 'from_user_name', align: 'left', sortable: true },
  { name: 'to_user_name', label: 'To User', field: 'to_user_name', align: 'left', sortable: true },
  { name: 'item_description', label: 'Item Description', field: 'item_description', align: 'left', sortable: true },
  { name: 'item_property_number', label: 'Property #', field: 'item_property_number', align: 'left', sortable: true },
  { name: 'item_date_acquired', label: 'Date Acquired', field: 'item_date_acquired', align: 'left', sortable: true },
  { name: 'status', label: 'Status', field: 'status', align: 'left', sortable: true },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' },
];

async function fetchPtrRequests() {
  loading.value = true;
  try {
    const { data } = await api.get('/property-transfer/requests', {
      params: { status: 'Pending' }
    });
    ptrRequests.value = data;
  } catch (e) {
    console.error(e);
    ptrRequests.value = [];
  } finally {
    loading.value = false;
  }
}

async function approveSpmu(row) {
  try {
    loading.value = true;
    await api.post(`/property-transfer/approve-spmu/${row.id}`);
    await fetchPtrRequests();
  } catch (e) {
    console.error('SPMU Approval Error:', e);
  } finally {
    loading.value = false;
  }
}

onMounted(fetchPtrRequests);
</script>

<style scoped>
</style>
