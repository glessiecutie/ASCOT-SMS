<template>
  <q-page padding>
    <div class="text-h5 q-mb-md">Submit Requisition and Issue Slip (RIS)</div>

    <!-- Submission Requirements Banner -->
    <q-banner class="bg-orange-1 text-orange-9 q-mb-md" rounded>
      <template v-slot:avatar>
        <q-icon name="rule" color="orange" size="md" />
      </template>
      <div class="text-weight-bold">Submission Requirements:</div>
      <ul class="q-my-sm q-pl-md">
        <li><strong>Supporting Document:</strong> Must upload at least one document (Project Proposal / APP-CSE / PPMP)</li>
        <li><strong>Item Costs:</strong> All items must have estimated unit cost entered (cannot be ₱0)</li>
      </ul>
    </q-banner>

    <q-form @submit="submitRis" class="q-gutter-md">

      <!-- SECTION 1: Header Details -->
      <q-card bordered flat>
        <q-card-section class="bg-grey-1 text-weight-bold">Request Header</q-card-section>
        <q-card-section>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-4">
              <q-select
                v-model="form.division"
                :options="divisionOptions"
                label="Division"
                outlined
                dense
                required
              />
              <q-input
                v-if="form.division && form.division.value === 'Others'"
                v-model="otherDivision"
                label="Please specify Division"
                outlined
                dense
                class="q-mt-xs"
                required
              />
            </div>
            <div class="col-12 col-md-8">
              <q-select
                v-model="form.office_id"
                :options="officeOptions"
                label="Office (Requester)"
                outlined
                dense
                required
              />
              <q-input
                v-if="form.office_id && form.office_id.value === 'Others'"
                v-model="otherOffice"
                label="Please specify Office"
                outlined
                dense
                class="q-mt-xs"
                required
              />
            </div>
            <div class="col-12">
              <q-input
                v-model="form.purpose"
                label="Purpose"
                type="textarea"
                outlined
                rows="3"
                required
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- SECTION 2: Requisition Table -->
      <q-card bordered flat>
        <q-card-section class="bg-grey-1 text-weight-bold row justify-between items-center">
            Requisition Items
            <q-btn label="Add Item" icon="add" color="secondary" size="sm" @click="addItem" />
        </q-card-section>
        <q-card-section>
          <q-markup-table separator="cell" flat bordered wrap-cells>
            <thead class="bg-blue-grey-1">
              <tr>
                <th class="text-left">Description</th>
                <th class="text-left">Specification</th>
                <th class="text-center">Unit</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Est. Unit Cost (₱) *</th>
                <th class="text-right">Total Cost</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in form.items" :key="index">
                <!-- Description -->
                <td><q-input v-model="item.description" dense borderless type="textarea" autogrow required /></td>
                <!-- Specification -->
                <td><q-input v-model="item.specification" dense borderless type="textarea" autogrow /></td>
                <!-- Unit -->
                <td>
                  <q-select v-model="item.unit" :options="['pc', 'unit', 'box', 'ream']" dense borderless options-dense required />
                </td>
                <!-- Quantity -->
                <td><q-input v-model.number="item.quantity" type="number" dense borderless input-class="text-center" :min="1" required /></td>
                <!-- Est Cost -->
                <td>
                  <q-input
                    v-model.number="item.estimated_cost"
                    type="number"
                    dense
                    borderless
                    input-class="text-right"
                    :min="0.01"
                    step="0.01"
                    required
                    :error="item.estimated_cost <= 0"
                    :error-message="item.estimated_cost <= 0 ? 'Cost required' : ''"
                  />
                </td>
                <!-- Total Calculation -->
                <td class="text-right text-weight-bold">{{ formatCurrency(item.quantity * item.estimated_cost) }}</td>
                <!-- Remove Button -->
                <td class="text-center">
                  <q-btn icon="delete" color="negative" flat round dense size="sm" @click="removeItem(index)" :disable="form.items.length === 1" />
                </td>
              </tr>
            </tbody>
          </q-markup-table>

          <div class="text-right q-mt-sm text-subtitle1 text-weight-bold">
            GRAND TOTAL: {{ formatCurrency(grandTotal) }}
          </div>
        </q-card-section>
      </q-card>

      <!-- SECTION 3: Additional Requirements Upload -->
      <q-card bordered flat class="q-mt-md">
        <q-card-section class="bg-grey-1 text-weight-bold">
          Upload Additional Requirements *
          <span class="text-caption text-grey-8 q-ml-sm">(Required: Project Proposal / APP-CSE / PPMP)</span>
        </q-card-section>
        <q-card-section>
          <q-banner class="bg-blue-1 text-blue-9 q-mb-md" dense rounded>
            <template v-slot:avatar>
              <q-icon name="info" color="blue" />
            </template>
            <strong>Required Documents:</strong> You must upload at least two of the following:
            <ul class="q-my-sm">
              <li>Project Proposal</li>
              <li>APP-CSE (Annual Procurement Plan - Common-use Supplies and Equipment) or PPMP (Project Procurement Management Plan)</li>
            </ul>
          </q-banner>
          <q-uploader
            ref="uploaderRef"
            url="/requests/ris/upload-requirement"
            :headers="[{ name: 'Authorization', value: '' }]"
            :factory="uploadFactory"
            :accept="'.pdf,.doc,.docx,.xls,.xlsx'"
            label="Upload PDF, Word, or Excel files (Required)"
            multiple
            auto-upload="false"
            @added="onFilesAdded"
            @removed="onFilesRemoved"
            @failed="onUploadFailed"
            @uploaded="onUploadSuccess"
            class="full-width"
            :hide-upload-btn="true"
            :class="{ 'border-negative': showDocumentError }"
          />
          <div v-if="showDocumentError" class="text-negative q-mt-sm text-weight-bold">
            <q-icon name="warning" /> At least one document must be uploaded before submitting RIS.
          </div>
          <div v-if="fileErrors.length" class="text-negative q-mt-sm">
            <div v-for="err in fileErrors" :key="err">{{ err }}</div>
          </div>
        </q-card-section>
      </q-card>

      <!-- SECTION 4: Submit -->
      <div class="row justify-end">
        <q-btn label="Submit RIS" type="submit" color="primary" size="lg" :loading="loading" icon="send" />
      </div>

    </q-form>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { api } from 'boot/axios';
