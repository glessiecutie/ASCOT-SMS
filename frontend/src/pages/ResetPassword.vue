<template>
  <q-layout view="lHh Lpr lFf" class="bg-grey-3">
    <q-page-container>
      <q-page class="row justify-center items-center">
        <q-card class="reset-card shadow-10 q-pa-lg" style="max-width: 450px;">
          <q-card-section class="text-center">
            <q-avatar size="70px" :color="tokenValid ? 'primary' : 'negative'" text-color="white" class="q-mb-md">
              <q-icon :name="tokenValid ? 'lock_reset' : 'error'" size="40px" />
            </q-avatar>
            <div class="text-h5 text-weight-bold q-mb-sm">
              {{ tokenValid ? 'Reset Password' : 'Invalid Link' }}
            </div>
            <div class="text-subtitle2 text-grey-7">
              {{ tokenValid ? 'Enter your new password below' : 'This reset link is invalid or has expired' }}
            </div>
          </q-card-section>

          <!-- Token Validating -->
          <div v-if="validating" class="text-center q-pa-lg">
            <q-spinner color="primary" size="50px" />
            <div class="text-body2 text-grey-7 q-mt-md">Validating reset link...</div>
          </div>

          <!-- Invalid Token -->
          <div v-else-if="!tokenValid" class="text-center q-pa-md">
            <q-btn
              label="Back to Login"
              color="primary"
              @click="$router.push('/login')"
              size="lg"
              class="full-width"
            />
          </div>

          <!-- Reset Password Form -->
          <q-form v-else @submit="handleResetPassword" class="q-gutter-md">
            <q-input
              v-model="newPassword"
              filled
              :type="showPassword ? 'text' : 'password'"
              label="New Password *"
              lazy-rules
              :rules="[
                val => val && val.length >= 6 || 'Password must be at least 6 characters'
              ]"
            >
              <template v-slot:prepend><q-icon name="lock" /></template>
              <template v-slot:append>
                <q-icon
                  :name="showPassword ? 'visibility' : 'visibility_off'"
                  class="cursor-pointer"
                  @click="showPassword = !showPassword"
                />
              </template>
            </q-input>

            <q-input
              v-model="confirmPassword"
              filled
              :type="showConfirmPassword ? 'text' : 'password'"
              label="Confirm New Password *"
              lazy-rules
              :rules="[
                val => val && val.length > 0 || 'Please confirm your password',
                val => val === newPassword || 'Passwords do not match'
              ]"
            >
              <template v-slot:prepend><q-icon name="lock" /></template>
              <template v-slot:append>
                <q-icon
                  :name="showConfirmPassword ? 'visibility' : 'visibility_off'"
                  class="cursor-pointer"
                  @click="showConfirmPassword = !showConfirmPassword"
                />
              </template>
            </q-input>

            <div class="text-caption text-grey-7 q-px-sm">
              <q-icon name="info" size="xs" /> Password must be at least 6 characters long
            </div>

            <q-card-actions align="center" class="q-pt-md">
              <q-btn
                label="Reset Password"
                type="submit"
                color="primary"
                class="full-width"
                :loading="loading"
                size="lg"
              />
            </q-card-actions>
          </q-form>

          <q-card-section class="text-center q-pt-md">
            <div class="text-body2">
              <router-link to="/login" class="text-primary text-weight-bold">
                Back to Login
              </router-link>
            </div>
          </q-card-section>
        </q-card>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<style scoped>
.reset-card {
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 2px 12px 0 rgba(33, 150, 243, 0.10);
  min-width: 320px;
  margin-top: 32px;
}
</style>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const router = useRouter();
const route = useRoute();
const $q = useQuasar();

const validating = ref(true);
const tokenValid = ref(false);
const loading = ref(false);
const showPassword = ref(false);
const showConfirmPassword = ref(false);

const token = ref('');
const email = ref('');
const newPassword = ref('');
const confirmPassword = ref('');

onMounted(async () => {
  token.value = route.query.token || '';

  if (!token.value) {
    tokenValid.value = false;
    validating.value = false;
    return;
  }

  await verifyToken();
});

async function verifyToken() {
  validating.value = true;
  try {
    const response = await api.post('/auth/verify-reset-token', {
      token: token.value
    });

    tokenValid.value = response.data.valid;
    email.value = response.data.email;

  } catch (error) {
    tokenValid.value = false;
    console.error('Token verification failed:', error);
  } finally {
    validating.value = false;
  }
}

async function handleResetPassword() {
  loading.value = true;
  try {
    await api.post('/auth/reset-password', {
      token: token.value,
      new_password: newPassword.value
    });

    $q.notify({
      type: 'positive',
      message: 'Password reset successfully! Redirecting to login...',
      timeout: 3000,
      icon: 'check_circle'
    });

    // Redirect to login after 2 seconds
    setTimeout(() => {
      router.push('/login');
    }, 2000);

  } catch (error) {
    const message = error.response?.data?.message || 'Password reset failed. Please try again.';
    $q.notify({
      type: 'negative',
      message: message
    });
  } finally {
    loading.value = false;
  }
}
</script>
