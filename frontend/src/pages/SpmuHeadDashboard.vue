<template>
  <q-page padding class="dashboard-page">
    <div class="welcome-header q-mb-lg">
      <div class="row items-center">
        <div class="col">
          <div class="text-h4 text-weight-bold text-primary">Welcome back, SPMU Head!</div>
          <div class="text-subtitle1 text-grey-7 q-mt-xs">
            <q-chip square color="primary" text-color="white" icon="verified" size="md">SPMU Head</q-chip>
          </div>
        </div>
      </div>
    </div>
    <div class="dashboard-content">
      <div class="text-h5 text-weight-bold q-mb-md">
        <q-icon name="verified" color="primary" size="28px" class="q-mr-sm" />SPMU Workflow Overview
      </div>
      <div class="row q-col-gutter-md q-mb-sm dashboard-cards-row">
        <div class="col-12 col-md-2 q-mb-md">
          <div class="dashboard-card dashboard-card-blue cursor-pointer" @click="goToPage('/spmu/validation')">
            <div class="dashboard-card-header">
              <q-icon name="pending_actions" size="28px" class="dashboard-card-icon" />
            </div>
            <div class="dashboard-card-label">Validation Queue</div>
            <div class="dashboard-card-value">{{ counts.validation }}</div>
          </div>
        </div>
        <div class="col-12 col-md-2 q-mb-md">
          <div class="dashboard-card dashboard-card-yellow cursor-pointer" @click="goToPage('/spmu/item-processing')">
            <div class="dashboard-card-header">
              <q-icon name="inventory_2" size="28px" class="dashboard-card-icon" />
            </div>
            <div class="dashboard-card-label">Processing Queue</div>
            <div class="dashboard-card-value">{{ counts.processing }}</div>
          </div>
        </div>
        <div class="col-12 col-md-2 q-mb-md">
          <div class="dashboard-card dashboard-card-green cursor-pointer" @click="goToPage('/spmu/final-issuance')">
            <div class="dashboard-card-header">
              <q-icon name="task_alt" size="28px" class="dashboard-card-icon" />
            </div>
            <div class="dashboard-card-label">Ready for Issuance</div>
            <div class="dashboard-card-value">{{ counts.finalIssuance }}</div>
          </div>
        </div>
        <div class="col-12 col-md-2 q-mb-md">
          <div class="dashboard-card dashboard-card-orange cursor-pointer" @click="goToPage('/spmu/returns')">
            <div class="dashboard-card-header">
              <q-icon name="undo" size="28px" class="dashboard-card-icon" />
            </div>
            <div class="dashboard-card-label">Returns</div>
            <div class="dashboard-card-value">{{ counts.returns }}</div>
          </div>
        </div>
        <div class="col-12 col-md-2 q-mb-md">
          <div class="dashboard-card dashboard-card-cyan cursor-pointer" @click="goToPage('/spmu/transfer')">
            <div class="dashboard-card-header">
              <q-icon name="swap_horiz" size="28px" class="dashboard-card-icon" />
            </div>
            <div class="dashboard-card-label">Transfer</div>
            <div class="dashboard-card-value">{{ counts.transfer }}</div>
          </div>
        </div>
      </div>
      <div class="row q-col-gutter-md q-mb-md">
        <div class="col-12 col-md-3">
          <q-select v-model="type" :options="typeOptions" label="Document Type" dense />
        </div>
        <div class="col-12 col-md-6">
          <q-input v-model="search" label="Search (description/property #)" dense clearable @keyup.enter="fetchItems" />
        </div>
        <div class="col-12 col-md-3 flex flex-center">
          <q-btn color="primary" label="Search" @click="fetchItems" />
        </div>
      </div>
      <!-- <q-table
        :rows="items"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        dense
        :filter="search"
        :pagination="{ rowsPerPage: 10 }"
      /> -->
       <q-table
        :rows="items"
        :columns="columns"
        row-key="id"
        :loading="loading"
        bordered
        flat
        dense
        :filter="search"
        :pagination="{ rowsPerPage: 10 }"
        :wrap-cells="true"
        class="spmu-table q-mt-md"
        :separator="'cell'"
        :striped="true"
        :hover="true"
        :rounded="true"
      >
        <template v-slot:header="props">
          <q-tr :props="props" class="spmu-table-header">
            <q-th v-for="col in props.cols" :key="col.name" :props="props" class="spmu-th">{{ col.label }}</q-th>
          </q-tr>
        </template>
        <template v-slot:body="props">
          <q-tr :props="props" class="spmu-table-row">
            <q-td v-for="col in props.cols" :key="col.name" :props="props" class="spmu-td">
              {{ props.row[col.field] }}
            </q-td>
          </q-tr>
        </template>
      </q-table>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { api } from 'src/boot/axios';
import { getSpmuDashboardCounts } from 'src/api/spmuDashboard';

const typeOptions = [
  { label: 'ICS', value: 'ICS' },
  { label: 'PAR', value: 'PAR' }
];
const type = ref('ICS');
const search = ref('');
const items = ref([]);
const loading = ref(false);
const counts = ref({ processing: 0, validation: 0, finalIssuance: 0, returns: 0, transfer: 0 });