import { useUserStore } from 'stores/user-store';
import { useQuasar } from 'quasar';

const $q = useQuasar();
const userStore = useUserStore();
const loading = ref(false);

const officeOptions = ref([]); // Will be populated from API
const divisionOptions = ref([
  {label: 'Academic', value: 'academic'},
  {label: 'Admin', value: 'admin'},
]);
const otherDivision = ref('');
const otherOffice = ref('');

const form = ref({
  user_id: userStore.details?.id || 101, // Default to Jane Doe for testing
  division: null,
  office_id: null,
  purpose: '',
  items: [
    { description: '', specification: '', unit: 'unit', quantity: 1, estimated_cost: 0 }
  ]
});
const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
const fileErrors = ref([]);
const uploadedFiles = ref([]);
const showDocumentError = ref(false);
let risIdForUpload = null;
const uploaderRef = ref(null);

const grandTotal = computed(() => {
  return form.value.items.reduce((acc, item) => acc + (item.quantity * item.estimated_cost), 0);
});

const formatCurrency = (val) => {
  return '₱ ' + Number(val).toLocaleString('en-PH', { minimumFractionDigits: 2 });
};

function addItem() {
  form.value.items.push({ description: '', specification: '', unit: 'pc', quantity: 1, estimated_cost: 0 });
}

function removeItem(index) {
  if (form.value.items.length > 1) {
    form.value.items.splice(index, 1);
  }
}

function onFilesAdded(files) {
  fileErrors.value = [];
  files.forEach(file => {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!allowedExtensions.includes(ext)) {
      fileErrors.value.push(`${file.name} is not a supported file type.`);
    }
  });
}

function onFilesRemoved(files) {
  // Remove error messages for files that were removed
  files.forEach(file => {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!allowedExtensions.includes(ext)) {
      const errMsg = `${file.name} is not a supported file type.`;
      const idx = fileErrors.value.indexOf(errMsg);
      if (idx !== -1) fileErrors.value.splice(idx, 1);
    }
  });
  // Optionally remove from uploadedFiles if needed
  uploadedFiles.value = uploadedFiles.value.filter(f => !files.some(rf => rf.name === f.name));
}

function onUploadFailed({ files }) {
  console.error('Upload Failed for files:', files);
  $q.notify({ type: 'negative', message: 'Some files failed to upload.' });
}

function onUploadSuccess({ files }) {
  uploadedFiles.value.push(...files);
  $q.notify({ type: 'positive', message: 'File(s) uploaded successfully.' });
}

