<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import RepActionSection from '@/Components/RepActionSection.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);
const afnsInput = ref(null);

const form = useForm({
    password: '',
    afns_confirmation: '',
});

const hasPassword = computed(() => {
    // password required only if user has email and password
    const user = usePage().props.auth?.user;
    return !!(user && user.password_set && user.email);
});

const afnsPlaceholder = computed(() => {
    const user = usePage().props.auth?.user;
    return user?.afns || 'your-afns-here';
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    setTimeout(() => {
        if (hasPassword.value && passwordInput.value && passwordInput.value.focus) {
            passwordInput.value.focus();
        } else if (!hasPassword.value && afnsInput.value && afnsInput.value.focus) {
            afnsInput.value.focus();
        }
    }, 250);
};

const deleteUser = () => {
    // Use REP-specific endpoint path (avoid Jetstream's default /user)
    form.delete(route('rep.current-user.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => {
            if (hasPassword.value && passwordInput.value && passwordInput.value.focus) {
                passwordInput.value.focus();
            } else if (!hasPassword.value && afnsInput.value && afnsInput.value.focus) {
                afnsInput.value.focus();
            }
        },
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.reset();
};
</script>

<template>
    <RepActionSection>
        <template #title>
            Delete Account
        </template>

        <template #description>
            Permanently delete your account.
        </template>

        <template #content>
            <div class="max-w-xl text-sm text-gray-600 dark:text-gray-400">
                Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.
            </div>

            <div class="mt-5 w-full">
                <DangerButton class="w-full md:w-auto" @click="confirmUserDeletion">
                    Delete Account
                </DangerButton>
            </div>

            <!-- Delete Account Confirmation Modal -->
            <DialogModal :show="confirmingUserDeletion" @close="closeModal">
                <template #title>
                    Delete Account
                </template>

                <template #content>
                    <div>
                        Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted.
                    </div>

                    <div v-if="hasPassword" class="mt-2">
                        Please enter your password to confirm you would like to permanently delete your account.
                    </div>

                    <div v-if="hasPassword" class="mt-4">
                        <TextInput
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            class="mt-1 block w-full sm:w-3/4"
                            placeholder="Password"
                            autocomplete="current-password"
                            @keyup.enter="deleteUser"
                        />

                        <InputError :message="form.errors.password" class="mt-2" />
                    </div>

                    <div v-else class="mt-4">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Type your AFNS to confirm deletion (e.g., john-unreg)
                        </div>
                        <TextInput
                            ref="afnsInput"
                            v-model="form.afns_confirmation"
                            type="text"
                            class="mt-1 block w-full sm:w-3/4"
                            :placeholder="afnsPlaceholder"
                            @keyup.enter="deleteUser"
                        />
                        <InputError :message="form.errors.afns_confirmation" class="mt-2" />
                    </div>
                </template>

                <template #footer>
                    <SecondaryButton @click="closeModal">
                        Cancel
                    </SecondaryButton>

                    <DangerButton
                        class="ms-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Delete Account
                    </DangerButton>
                </template>
            </DialogModal>
        </template>
    </RepActionSection>
</template>