const columns = [
  { name: 'property_number', label: 'Property #', field: 'property_number', align: 'left', sortable: true },
  { name: 'description', label: 'Description', field: 'description', align: 'left', sortable: true },
  { name: 'quantity', label: 'Qty', field: 'quantity', align: 'right', sortable: true },
  { name: 'unit', label: 'Unit', field: 'unit', align: 'left', sortable: true },
  { name: 'unit_cost', label: 'Unit Cost', field: 'unit_cost', align: 'right', sortable: true },
  { name: 'total_cost', label: 'Total Cost', field: 'total_cost', align: 'right', sortable: true },
  { name: 'date_acquired', label: 'Date Acquired', field: 'date_acquired', align: 'left', sortable: true, required: false },
];

const router = useRouter();
function goToPage(path) {
  router.push(path);
}

async function fetchItems() {
  loading.value = true;
  try {
    const { data } = await api.get('/spmu/item-breakdown', {
      params: {
        type: type.value,
        search: search.value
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

async function fetchCounts() {
  try {
    const { data } = await getSpmuDashboardCounts();
    counts.value = data;
  } catch (e) {
    console.error(e);
    counts.value = { processing: 0, validation: 0, finalIssuance: 0 };
  }
}

onMounted(() => {
  fetchItems();
  fetchCounts();
});
</script>

<style scoped>
</style>
<style scoped>
.dashboard-page {
  background: #f5f7fa;
  min-height: 100vh;
}
.welcome-header {
  background: white;
  padding: 24px;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}
.dashboard-content {
  animation: fadeIn 0.4s ease-in;
}
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
.dashboard-cards-row {
  align-items: stretch;
}
.dashboard-card {
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.07);
  padding: 16px 16px 14px 16px;
  background: #f7f8fa;
  min-height: 120px;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  position: relative;
  transition: box-shadow 0.2s, transform 0.2s;
  margin-bottom: 0;
}
.dashboard-card:hover {
  box-shadow: 0 6px 18px rgba(0,0,0,0.13);
  transform: translateY(-2px) scale(1.02);
}
.dashboard-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.dashboard-card-icon {
  opacity: 0.85;
}
.dashboard-card-label {
  font-size: 1.08rem;
  font-weight: 600;
  margin-bottom: 6px;
  color: #222b45;
}
.dashboard-card-value {
  font-size: 1.35rem;
  font-weight: 700;
  color: #1a73e8;
  letter-spacing: 0.5px;
}
.dashboard-card-blue {
  background: #e3e8fd;
}
.dashboard-card-green {
  background: #d2f5e3;
}
.dashboard-card-yellow {
  background: #fff5d1;
}
.dashboard-card-orange {
  background: #ffe5c2;
}
.dashboard-card-cyan {
  background: #d6f3f7;
}
/* Elegant Glassmorphism Table Styles */
      .spmu-table {
        border-radius: 18px;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.65);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.10), 0 1.5px 8px 0 rgba(80, 80, 180, 0.07);
        backdrop-filter: blur(8px) saturate(1.2);
        border: 1.5px solid rgba(200, 210, 255, 0.25);
        margin-bottom: 32px;
      }
      .spmu-table-header {
        background: linear-gradient(90deg, #e3e8fd 0%, #f5f7fa 100%);
        box-shadow: 0 2px 8px rgba(80, 80, 180, 0.04);
      }
      .spmu-th {
        font-weight: 700;
        color: #3a3a7c;
        font-size: 1.08rem;
        background: transparent;
        border-bottom: 2px solid #dbeafe;
        letter-spacing: 0.02em;
        padding: 14px 12px;
        transition: background 0.2s, color 0.2s;
      }
      .spmu-table-row {
        transition: background 0.22s, box-shadow 0.22s;
        border-radius: 12px;
      }
      .spmu-table-row:hover {
        background: linear-gradient(90deg, #e3e8fd 0%, #f7f8fa 100%) !important;
        box-shadow: 0 2px 12px rgba(80, 80, 180, 0.08);
      }
      .spmu-table-row:active {
        background: linear-gradient(90deg, #dbeafe 0%, #e0f7fa 100%) !important;
      }
      .spmu-td {
        font-size: 1.01rem;
        color: #2a2a4d;
        border-bottom: 1px solid #e3e8fd;
        padding: 13px 12px;
        background: rgba(255,255,255,0.85);
        transition: background 0.18s, color 0.18s;
      }
      .spmu-table-row:last-child .spmu-td {
        border-bottom: none;
      }
      .spmu-th, .spmu-td {
        border-right: 1px solid #e3e8fd;
      }
      .spmu-th:last-child, .spmu-td:last-child {
        border-right: none;
      }
      /* Subtle pastel accent for table corners */
      .spmu-table::before {
        content: '';
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        pointer-events: none;
        border-radius: 18px;
        box-shadow: 0 0 0 4px rgba(180, 200, 255, 0.08) inset;
      }
</style>
