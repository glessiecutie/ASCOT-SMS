<template>
  <q-layout view="lHh Lpr lFf">
    <!-- HEADER -->
    <q-header elevated class="bg-primary text-white">
      <q-toolbar>
        <q-btn flat dense round icon="menu" @click="toggleLeftDrawer" aria-label="Menu" />

        <q-toolbar-title class="q-ml-md">
          {{ userStore.details?.full_name || 'ASCOT SPMS' }}
        </q-toolbar-title>
        <q-chip outline icon="person" color="white" text-color="white" :label="formatRole(userStore.details?.role) || 'Guest'" />

        <q-btn flat round dense icon="logout" @click="logout" aria-label="Logout" class="q-ml-sm" />
      </q-toolbar>
    </q-header>

    <!-- NAVIGATION DRAWER (Sidebar) -->
    <q-drawer v-model="leftDrawerOpen" show-if-above bordered class="custom-sidenav">
      <q-list padding>

        <!-- Profile Card -->
        <div class="profile-card q-ma-md">
          <q-avatar size="80px" class="q-mb-sm">
            <img :src="userStore.details?.avatar || '/images/ASCT_logo.png'" alt="Profile" />
          </q-avatar>
          <div class="profile-name text-center">
            {{ userStore.details?.name || 'User Name' }}
            <q-icon name="verified" color="primary" size="18px" class="q-ml-xs" v-if="userStore.details?.role === 'SuperAdmin'" />
          </div>
          <div class="profile-role text-weight-bold text-primary">
            {{ formatRole(userStore.details?.role) || 'Role' }}
          </div>
        </div>

        <!-- Dynamic Navigation based on Role -->
        <template v-for="(item, index) in navigationItems" :key="index">
          <!-- Header -->
          <q-item-label v-if="item.header" header class="custom-sidenav-header">
            {{ item.header }}
          </q-item-label>

          <!-- Separator -->
          <q-separator v-else-if="item.separator" spaced />

          <!-- Menu Item -->
          <q-item v-else clickable :to="item.route" exact v-ripple>
            <q-item-section avatar><q-icon :name="item.icon" /></q-item-section>
            <q-item-section>{{ item.label }}</q-item-section>
          </q-item>
        </template>

      </q-list>
    </q-drawer>

    <!-- MAIN PAGE CONTAINER -->
    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useUserStore } from '../stores/user-store';
import { getNavigationForRole } from '../utils/permissions';

const router = useRouter();
const userStore = useUserStore();
const leftDrawerOpen = ref(false);

// Get navigation items based on user role
const navigationItems = computed(() => {
  const role = userStore.details?.role;
  return getNavigationForRole(role);
});

// Format role name for display
const formatRole = (role) => {
  const roleMap = {
    'SuperAdmin': 'Super Admin',
    'EndUser': 'End User',
    'SPMU_Head': 'SPMU Head',
    'AdminAide': 'Admin Aide',
    'Admin_Officer': 'Admin Officer',
    'VPAA': 'VPAA',
    'Procurement': 'Procurement Officer',
    'Inspector': 'Inspector',
    'Budget': 'Budget Officer'
  };
  return roleMap[role] || role;
};

function toggleLeftDrawer () {
  leftDrawerOpen.value = !leftDrawerOpen.value;
}

function logout() {
    userStore.logout();
    router.push('/login');
}
</script>

<style scoped>
/* Sidebar Navigation */
.custom-sidenav {
  background: linear-gradient(180deg, #ffffff 0%, #f5f7fa 100%);
  box-shadow: 2px 0 12px 0 rgba(0, 0, 0, 0.05);
}

.custom-sidenav-header {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--ascot-grey-600);
  letter-spacing: 1.2px;
  text-transform: uppercase;
  margin-top: 16px;
  margin-bottom: 8px;
  padding-left: 16px;
}

.q-item {
  border-radius: 8px;
  margin: 0 8px 4px 8px;
  transition: all 0.2s ease;
}

.q-item--active {
  background: var(--ascot-primary) !important;
  color: white !important;
}

.q-item--active .q-icon {
  color: white !important;
}

.q-item:hover {
  background: var(--ascot-grey-100);
  transform: translateX(4px);
}

/* Profile Card */
.profile-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  background: linear-gradient(135deg, var(--ascot-primary) 0%, var(--ascot-primary-dark) 100%);
  border-radius: 12px;
  box-shadow: var(--shadow-md);
  padding: 20px 16px;
  margin: 12px;
  color: white;
}

.profile-name {
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  color: white;
  text-align: center;
}

.profile-role {
  font-size: 0.875rem;
  margin-top: 4px;
  opacity: 0.95;
  text-align: center;
}

/* Toolbar */
.q-toolbar {
  padding: 12px 16px;
}

.q-toolbar-title {
  font-weight: 600;
  font-size: 1.125rem;
}
</style>
