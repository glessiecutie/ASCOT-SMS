<template>
  <q-page class="q-pa-md">
    <q-card>
      <q-card-section>
        <div class="text-h6">Audit Log</div>
        <div class="text-subtitle2">System activity history for Super Admin and SPMU Head</div>
      </q-card-section>
      <q-separator />
      <q-card-section>
        <q-table
          :rows="logs"
          :columns="columns"
          row-key="id"
          :loading="loading"
          :filter="filter"
          flat
          dense
        >
          <template v-slot:top-right>
            <q-input dense debounce="300" v-model="filter" placeholder="Search logs..." />
          </template>
        </q-table>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { getAuditLogs } from 'src/api/auditLog';

const logs = ref([]);
const loading = ref(false);
const filter = ref('');

const columns = [
  { name: 'created_at', label: 'Timestamp', field: 'created_at', sortable: true, align: 'left' },
  { name: 'user_id', label: 'User ID', field: 'user_id', align: 'left' },
  { name: 'action', label: 'Action', field: 'action', align: 'left' },
  { name: 'table_name', label: 'Table', field: 'table_name', align: 'left' },
  { name: 'record_id', label: 'Record ID', field: 'record_id', align: 'left' },
  { name: 'ip_address', label: 'IP Address', field: 'ip_address', align: 'left' },
  { name: 'user_agent', label: 'User Agent', field: 'user_agent', align: 'left' },
  { name: 'old_values', label: 'Old Values', field: 'old_values', align: 'left' },
  { name: 'new_values', label: 'New Values', field: 'new_values', align: 'left' },
];

onMounted(async () => {
  loading.value = true;
  try {
    const res = await getAuditLogs();
    logs.value = res.data || [];
  } catch (e) {
    console.error('Failed to fetch audit logs:', e);
    // handle error
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.q-table {
  font-size: 13px;
}
</style>
