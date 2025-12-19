<template>
  <q-page padding>
    <div class="row q-col-gutter-md">
      <q-card v-for="card in cards" :key="card.label" class="col-12 col-md-4 q-mb-md" flat bordered>
        <q-card-section>
          <div class="text-h6">{{ card.label }}</div>
          <div class="text-h3 text-primary">{{ card.value }}</div>
        </q-card-section>
      </q-card>
    </div>
    <q-card flat bordered class="q-mt-lg">
      <q-card-section>
        <div class="text-h6">Accountable Items</div>
        <q-markup-table dense flat bordered>
          <thead>
            <tr>
              <th>Description</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in accountableItems" :key="item.id">
              <td>{{ item.description }}</td>
              <td>
                <q-badge :color="getStatusColor(item.status)">{{ item.status }}</q-badge>
              </td>
            </tr>
          </tbody>
        </q-markup-table>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useUserStore } from 'stores/user-store';

const userStore = useUserStore();
const userId = userStore.details?.id;

const cards = ref([
  { label: 'My Items', value: 0 },
  { label: 'Pending Requests', value: 0 },
  { label: 'Declined Requests', value: 0 },
  { label: 'In Progress Requests', value: 0 },
  { label: 'Completed Requests', value: 0 }
]);

const accountableItems = ref([]);

function getStatusColor(status) {
  if (status === 'transferred') return 'orange';
  if (status === 'returned') return 'green';
  return 'blue';
}

async function fetchDashboardStats() {
  // Example API endpoint, adjust as needed
  const res = await api.get(`/dashboard/enduser/${userId}`);
  const data = res.data;
  cards.value[0].value = data.totalRequested;
  cards.value[1].value = data.pending;
  cards.value[2].value = data.declined;
  cards.value[3].value = data.inProgress;
  cards.value[4].value = data.completed;
  accountableItems.value = data.accountableItems;
}

onMounted(() => {
  fetchDashboardStats();
});
</script>
