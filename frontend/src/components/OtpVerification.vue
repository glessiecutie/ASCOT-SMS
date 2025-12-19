<template>
  <q-dialog v-model="show" persistent>
    <q-card style="min-width: 400px;">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-h6">Email Verification</div>
        <q-space />
        <q-btn icon="close" flat round dense @click="handleCancel" v-if="!verifying" />
      </q-card-section>

      <q-card-section class="text-center q-pt-md">
        <q-avatar size="80px" color="primary" text-color="white" class="q-mb-md">
          <q-icon name="mail" size="50px" />
        </q-avatar>

        <div class="text-body1 q-mb-sm">
          We've sent a 6-digit verification code to
        </div>
        <div class="text-weight-bold text-primary q-mb-md">{{ email }}</div>

        <div class="text-caption text-grey-7 q-mb-lg">
          Please enter the code below to verify your account
        </div>

        <!-- OTP Input -->
        <div class="row justify-center q-mb-md">
          <q-input
            v-for="(digit, index) in otpDigits"
            :key="index"
            v-model="otpDigits[index]"
            :ref="el => otpInputs[index] = el"
            filled
            dense
            maxlength="1"
            class="otp-input q-mx-xs"
            input-style="text-align: center; font-size: 24px; font-weight: bold;"
            @keyup="handleKeyUp(index, $event)"
            @paste="handlePaste($event)"
            :disable="verifying"
          />
        </div>

        <!-- Countdown Timer -->
        <div v-if="countdown > 0" class="text-caption text-grey-7 q-mb-md">
          <q-icon name="timer" size="xs" /> Code expires in {{ formattedCountdown }}
        </div>
        <div v-else class="text-caption text-negative q-mb-md">
          <q-icon name="warning" size="xs" /> Code has expired
        </div>

        <!-- Resend OTP -->
        <div class="q-mb-md">
          <span class="text-body2">Didn't receive the code? </span>
          <q-btn
            flat
            dense
            color="primary"
            label="Resend OTP"
            :disable="resendDisabled || verifying"
            @click="handleResendOTP"
            :loading="resending"
          />
          <div v-if="resendCountdown > 0" class="text-caption text-grey-6">
            Resend available in {{ resendCountdown }}s
          </div>
        </div>
      </q-card-section>

      <q-card-actions align="center" class="q-px-lg q-pb-lg">
        <q-btn
          label="Verify"
          color="primary"
          class="full-width"
          size="lg"
          :disable="!isOTPComplete"
          :loading="verifying"
          @click="handleVerify"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<style scoped>
.otp-input {
  width: 50px;
}
</style>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { api } from 'boot/axios';
import { useQuasar } from 'quasar';

const props = defineProps({
  modelValue: {
    type: Boolean,
    required: true
  },
  userId: {
    type: Number,
    required: true
  },
  email: {
    type: String,
    required: true
  }
});

const emit = defineEmits(['update:modelValue', 'verified', 'cancel']);

const $q = useQuasar();

const show = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
});

const otpDigits = ref(['', '', '', '', '', '']);
const otpInputs = ref([]);
const verifying = ref(false);
const resending = ref(false);
const countdown = ref(600); // 10 minutes in seconds
const resendCountdown = ref(0);
const resendDisabled = computed(() => resendCountdown.value > 0);

let countdownInterval = null;
let resendInterval = null;

const isOTPComplete = computed(() => {
  return otpDigits.value.every(digit => digit !== '');
});

const formattedCountdown = computed(() => {
  const minutes = Math.floor(countdown.value / 60);
  const seconds = countdown.value % 60;
  return `${minutes}:${seconds.toString().padStart(2, '0')}`;
});

onMounted(() => {
  startCountdown();
  // Auto-focus first input
  setTimeout(() => {
    if (otpInputs.value[0]?.$el) {
      otpInputs.value[0].$el.querySelector('input')?.focus();
    }
  }, 100);
});

onUnmounted(() => {
  clearInterval(countdownInterval);
  clearInterval(resendInterval);
});

function startCountdown() {
  clearInterval(countdownInterval);
  countdown.value = 600; // Reset to 10 minutes

  countdownInterval = setInterval(() => {
    countdown.value--;
    if (countdown.value <= 0) {
      clearInterval(countdownInterval);
    }
  }, 1000);
}

function startResendCountdown() {
  clearInterval(resendInterval);
  resendCountdown.value = 60; // 60 seconds cooldown

  resendInterval = setInterval(() => {
    resendCountdown.value--;
    if (resendCountdown.value <= 0) {
      clearInterval(resendInterval);
    }
  }, 1000);
}

function handleKeyUp(index, event) {
  const value = otpDigits.value[index];

  // Move to next input if digit entered
  if (value && index < 5) {
    otpInputs.value[index + 1]?.$el.querySelector('input')?.focus();
  }

  // Move to previous input on backspace
  if (event.key === 'Backspace' && !value && index > 0) {
    otpInputs.value[index - 1]?.$el.querySelector('input')?.focus();
  }

  // Auto-verify if all digits entered
  if (isOTPComplete.value && index === 5) {
    handleVerify();
  }
}

function handlePaste(event) {
  event.preventDefault();
  const pastedData = event.clipboardData.getData('text').trim();

  // Only accept 6-digit numbers
  if (/^\d{6}$/.test(pastedData)) {
    otpDigits.value = pastedData.split('');
    // Focus last input
    setTimeout(() => {
      otpInputs.value[5]?.$el.querySelector('input')?.focus();
    }, 50);
    // Auto-verify
    handleVerify();
  }
}

async function handleVerify() {
  if (!isOTPComplete.value) return;

  verifying.value = true;
  try {
    const otpCode = otpDigits.value.join('');

    const response = await api.post('/auth/verify-otp', {
      user_id: props.userId,
      otp_code: otpCode
    });

    $q.notify({
      type: 'positive',
      message: 'Email verified successfully!',
      icon: 'check_circle'
    });

    emit('verified', response.data);
    show.value = false;

  } catch (error) {
    const message = error.response?.data?.message || 'Invalid or expired OTP code';
    $q.notify({
      type: 'negative',
      message: message,
      icon: 'error'
    });

    // Clear OTP inputs
    otpDigits.value = ['', '', '', '', '', ''];
    setTimeout(() => {
      otpInputs.value[0]?.$el.querySelector('input')?.focus();
    }, 100);
  } finally {
    verifying.value = false;
  }
}

async function handleResendOTP() {
  resending.value = true;
  try {
    await api.post('/auth/resend-otp', {
      user_id: props.userId
    });

    $q.notify({
      type: 'positive',
      message: 'New OTP sent to your email',
      icon: 'mail'
    });

    // Reset countdown and start cooldown
    startCountdown();
    startResendCountdown();

    // Clear current OTP
    otpDigits.value = ['', '', '', '', '', ''];
    setTimeout(() => {
      otpInputs.value[0]?.$el.querySelector('input')?.focus();
    }, 100);

  } catch (error) {
    const message = error.response?.data?.message || 'Failed to resend OTP';
    $q.notify({
      type: 'negative',
      message: message
    });
  } finally {
    resending.value = false;
  }
}

function handleCancel() {
  emit('cancel');
  show.value = false;
}
</script>
