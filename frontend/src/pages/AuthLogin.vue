<template>
  <q-layout view="lHh Lpr lFf" class="bg-grey-3">
    <q-page-container>
      <q-page class="row justify-center items-center">
        <q-card class="login-card shadow-10 q-pa-lg" style="width: 400px;">
          <q-card-section class="text-center">
            <q-avatar size="80px" class="q-mb-md">
              <img src="/images/ASCT_logo.png" alt="ASCOT Logo" />
            </q-avatar>
            <div class="text-h5 text-primary text-weight-bold">ASCOT SPMS</div>
            <div class="text-subtitle1 text-grey-7">Supply & Property Management</div>
          </q-card-section>
          <q-form @submit="handleLogin" class="q-gutter-md">
            <q-input
              v-model="loginForm.email"
              filled
              type="email"
              label="Email Address"
              lazy-rules
              :rules="[val => val && val.length > 0 || 'Please enter your email']"
            >
              <template v-slot:prepend><q-icon name="email" /></template>
            </q-input>
            <q-input
              v-model="loginForm.password"
              filled
              :type="showPassword ? 'text' : 'password'"
              label="Password"
              lazy-rules
              :rules="[val => val && val.length > 0 || 'Please enter password']"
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

            <!-- Forgot Password Link -->
            <div class="text-right">
              <a href="#" @click.prevent="showForgotPassword = true" class="text-primary text-caption">
                Forgot Password?
              </a>
            </div>

            <q-card-actions align="center">
              <q-btn
                label="Login"
                type="submit"
                color="primary"
                class="full-width login-btn"
                :loading="loading"
                size="lg"
              />
            </q-card-actions>

            <!-- Register Link -->
            <q-card-section class="text-center q-pt-none">
              <div class="text-body2">
                Don't have an account?
                <router-link to="/register" class="text-primary text-weight-bold">
                  Register here
                </router-link>
              </div>
            </q-card-section>
          </q-form>
        </q-card>
      </q-page>
    </q-page-container>

    <!-- OTP Verification Dialog -->
    <OtpVerification
      v-model="showOtpDialog"
      :user-id="otpUserId"
      :email="otpEmail"
      @verified="handleOtpVerified"
      @cancel="handleOtpCancel"
    />

    <!-- Forgot Password Dialog -->
    <ForgotPassword
      v-model="showForgotPassword"
    />
  </q-layout>
</template>
<style>
.login-card {
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 2px 12px 0 rgba(33, 150, 243, 0.10);
  min-width: 320px;
  max-width: 400px;
  margin-top: 32px;
}
.login-btn {
  border-radius: 8px;
  font-size: 1.1rem;
  font-weight: 600;
  letter-spacing: 1px;
}
</style>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { api } from 'boot/axios';
import { useUserStore } from 'stores/user-store';
import { useQuasar } from 'quasar';
import OtpVerification from 'components/OtpVerification.vue';
import ForgotPassword from 'components/ForgotPassword.vue';

const router = useRouter();
const userStore = useUserStore();
const $q = useQuasar();

const loading = ref(false);
const showOtpDialog = ref(false);
const showForgotPassword = ref(false);
const showPassword = ref(false);
const otpUserId = ref(null);
const otpEmail = ref('');

const loginForm = ref({
  email: '',
  password: ''
});

async function handleLogin() {
  loading.value = true;
  try {
    // API Route: /ascotinventory/api/v1/auth/login
    const response = await api.post('/auth/login', loginForm.value);

    // Check if OTP verification is required (first login)
    if (response.data.requires_otp) {
      otpUserId.value = response.data.user_id;
      otpEmail.value = response.data.email;
      showOtpDialog.value = true;

      $q.notify({
        type: 'info',
        message: response.data.message || 'OTP sent to your email',
        icon: 'mail',
        timeout: 5000
      });

      return;
    }

    // Normal login - store session data
    userStore.setLogin(response.data);

    $q.notify({ type: 'positive', message: 'Login successful!' });
    if (userStore.details?.role === 'SPMU_Head') {
      router.push('/spmu/head-dashboard');
    } else {
      router.push('/dashboard');
    }

  } catch (error) {
    // Check if the error has a response object to display the API message
    const message = error.response?.data?.message || 'Login failed. Check your email and password.';
    console.error('Login Error:', error.response || error);
    $q.notify({
      type: 'negative',
      message: message,
    });
  } finally {
    loading.value = false;
  }
}

function handleOtpVerified(data) {
  // OTP verified successfully, store session and redirect
  userStore.setLogin(data);

  $q.notify({
    type: 'positive',
    message: 'Welcome! Your email has been verified.',
    icon: 'check_circle'
  });

  if (userStore.details?.role === 'SPMU_Head') {
    router.push('/spmu/head-dashboard');
  } else {
    router.push('/dashboard');
  }
}

function handleOtpCancel() {
  // User cancelled OTP verification
  loginForm.value.password = '';
  $q.notify({
    type: 'info',
    message: 'Email verification cancelled. Please login again when ready.'
  });
}
</script>
