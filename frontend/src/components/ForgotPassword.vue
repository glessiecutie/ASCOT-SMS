<template>
  <q-dialog v-model="show" persistent>
    <q-card style="min-width: 400px;">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">Forgot Password</div>
        <q-space />
        <q-btn icon="close" flat round dense @click="handleCancel" v-if="!loading" />
      </q-card-section>

      <q-card-section class="text-center q-pt-md">
        <q-avatar size="80px" color="orange" text-color="white" class="q-mb-md">
          <q-icon name="lock_reset" size="50px" />
        </q-avatar>

        <div class="text-body1 q-mb-sm">
          Enter your email address
        </div>
        <div class="text-caption text-grey-7 q-mb-lg">
          We'll send you a link to reset your password
        </div>

        <q-input
          v-model="email"
          filled
          type="email"
          label="Email Address"
          :rules="[
            val => val && val.length > 0 || 'Please enter your email',
            val => /.+@.+\..+/.test(val) || 'Please enter a valid email'
          ]"
          :disable="loading"
        >
          <template v-slot:prepend>
            <q-icon name="email" />
          </template>
        </q-input>
      </q-card-section>

      <q-card-actions align="center" class="q-px-lg q-pb-lg">
        <q-btn
          label="Send Reset Link"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
          @click="handleSubmit"
          :disable="!email"
        />
      </q-card-actions>

      <q-card-section class="text-center q-pt-none">
        <div class="text-body2">
          Remember your password?
          <a href="#" @click.prevent="handleCancel" class="text-primary text-weight-bold">
            Back to Login
          </a>
        </div>
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { ref, computed } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const props = defineProps({
  modelValue: {
    type: Boolean,
    required: true
  }
});

const emit = defineEmits(['update:modelValue', 'success']);

const $q = useQuasar();

const show = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
});

const email = ref('');
const loading = ref(false);

async function handleSubmit() {
  loading.value = true;
  try {
    await api.post('/auth/forgot-password', { email: email.value });

    $q.notify({
      type: 'positive',
      message: 'If the email exists, a password reset link has been sent.',
      timeout: 5000,
      icon: 'check_circle'
    });

    emit('success');
    email.value = '';
    show.value = false;

  } catch (error) {
    const message = error.response?.data?.message || 'Failed to process request. Please try again.';
    $q.notify({
      type: 'negative',
      message: message
    });
  } finally {
    loading.value = false;
  }
}

function handleCancel() {
  email.value = '';
  show.value = false;
}
</script>
