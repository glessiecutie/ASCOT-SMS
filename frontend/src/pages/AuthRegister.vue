<template>
  <q-layout view="lHh Lpr lFf" class="bg-grey-3">
    <q-page-container>
      <q-page class="row justify-center items-center">
        <q-card class="register-card shadow-10 q-pa-lg" style="max-width: 500px;">
          <q-card-section class="text-center">
            <q-avatar size="70px" class="q-mb-md">
              <img src="/images/ASCT_logo.png" alt="ASCOT Logo" />
            </q-avatar>
            <div class="text-h5 text-primary text-weight-bold">Create Account</div>
            <div class="text-subtitle2 text-grey-7">ASCOT Inventory Management System</div>
          </q-card-section>

          <q-form @submit="handleRegister" class="q-gutter-md">
            <q-input
              v-model="registerForm.full_name"
              filled
              label="Full Name *"
              lazy-rules
              :rules="[val => val && val.length > 0 || 'Please enter your full name']"
            >
              <template v-slot:prepend><q-icon name="person" /></template>
            </q-input>

            <q-input
              v-model="registerForm.email"
              filled
              type="email"
              label="Email Address *"
              lazy-rules
              :rules="[
                val => val && val.length > 0 || 'Please enter your email',
                val => /.+@.+\..+/.test(val) || 'Please enter a valid email address'
              ]"
            >
              <template v-slot:prepend><q-icon name="email" /></template>
            </q-input>

            <q-input
              v-model="registerForm.password"
              filled
              :type="showPassword ? 'text' : 'password'"
              label="Password *"
              lazy-rules
              :rules="[
                val => val && val.length >= 6 || 'Password must be at least 6 characters',
                val => /^(?=.*[a-zA-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/.test(val) || 'Password must be alphanumeric and contain at least one special character.'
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
          <div class="q-mb-md q-mt-xs q-ml-sm">
            <ul class="text-caption text-grey-7 q-pl-md" style="margin:0;">
              <li>Password must be at least 6 characters</li>
              <li>Password must be alphanumeric</li>
              <li>Password must contain at least one special character</li>
            </ul>
          </div>

            <q-input
              v-model="registerForm.confirm_password"
              filled
              :type="showConfirmPassword ? 'text' : 'password'"
              label="Confirm Password *"
              lazy-rules
              :rules="[
                val => val && val.length > 0 || 'Please confirm your password',
                val => val === registerForm.password || 'Passwords do not match'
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
              <q-icon name="info" size="xs" /> You will receive an OTP via email on your first login for verification.
            </div>

            <q-card-actions align="center" class="q-pt-md">
              <q-btn
                label="Create Account"
                type="submit"
                color="primary"
                class="full-width register-btn"
                :loading="loading"
                size="lg"
              />
            </q-card-actions>

            <q-card-section class="text-center q-pt-none">
              <div class="text-body2">
                Already have an account?
                <router-link to="/login" class="text-primary text-weight-bold">
                  Login here
                </router-link>
              </div>
            </q-card-section>
          </q-form>
        </q-card>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<style scoped>
.register-card {
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 2px 12px 0 rgba(33, 150, 243, 0.10);
  min-width: 320px;
  margin-top: 32px;
}

.register-btn {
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
import { useQuasar } from 'quasar';

const router = useRouter();
const $q = useQuasar();

const loading = ref(false);
const showPassword = ref(false);
const showConfirmPassword = ref(false);

const registerForm = ref({
  full_name: '',
  email: '',
  password: '',
  confirm_password: ''
});

async function handleRegister() {
  loading.value = true;
  try {
    const payload = {
      full_name: registerForm.value.full_name,
      email: registerForm.value.email,
      password: registerForm.value.password
    };

    await api.post('/auth/register', payload);

    $q.notify({
      type: 'positive',
      message: 'Registration successful! Please login to verify your email.',
      timeout: 5000
    });

    // Redirect to login page after 2 seconds
    setTimeout(() => {
      router.push('/login');
    }, 2000);

  } catch (error) {
    const message = error.response?.data?.message || 'Registration failed. Please try again.';
    console.error('Registration Error:', error.response || error);
    $q.notify({
      type: 'negative',
      message: message,
      timeout: 5000
    });
  } finally {
    loading.value = false;
  }
}
</script>
