<template>
  <q-page padding>
    <div class="text-h5 q-mb-md">Admin Settings</div>
    <q-tabs v-model="tab" dense align="left" class="q-mb-md">
      <q-tab name="backup" label="Backup & Restore" />
      <q-tab name="offices" label="Manage Offices" />
      <q-tab name="fundClusters" label="Manage Fund Clusters" />
    </q-tabs>
    <q-tab-panels v-model="tab" animated>
      <q-tab-panel name="backup">
        <div class="text-h6 q-mb-md">Database Backup & Restore</div>
        <div class="q-gutter-md">
          <q-btn
            label="Backup Database"
            icon="cloud_download"
            color="primary"
            @click="backupDatabase"
            :loading="backupLoading"
          />
          <q-btn
            label="Restore Database"
            icon="cloud_upload"
            color="secondary"
            @click="restoreDialog = true"
          />
        </div>
        <q-banner class="bg-warning text-white q-mt-md" rounded>
          <template v-slot:avatar>
            <q-icon name="warning" />
          </template>
          <strong>Warning:</strong> Restoring a database will overwrite all current data. Make sure to backup first!
        </q-banner>
        <q-dialog v-model="restoreDialog">
          <q-card style="min-width: 400px">
            <q-card-section>
              <div class="text-h6">Restore Database</div>
              <div class="text-caption text-grey-7 q-mb-md">
                Select a .sql backup file to restore
              </div>
              <q-file
                v-model="restoreFile"
                label="Select SQL Backup File"
                filled
                accept=".sql"
                max-file-size="52428800"
                @rejected="onFileRejected"
              >
                <template v-slot:prepend>
                  <q-icon name="attach_file" />
                </template>
                <template v-slot:hint>
                  Maximum file size: 50MB
                </template>
              </q-file>
            </q-card-section>
            <q-card-actions align="right">
              <q-btn label="Cancel" flat v-close-popup />
              <q-btn
                label="Restore"
                color="primary"
                @click="restoreDatabase"
                :loading="restoreLoading"
                :disable="!restoreFile"
              />
            </q-card-actions>
          </q-card>
        </q-dialog>
      </q-tab-panel>
      <q-tab-panel name="offices">
        <q-btn label="Add Office" color="primary" @click="openOfficeDialog()" class="q-mb-md" />
        <q-table :rows="offices" :columns="officeColumns" row-key="id">
          <template v-slot:body-cell-action="props">
            <td>
              <q-btn icon="edit" flat round color="primary" @click="openOfficeDialog(props.row)" />
              <q-btn icon="delete" flat round color="negative" @click="deleteOffice(props.row.id)" />
            </td>
          </template>
        </q-table>
        <q-dialog v-model="officeDialog">
          <q-card>
            <q-card-section>
              <div class="text-h6">{{ officeForm.id ? 'Edit Office' : 'Add Office' }}</div>
              <q-input v-model="officeForm.name" label="Office Name" filled />
            </q-card-section>
            <q-card-actions align="right">
              <q-btn label="Cancel" v-close-popup />
              <q-btn label="Save" color="primary" @click="saveOffice" />
            </q-card-actions>
          </q-card>
        </q-dialog>
      </q-tab-panel>
      <q-tab-panel name="fundClusters">
        <q-btn label="Add Fund Cluster" color="primary" @click="openFundDialog()" class="q-mb-md" />
        <q-table :rows="fundClusters" :columns="fundColumns" row-key="id">
          <template v-slot:body-cell-action="props">
            <td>
              <q-btn icon="edit" flat round color="primary" @click="openFundDialog(props.row)" />
              <q-btn icon="delete" flat round color="negative" @click="deleteFundCluster(props.row.id)" />
            </td>
          </template>
        </q-table>
        <q-dialog v-model="fundDialog">
          <q-card>
            <q-card-section>
              <div class="text-h6">{{ fundForm.id ? 'Edit Fund Cluster' : 'Add Fund Cluster' }}</div>
              <q-input v-model="fundForm.name" label="Fund Cluster Name" filled />
            </q-card-section>
            <q-card-actions align="right">
              <q-btn label="Cancel" v-close-popup />
              <q-btn label="Save" color="primary" @click="saveFundCluster" />
            </q-card-actions>
          </q-card>
        </q-dialog>
      </q-tab-panel>
    </q-tab-panels>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';
const $q = useQuasar();
const tab = ref('backup');
const restoreDialog = ref(false);
const restoreFile = ref(null);
const backupLoading = ref(false);
const restoreLoading = ref(false);
const offices = ref([]);
const officeDialog = ref(false);
const officeForm = ref({ id: null, name: '' });
const officeColumns = [
  { name: 'name', label: 'Office Name', field: 'name', align: 'left' },
  { name: 'action', label: 'Action', field: () => '', align: 'center' },
];
const fundClusters = ref([]);
const fundDialog = ref(false);
const fundForm = ref({ id: null, name: '' });
const fundColumns = [
  { name: 'name', label: 'Fund Cluster Name', field: 'name', align: 'left' },
  { name: 'action', label: 'Action', field: () => '', align: 'center' },
];

onMounted(() => {
  fetchOffices();
  fetchFundClusters();
});

