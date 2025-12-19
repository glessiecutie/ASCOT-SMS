<template>
  <q-dialog v-model="dialogVisible" persistent>
    <q-card style="min-width:50vw;max-width:90vw;">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">Request Property Transfer (PTR)</div>
        <q-space />
        <q-btn icon="close" flat round dense v-close-popup @click="closeDialog" />
      </q-card-section>
      <q-separator />
      <q-card-section>
        <q-form @submit.prevent="submitPTR">
          <q-input v-model="form.ptr_no" label="PTR No. *" outlined dense :rules="[val => !!val || 'PTR No. is required']" class="q-mb-sm" />
          <q-input v-model="form.date" label="Date *" type="date" outlined dense :rules="[val => !!val || 'Date is required']" class="q-mb-sm" />
          <q-select v-model="form.from_office_id" :options="offices" option-value="id" option-label="name" emit-value map-options label="From (Office/Officer) *" outlined dense :rules="[val => !!val || 'From office is required']" class="q-mb-sm" readonly />
          <q-select v-model="form.to_end_user_id" :options="endUserOptions" option-value="id" option-label="name" emit-value map-options label="To (End User) *" outlined dense :rules="[val => !!val || 'Recipient is required']" class="q-mb-sm" />
          <q-select v-model="form.to_office_id" :options="offices" option-value="id" option-label="name" emit-value map-options label="To (Office/Officer)" outlined dense class="q-mb-sm" />
          <q-select v-model="form.fund_cluster_id" :options="fundClusters.map(fc => ({ label: `${fc.code} - ${fc.description}`.trim(), value: fc.id }))" label="Fund Cluster *" outlined dense emit-value map-options :rules="[val => !!val || 'Fund cluster is required']" class="q-mb-sm" readonly />
          <div class="q-gutter-sm q-mb-sm">
            <div class="text-subtitle2">Transfer Type *</div>
            <q-option-group v-model="form.transfer_type" :options="transferTypes" color="primary" inline />
            <q-input v-if="form.transfer_type === 'Others'" v-model="form.transfer_type_others" label="Please specify" outlined dense class="q-mt-sm" />
          </div>
          <q-input class="q-mb-sm" v-model="form.reason" label="Reason for Transfer *" outlined type="textarea" rows="3" :rules="[val => !!val || 'Reason is required']" />
          <div class="q-mb-sm">
            <div class="text-subtitle2">Property Item</div>
            <q-input v-model="form.item_description" label="Description" outlined dense readonly />
            <q-input v-model="form.item_property_no" label="Property No." outlined dense readonly />
            <q-input v-model="form.item_date_acquired" label="Date Acquired" outlined dense readonly />
          </div>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <div class="text-subtitle2 q-mb-sm">Released/Turn Over by:</div>
              <q-input v-model="form.released_by_name" label="Name" outlined dense />
              <q-input v-model="form.released_by_position" label="Position" outlined dense class="q-mt-sm" />
              <q-input v-model="form.released_date" label="Date" type="date" outlined dense class="q-mt-sm" />
            </div>
            <div class="col-12 col-md-6">
              <div class="text-subtitle2 q-mb-sm">Received/Accepted by:</div>
              <q-input v-model="form.received_by_name" label="Name" outlined dense readonly />
              <q-input v-model="form.received_by_position" label="Position" outlined dense class="q-mt-sm" readonly />
              <q-input v-model="form.received_date" label="Date" type="date" outlined dense class="q-mt-sm" />
            </div>
          </div>
          <q-card-actions align="right" class="q-mt-md">
            <q-btn flat label="Cancel" color="grey" v-close-popup @click="closeDialog" />
            <q-btn color="primary" label="Submit PTR Request" type="submit" :loading="submitting" />
          </q-card-actions>
        </q-form>
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { api } from 'src/boot/axios';
import { useUserStore } from 'stores/user-store';

const props = defineProps({
  modelValue: Boolean,
  item: Object,
  offices: Array,
  fundClusters: Array
});
const emit = defineEmits(['update:modelValue', 'submitted']);

const userStore = useUserStore();
const submitting = ref(false);

const dialogVisible = ref(props.modelValue);
watch(() => props.modelValue, val => { dialogVisible.value = val; });
watch(dialogVisible, val => { emit('update:modelValue', val); });

const form = ref({
  ptr_no: '',
  date: new Date().toISOString().split('T')[0],
  from_office_id: null,
  to_office_id: null,
  to_end_user_id: null,
  fund_cluster_id: null,
  transfer_type: 'Reassignment',
  transfer_type_others: '',
  reason: '',
  item_description: '',
  item_property_no: '',
  item_date_acquired: '',
  released_by_name: '',
  released_by_position: '',
  released_date: '',
  received_by_name: 'SHERYL ROSE F. TECUICO',
  received_by_position: 'AO I/Acting Supply Officer',
  received_date: '',
  from_user_id: userStore.details?.id || null
});

const endUserOptions = ref([]);

async function fetchEndUsers() {
  try {
    const { data } = await api.get('/users', { params: { usertype: 'EndUser' } });
    endUserOptions.value = data.map(u => ({ id: u.id, name: u.name }));
  } catch (e) {
    console.error('Failed to fetch end users:', e);
    endUserOptions.value = [];
  }
}

onMounted(() => {
  fetchEndUsers();
});

const transferTypes = [
  { label: 'Reassignment', value: 'Reassignment' },
  { label: 'Relocate', value: 'Relocate' },
  { label: 'Others (specify)', value: 'Others' }
];

watch(() => props.item, (item) => {
  if (item) {
    // Always set property item details
    form.value.item_description = item.description || '';
    form.value.item_property_no = item.property_number || '';
    form.value.item_date_acquired = item.date_acquired || '';
    // Use office_id and fund_cluster from item if present
    form.value.from_office_id = item.office_id || null;
    form.value.fund_cluster_id = item.fund_cluster || null;
    // Optionally clear recipient and to_office_id
    form.value.to_end_user_id = null;
    form.value.to_office_id = null;
  } else {
    // Clear property item details if no item
    form.value.item_description = '';
    form.value.item_property_no = '';
    form.value.item_date_acquired = '';
    form.value.from_office_id = null;
    form.value.fund_cluster_id = null;
    form.value.to_end_user_id = null;
    form.value.to_office_id = null;
  }
});

onMounted(() => {
  // Auto-generate PTR No.
  const today = new Date();
  const yyyymmdd = today.toISOString().slice(0, 10).replace(/-/g, '');
  form.value.ptr_no = `PTR-${yyyymmdd}-${Math.floor(1000 + Math.random() * 9000)}`;
  if (userStore.details?.name) form.value.released_by_name = userStore.details.name;
  if (userStore.details?.position) form.value.released_by_position = userStore.details.position;
});

function closeDialog() {
  dialogVisible.value = false;
}

async function submitPTR() {
  submitting.value = true;
  try {
    // Debug: log the item object to check available keys
    console.log('PTR SUBMIT item:', props.item);
    // Try to get a unique id for the item (id, item_id, or property_number)
    const itemId = props.item?.id || props.item?.item_id || props.item?.property_number;
    const recipientId = form.value.to_end_user_id;
    if (!itemId || !recipientId) {
      alert('Item or recipient is missing.');
      submitting.value = false;
      return;
    }

    // console.log(form.value);
    // return
    await api.post('/enduser/request-ptr', {
      ...form.value,
      item_id: itemId,
      recipient_id: recipientId
    });
    emit('submitted');
    closeDialog();
  } catch (e) {
    console.error('PTR Submission Error:', e);
    // handle error
  } finally {
    submitting.value = false;
  }
}
</script>
