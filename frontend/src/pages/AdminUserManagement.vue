<template>
  <q-page padding>
    <div class="row justify-between items-center q-mb-md">
        <div class="text-h5">System User Management</div>
        <q-btn label="Create New User" color="primary" icon="add" @click="newUserDialog = true" />
    </div>

    <q-card bordered flat>
        <q-table
            :rows="users"
            :columns="columns"
            row-key="id"
            title="Registered Users"
            :loading="loading"
        >
            <template v-slot:body-cell-role="props">
                <q-td :props="props">
                    <q-chip :color="roleColor(props.row.role)" text-color="white" dense>{{ props.row.role }}</q-chip>
                </q-td>
            </template>
            <template v-slot:body-cell-email_verified="props">
                <q-td :props="props">
                    <q-chip
                      :color="props.row.email_verified ? 'green' : 'orange'"
                      text-color="white"
                      dense
                      :icon="props.row.email_verified ? 'check_circle' : 'pending'"
                    >
                      {{ props.row.email_verified ? 'Verified' : 'Pending' }}
                    </q-chip>
                </q-td>
            </template>
            <template v-slot:body-cell-actions="props">
                <q-td :props="props">
                    <q-btn icon="edit" flat round size="sm" color="grey" @click="editUser(props.row)" />
                    <q-btn icon="lock" flat round size="sm" color="red" @click="resetPassword(props.row)" />
                </q-td>
            </template>
        </q-table>
    </q-card>

    <!-- Create/Edit User Dialog -->
    <q-dialog v-model="newUserDialog" persistent>
        <q-card class="" style="min-width: 450px;">
            <q-card-section class="bg-primary text-white">
                <div class="text-h6">{{ userForm.id ? 'Edit System User' : 'Create System User' }}</div>
            </q-card-section>
            <q-form @submit="saveUser">
                <q-card-section class="q-gutter-md">
                    <q-input v-model="userForm.full_name" label="Full Name" filled required />
                    <q-input
                      v-model="userForm.email"
                      type="email"
                      label="Email Address"
                      filled
                      required
                      :rules="[val => !!val && val.includes('@') || 'Valid email required']"
                    >
                      <template v-slot:prepend>
                        <q-icon name="email" />
                      </template>
                    </q-input>
                    <q-select v-model="userForm.role" :options="roleOptions" label="System Role" filled required />
                    <q-input
                      v-if="!userForm.id"
                      v-model="userForm.password"
                      type="password"
                      label="Initial Password"
                      filled
                      required
                      hint="User will receive OTP on first login"
                    >
                      <template v-slot:prepend>
                        <q-icon name="lock" />
                      </template>
                    </q-input>
                    <q-banner v-if="!userForm.id" class="bg-info text-white" rounded dense>
                      <template v-slot:avatar>
                        <q-icon name="info" />
                      </template>
                      User will receive an OTP via email on their first login for verification
                    </q-banner>
                    <!-- <div class="text-subtitle2">Module Access Permissions:</div>
                    <q-option-group
                        v-model="userForm.modules"
                        :options="moduleOptions"
                        type="checkbox"
                        inline
                        color="secondary"
                    /> -->
                </q-card-section>

                <q-card-actions align="right" class="q-pa-md">
                    <q-btn label="Cancel" color="grey" flat v-close-popup />
                    <q-btn label="Save User" type="submit" color="primary" :loading="saveLoading" />
                </q-card-actions>
            </q-form>
        </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const $q = useQuasar();
const loading = ref(true);
const saveLoading = ref(false);
const users = ref([]);
const newUserDialog = ref(false);
const userForm = ref({ id: null, full_name: '', email: '', role: 'EndUser', password: '', modules: [] });

const roleOptions = ['SuperAdmin', 'VPAA', 'SPMU_Head', 'AdminAide', 'Admin_Officer', 'Inspector', 'Budget', 'EndUser'];
const moduleOptions = [
    { label: 'RIS', value: 'RIS' },
    { label: 'Procurement (PR/Approve)', value: 'PROCUREMENT' },
    { label: 'Inspection (IAR)', value: 'INSPECTION' },
    { label: 'Inventory (Issue/ICS/PAR)', value: 'INVENTORY' },
    { label: 'Admin Officer (Property Tags/IIRUP/WMR)', value: 'ADMIN_OFFICER' },
    { label: 'Budget Submission', value: 'BUDGET' },
    { label: 'User Management', value: 'USER_MGMT' }
];

