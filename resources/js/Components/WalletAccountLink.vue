<script setup>
import {ref, watch} from 'vue';
import {useAccount} from '@/Composables/useAccount';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";

const emit = defineEmits(['account-linked']);
const props = defineProps({
    walletAddress: {
        required: true,
    },
});

const {
    checkAccountExists,
    linkAccount,
    createAccount,
    errorMessage,
} = useAccount();

// States
const walletConnected = ref(false);
const accountExists = ref(false);
const registrationAllowed = ref(false);
const showAccountLinkForm = ref(false);
const creatingNewAccount = ref(false);
const email = ref('');
const password = ref('');

// Watch for changes in walletAddress
watch(
    () => props.walletAddress,
    (newAddress) => {
        walletConnected.value = newAddress !== null;
        if (walletConnected.value) {
            // Check if the wallet is already associated with an account
            checkAccountExists(newAddress).then((resp) => {
                accountExists.value = resp.exists;
                registrationAllowed.value = resp.registrationAllowed;
                if (!resp.exists) {
                    // Prompt user to either link an existing account or create a new one
                    showAccountLinkForm.value = false;
                    creatingNewAccount.value = false;
                } else {
                    // If account exists, proceed to role selection
                    proceedToRoleSelection();
                }
            });
        }
    },
    {immediate: true}
);

// Methods
const proceedToRoleSelection = () => {
    emit('account-linked');
};

const linkDeveloperAccount = async () => {
    try {
        const success = await linkAccount({
            email: email.value,
            password: password.value,
            walletAddress: props.walletAddress,
        });
        if (success) {
            proceedToRoleSelection();
        } else {
            errorMessage.value = 'Failed to link account.';
        }
    } catch (error) {
        console.error('Error linking account:', error);
        errorMessage.value = error.message;
    }
};

const proceedToCreateNewAccount = () => {
    creatingNewAccount.value = true;
    showAccountLinkForm.value = false;
};

const createNewAccount = async () => {
    try {
        const success = await createAccount({
            walletAddress: props.walletAddress,
        });
        if (success) {
            proceedToRoleSelection();
        } else {
            errorMessage.value = 'Failed to create account.';
        }
    } catch (error) {
        console.error('Error creating account:', error);
        errorMessage.value = error.message;
    }
};

const goBackHome = () => {
    emit('account-linked');
    window.location.href = '/';
};
</script>

<template>
    <div>
        <!-- Step to confirm existing developer account -->
        <div
            v-if="
        walletConnected &&
        !accountExists &&
        !showAccountLinkForm &&
        !creatingNewAccount &&
        registrationAllowed
      "
        >
            <!-- Title -->
            <h2 class="text-2xl font-semibold mb-4 ">Choose Account Type</h2>

            <p class="text-sm text-gray-300 mb-6 leading-relaxed">
                Choose how to set up your account. You can either:
            </p>
            <ul class="list-disc list-inside text-gray-300 text-sm mb-6">
                <li>
                    <strong>Create a new account</strong> You will be able to, using only your wallet, get easy access
                    to Apex Fusion RepSystem.
                </li>
                <li>
                    <strong>Link an existing account</strong> If you already have account at our Developer Portal
                    (developers.apexfusion.org), you may want to link it. That way you will have access to the
                    RepSystem, but also
                    Developer Portal, AppStore, Service Store and other services, all by using the same account. You’ll
                    be able to log in through your wallet or by
                    using your email and password.
                </li>
            </ul>
            <p class="text-sm text-gray-300 mb-6 leading-relaxed">
                Select the option that best suits your needs and begin your adventure with the Apex Fusion ecosystem.
            </p>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row justify-center space-y-3 sm:space-y-0 sm:space-x-4">
                <!-- Button to create a new account -->

                <RepPrimaryButton
                    @click="showAccountLinkForm = true"
                    color="#ff3d00"
                    class="bg-rep_primary hover:bg-opacity-80 justify-center sm:justify-[unset]"
                >
                    Link Existing Account

                </RepPrimaryButton>

                <!-- Button to link existing account -->
                <RepPrimaryButton
                    @click="proceedToCreateNewAccount"
                    color="#F5841F"
                    class="bg-rep_primary_accent hover:bg-opacity-80 justify-center sm:justify-[unset]"
                >
                    Create New Account
                </RepPrimaryButton>
            </div>

        </div>
        <!-- Form to link existing developer account -->
        <div v-if="showAccountLinkForm">
            <h3 class="text-xl mb-6">Link Your Existing Developer Account</h3>
            <form @submit.prevent="linkDeveloperAccount" class="space-y-2">
                <div>
                    <label class="block font-medium text-sm mb-1" for="email">Email:</label>
                    <input
                        class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                        type="email" v-model="email" required/>
                </div>
                <div class="pb-6">
                    <label class="block font-medium text-sm mb-1" for="password">Password:</label>
                    <input
                        class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                        type="password" v-model="password" required/>
                </div>
                <div class="flex flex-col sm:flex-row justify-between space-y-3 sm:space-y-0 sm:space-x-4">
                    <RepPrimaryButton type="submit">Link Account</RepPrimaryButton>
                    <RepPrimaryButton color="transparent" @click="proceedToCreateNewAccount" type="button">
                        Create New Account Instead
                    </RepPrimaryButton>
                </div>
            </form>
            <div v-if="errorMessage">
                <p>{{ errorMessage }}</p>
            </div>
        </div>

        <!-- Create new account if user chooses not to link -->
        <div v-if="creatingNewAccount" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4 ">Create a New Account</h2>
            <p class="pb-6">
                Your current wallet will be used to create a new account. Proceed to set
                up your profile and select your preferred role. If you loose the access to your wallet, you will loose
                ability to access your account (and we can't help you with that).
            </p>
            <div class="flex justify-end">
                <RepPrimaryButton @click="createNewAccount">Proceed</RepPrimaryButton>
            </div>
            <div v-if="errorMessage">
                <p>{{ errorMessage }}</p>
            </div>
        </div>

        <div v-if="!registrationAllowed" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4 ">Beta registration is full. Try again in few days.</h2>
            <p>
                Our beta is now temporary closed for new registrations as we are unrolling it in waves. But the excitement is just beginning! We're going to open the floodgate again, and new registrations will open very soon.
            </p>

            <p>Follow Apex Fusion channels to stay in the loop and check again!</p>
            <div class="flex justify-end">
                <RepPrimaryButton @click="goBackHome">Go Home</RepPrimaryButton>
            </div>
            <div v-if="errorMessage">
                <p>{{ errorMessage }}</p>
            </div>
        </div>
    </div>
</template>