async function backupDatabase() {
  // Get user info from localStorage
  const userStr = localStorage.getItem('user');
  if (!userStr) {
    $q.notify({ type: 'negative', message: 'User session not found. Please login again.' });
    return;
  }

  const user = JSON.parse(userStr);

  // Prompt for password confirmation
  $q.dialog({
    title: 'Confirm Backup',
    message: 'Enter your password to confirm backup:',
    prompt: {
      model: '',
      type: 'password'
    },
    cancel: true,
    persistent: true
  }).onOk(async (password) => {
    backupLoading.value = true;
    try {
      $q.notify({
        type: 'info',
        message: 'Generating backup...',
        timeout: 1000
      });

      const res = await api.post('/database/backup', {
        userId: user.id,
        password: password
      }, { responseType: 'blob' });

      // Extract filename from Content-Disposition header or generate one
      const contentDisposition = res.headers['content-disposition'];
      let filename = 'backup.sql';
      if (contentDisposition) {
        const filenameMatch = contentDisposition.match(/filename="?(.+)"?/);
        if (filenameMatch) filename = filenameMatch[1];
      }

      const url = window.URL.createObjectURL(new Blob([res.data]));
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', filename);
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.URL.revokeObjectURL(url);

      $q.notify({
        type: 'positive',
        message: 'Database backup downloaded successfully!',
        icon: 'check_circle'
      });
    } catch (error) {
      console.error('Backup error:', error);
      const errorMsg = error.response?.data?.error || error.message || 'Failed to backup database.';
      $q.notify({
        type: 'negative',
        message: errorMsg,
        timeout: 5000
      });
    } finally {
      backupLoading.value = false;
    }
  });
}

async function restoreDatabase() {
  if (!restoreFile.value) {
    $q.notify({ type: 'warning', message: 'Please select a backup file.' });
    return;
  }

  // Confirm before restore
  $q.dialog({
    title: 'Confirm Restore',
    message: 'Are you sure you want to restore the database? This will overwrite all current data!',
    cancel: true,
    persistent: true,
    color: 'negative'
  }).onOk(async () => {
    restoreLoading.value = true;
    try {
      const formData = new FormData();
      formData.append('backup_file', restoreFile.value);

      $q.notify({
        type: 'info',
        message: 'Restoring database...',
        timeout: 2000
      });

      const response = await api.post('/database/restore', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      });

      $q.notify({
        type: 'positive',
        message: response.data.message || 'Database restored successfully!',
        icon: 'check_circle'
      });

      restoreDialog.value = false;
      restoreFile.value = null;

      // Reload data after restore
      fetchOffices();
      fetchFundClusters();
    } catch (error) {
      console.error('Restore error:', error);
      const errorMsg = error.response?.data?.error || error.message || 'Failed to restore database.';
      $q.notify({
        type: 'negative',
        message: errorMsg,
        caption: 'Please check the SQL file format and database permissions.',
        timeout: 5000
      });
    } finally {
      restoreLoading.value = false;
    }
  });
}

function onFileRejected(rejectedEntries) {
  const rejection = rejectedEntries[0];
  if (rejection.failedPropValidation === 'max-file-size') {
    $q.notify({
      type: 'negative',
      message: 'File is too large. Maximum size is 50MB.'
    });
  } else if (rejection.failedPropValidation === 'accept') {
    $q.notify({
      type: 'negative',
      message: 'Only .sql files are allowed.'
    });
  }
}
async function fetchOffices() {
  try {
    const res = await api.get('/offices');
    offices.value = res.data;
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to fetch offices.' });
    offices.value = [];
  }
}
function openOfficeDialog(row = null) {
  officeForm.value = row ? { ...row } : { id: null, name: '' };
  officeDialog.value = true;
}
async function saveOffice() {
  try {
    if (officeForm.value.id) {
      await api.post(`/offices/update/${officeForm.value.id}`, { name: officeForm.value.name });
      $q.notify({ type: 'positive', message: 'Office updated.' });
    } else {
      await api.post('/offices/create', { name: officeForm.value.name });
      $q.notify({ type: 'positive', message: 'Office created.' });
    }
    officeDialog.value = false;
    fetchOffices();
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to save office.' });
  }
}
async function deleteOffice(id) {
  try {
    await api.post(`/offices/delete/${id}`);
    $q.notify({ type: 'positive', message: 'Office deleted.' });
    fetchOffices();
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to delete office.' });
  }
}
async function fetchFundClusters() {
  try {
    const res = await api.get('/fund-clusters');
    fundClusters.value = res.data;
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to fetch fund clusters.' });
    fundClusters.value = [];
  }
}
function openFundDialog(row = null) {
  fundForm.value = row ? { ...row } : { id: null, name: '' };
  fundDialog.value = true;
}
async function saveFundCluster() {
  try {
    if (fundForm.value.id) {
      await api.post(`/fund-clusters/update/${fundForm.value.id}`, { name: fundForm.value.name });
      $q.notify({ type: 'positive', message: 'Fund cluster updated.' });
    } else {
      await api.post('/fund-clusters/create', { name: fundForm.value.name });
      $q.notify({ type: 'positive', message: 'Fund cluster created.' });
    }
    fundDialog.value = false;
    fetchFundClusters();
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to save fund cluster.' });
  }
}
async function deleteFundCluster(id) {
  try {
    await api.post(`/fund-clusters/delete/${id}`);
    $q.notify({ type: 'positive', message: 'Fund cluster deleted.' });
    fetchFundClusters();
  } catch (error) {
    console.error(error);
    $q.notify({ type: 'negative', message: 'Failed to delete fund cluster.' });
  }
}
</script>

<style scoped>
</style>