const columns = [
  { name: 'full_name', required: true, label: 'Full Name', align: 'left', field: 'full_name' },
  { name: 'email', label: 'Email', field: 'email', align: 'left' },
  { name: 'role', label: 'System Role', field: 'role' },
  { name: 'email_verified', label: 'Verified', field: 'email_verified',
    format: (val) => val ? 'Yes' : 'No' },
  { name: 'actions', label: 'Actions', field: 'actions' }
];

const roleColor = (role) => {
    switch(role) {
        case 'SuperAdmin': return 'red-10';
        case 'VPAA': return 'blue-10';
        case 'SPMU_Head': return 'green-7';
        case 'Admin_Officer': return 'purple-7';
        case 'EndUser': return 'grey-6';
        default: return 'orange-7';
    }
}

const roleModuleMap = {
  SuperAdmin: moduleOptions.map(opt => opt.value),
  VPAA: ['RIS', 'PROCUREMENT', 'BUDGET', 'USER_MGMT'],
  SPMU_Head: moduleOptions.map(opt => opt.value),
  AdminAide: ['RIS', 'INVENTORY'],
  Admin_Officer: ['ADMIN_OFFICER'],
  Inspector: ['INSPECTION'],
  Budget: ['BUDGET'],
  EndUser: ['RIS']
};

watch(() => userForm.value.role, (newRole) => {
  if (!userForm.value.id && newRole && roleModuleMap[newRole]) {
    userForm.value.modules = [...roleModuleMap[newRole]];
  }
});

onMounted(fetchUsers);

async function fetchUsers() {
  loading.value = true;
  try {
    const response = await api.get('/users/getUsersList');
    users.value = response.data.map(u => ({...u, modules: []}));
  } catch (error) {
    $q.notify({ type: 'negative', message: 'Failed to load user list.' + error });
    users.value = [];
  } finally {
    loading.value = false;
  }
}

async function saveUser() {
    saveLoading.value = true;
    try {
        if (userForm.value.id) {
            // API Route: /ascotinventory/api/v1/users/update
            await api.post('/users/update', userForm.value);
            $q.notify({ type: 'positive', message: 'User updated successfully!' });
        } else {
            // API Route: /ascotinventory/api/v1/users/create
            // New users will have first_login=1 and email_verified=0 by default
            await api.post('/users/create', {
                ...userForm.value,
                first_login: 1,
                email_verified: 0
            });
            $q.notify({
                type: 'positive',
                message: 'User created! They will receive OTP on first login.',
                caption: 'Email: ' + userForm.value.email
            });
        }
        newUserDialog.value = false;
        userForm.value = { id: null, full_name: '', email: '', role: 'EndUser', password: '', modules: [] };
        await fetchUsers(); // Refresh list
    } catch (error) {
        const errorMsg = error.response?.data?.message || error.message || 'Operation failed';
        $q.notify({ type: 'negative', message: errorMsg });
    } finally {
        saveLoading.value = false;
    }
}

function editUser(user) {
    // If backend does not provide modules, set from role
    const modules = user.modules && user.modules.length > 0
      ? user.modules
      : (roleModuleMap[user.role] ? [...roleModuleMap[user.role]] : []);
    userForm.value = { ...user, password: '', modules };
    newUserDialog.value = true;
}

function resetPassword(user) {
    $q.dialog({
        title: 'Reset Password',
        message: `Reset password for ${user.full_name} (${user.email})?`,
        prompt: {
            model: '',
            type: 'password',
            label: 'New Password',
            outlined: true
        },
        cancel: true,
        persistent: true
    }).onOk(async (newPassword) => {
        try {
            await api.post('/users/reset-password', {
                userId: user.id,
                newPassword: newPassword
            });
            $q.notify({
                type: 'positive',
                message: 'Password reset successfully!',
                caption: 'User will need to verify email on next login'
            });
        } catch (error) {
            const errorMsg = error.response?.data?.message || 'Failed to reset password';
            $q.notify({ type: 'negative', message: errorMsg });
        }
    });
}
</script>