function uploadFactory(files) {
  // Only upload if RIS ID is available
  if (!risIdForUpload) return Promise.reject('RIS ID not set');
  const uploads = files.map(file => {
    const formData = new FormData();
    formData.append('request_id', risIdForUpload);
    formData.append('requirement', file);
    return api.post('/requests/ris/upload-requirement', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
  });
  return Promise.all(uploads);
}

async function submitRis() {
  // Reset validation errors
  showDocumentError.value = false;

  // Validation 1: Check if at least two documents are uploaded
  if (!uploaderRef.value || uploaderRef.value.files.length < 2) {
    showDocumentError.value = true;
    $q.notify({
      type: 'negative',
      message: 'Please upload at least two required documents (Project Proposal / APP-CSE / PPMP)',
      icon: 'warning',
      timeout: 3000
    });
    // Scroll to upload section
    document.querySelector('.q-uploader')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  // Validation 2: Check if all items have unit cost > 0
  const itemsWithoutCost = form.value.items.filter(item => !item.estimated_cost || item.estimated_cost <= 0);
  if (itemsWithoutCost.length > 0) {
    $q.notify({
      type: 'negative',
      message: 'All items must have an estimated unit cost greater than 0',
      icon: 'warning',
      timeout: 3000
    });
    return;
  }

  loading.value = true;
  try {
    const payload = {
      ...form.value,
      division: form.value.division.value === 'Others' ? otherDivision.value : form.value.division.value,
      office_id: form.value.office_id.value === 'Others' ? otherOffice.value : form.value.office_id.value
    };
    // API Route: /ascotinventory/api/v1/requests/ris/submit
    const res = await api.post('/requests/ris/submit', payload);
    $q.notify({ type: 'positive', message: `RIS Submitted Successfully! ID: ${res.data.ris_id}` });
    // Set RIS ID for uploader
    risIdForUpload = res.data.ris_id;
    // Trigger uploader to upload files
    if (uploaderRef.value && uploaderRef.value.files.length > 0) {
      await uploaderRef.value.upload();
    }

    // Reset everything after successful upload
    uploadedFiles.value = [];
    fileErrors.value = [];
    risIdForUpload = null;

    // Reset the uploader component
    if (uploaderRef.value) {
      uploaderRef.value.reset();
    }

    // Reset form after success
    form.value.items = [{ description: '', specification: '', unit: 'pc', quantity: 1, estimated_cost: 0 }];
    form.value.purpose = '';
    form.value.division = divisionOptions.value.length > 0 ? divisionOptions.value[0] : null;
    form.value.office_id = officeOptions.value.length > 0 ? officeOptions.value[0] : null;

  } catch (error) {
    console.error('Submission Error:', error.response?.data || error);
    $q.notify({ type: 'negative', message: 'Error submitting RIS. Check console for details.' });
  } finally {
    loading.value = false;
  }
}


import { watch } from 'vue';

onMounted(() => {
  // Set default division
  if (divisionOptions.value.length > 0) {
    form.value.division = divisionOptions.value[0];
  }
  fetchOfficeOptions(form.value.division?.value);
});

// Watch for division changes to refetch office options
watch(
  () => form.value.division,
  (newDivision) => {
    if (newDivision && newDivision.value) {
      fetchOfficeOptions(newDivision.value);
    } else {
      officeOptions.value = [];
      form.value.office_id = null;
    }
  }
);

async function fetchOfficeOptions(division = null) {
  try {
    // If division is 'Others', show only 'Others' in office options
    if (division === 'Others') {
      officeOptions.value = [{ label: 'Others', value: 'Others' }];
      form.value.office_id = officeOptions.value[0];
      return;
    }
    // Replace with actual API call to fetch office options filtered by division
    let url = '/masterdata/offices/list';
    if (division) {
      url += `?division=${encodeURIComponent(division)}`;
    }
    const res = await api.get(url); // Adjust endpoint as needed
    officeOptions.value = Array.isArray(res.data) ? res.data.map(o => ({ label: o.name, value: o.id })) : [];
    officeOptions.value.push({ label: 'Others', value: 'Others' });
    if (officeOptions.value.length > 0) {
      form.value.office_id = officeOptions.value[0];
    }
  } catch (error) {
    $q.notify({ type: 'negative', message: 'Failed to load office options.' + error });
    officeOptions.value = [];
  }
}

</script>

<style scoped>
.border-negative {
  border: 2px solid #c10015 !important;
  border-radius: 4px;
}
</style>
