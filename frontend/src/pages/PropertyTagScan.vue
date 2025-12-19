<template>
  <q-page class="q-pa-md flex flex-center">
    <div class="q-gutter-md" style="max-width: 500px; width: 100%">
      <q-card>
        <q-card-section>
          <div class="text-h6">Scan Property Tag QR Code</div>
          <q-separator class="q-my-md" />
          <qrcode-stream @decode="onDecode" :paused="!!itemData || loading" />
          <div v-if="scanError" class="text-negative q-mt-md">{{ scanError }}</div>
          <div v-if="loading" class="q-mt-md"><q-spinner-dots color="primary" size="2em" /> Loading...</div>
        </q-card-section>
        <q-card-section v-if="itemData">
          <div class="text-h6">Property Details</div>
          <q-list bordered>
            <q-item>
              <q-item-section label>End User</q-item-section>
              <q-item-section>{{ itemData.end_user || '-' }}</q-item-section>
            </q-item>
            <q-item>
              <q-item-section label>Office</q-item-section>
              <q-item-section>{{ itemData.office || '-' }}</q-item-section>
            </q-item>
            <q-item>
              <q-item-section label>Date Acquired</q-item-section>
              <q-item-section>{{ itemData.date_acquired || '-' }}</q-item-section>
            </q-item>
            <q-item>
              <q-item-section label>Description</q-item-section>
              <q-item-section>{{ itemData.description || '-' }}</q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
        <q-card-actions align="right" v-if="itemData">
          <q-btn color="primary" label="Scan Another" @click="resetScan" />
        </q-card-actions>
      </q-card>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';

const route = useRoute();
const itemData = ref(null);
const scanError = ref('');
const loading = ref(false);

function fetchTagById(id) {
  scanError.value = '';
  loading.value = true;
  fetch(`/ascotinventory/api/v1/property-tag/${encodeURIComponent(id)}`)
    .then(res => {
      if (!res.ok) throw new Error('Not found');
      return res.json();
    })
    .then(data => {
      itemData.value = data;
      loading.value = false;
    })
    .catch(() => {
      scanError.value = 'Invalid or unrecognized property tag ID.';
      loading.value = false;
    });
}

function onDecode(content) {
  fetchTagById(content);
}

function resetScan() {
  itemData.value = null;
  scanError.value = '';
  loading.value = false;
}

onMounted(() => {
  if (route.params.id) {
    fetchTagById(route.params.id);
  }
});
</script>

<style scoped>
.qrcode-stream {
  width: 100%;
  min-height: 250px;
}
</style>
