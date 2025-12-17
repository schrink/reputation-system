<script setup>
import {reactive, computed, ref, onMounted, watch} from 'vue'
import {router, usePage} from '@inertiajs/vue3'

import {Notyf} from 'notyf';
import 'notyf/notyf.min.css'; // for React, Vue and Svelte

// Create an instance of Notyf
const notyf = new Notyf({
    duration: 3000,
    position: {
        x: 'center',
        y: 'top',
    },
    dismissible: true
});

// Display an error notification

const page = usePage()

// Form for sending funds to an address
const sendForm = reactive({
    address: ''
})

// Form for delegating to a pool
const delegateForm = reactive({
    pool_id: '',
    delegation_amount: ''
})

const {props} = usePage()
const isUser = computed(() => props.auth.user !== null ? true : false);
const showModal = ref(false)
const modalTitle = ref('')
const modalContent = ref('')


async function submitSendForm() {
    await router.post('/faucet', {address: sendForm.address})
    sendForm.address = '' // Clear the form
}

async function submitDelegateForm() {
    await router.post('/delegate', delegateForm)
    delegateForm.pool_id = '' // Clear the form
    delegateForm.delegation_amount = '' // Clear the form
}


watch(() => page.props.flash, (newFlash) => {
    if (newFlash.status) {
        notyf.success(newFlash.status);
    }
    if (newFlash.error) {
        notyf.error(newFlash.error);
    }
}, { deep: true });

onMounted(() => {
    if (props.flash.status) {
        notyf.success(props.flash.status);
    }
    if (props.flash.error) {
        notyf.error(props.flash.error);
    }
});

</script>

<template>

    <!-- Modal -->


    <div class="max-w-4xl mx-auto flex md:space-x-8 mt-8 justify-center flex-col md:flex-row " :class="(isUser) ? 'md:justify-start md:items-start' : 'md:justify-center md:items-center'">
        <!-- Send Funds Form -->
        <div class="bg-gray-800 text-white p-6 rounded-lg form-background form-border shadow-md w-[90%] m-auto md:m-0 md:w-1/2">
            <h2 class="text-xl font-semibold mb-4 text-primary">Send Funds</h2>
            <form @submit.prevent="submitSendForm">
                <div class="mb-4">
                    <label for="address" class="block text-sm font-medium">Address:</label>
                    <input id="address" v-model="sendForm.address" placeholder="Prime/Vector/Nexus testnet address (addr_test...)"
                           autocomplete="off"
                           class="mt-1 p-2 block w-full bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"/>
                </div>
                <p class="text-left text-xs text-gray-400 mt-3">
                    This faucet is provided solely for development and testing purposes on a testnet. Tokens issued have no real-world value, are not transferable to any mainnet or production environment, and must not be used for commercial or financial purposes. Testnet tokens may be modified, reset, or removed at any time without notice. No rights, value, or guarantees are associated with their use.
                </p>
                <div class="flex justify-center items-center mt-6">
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-blue-700 text-white font-medium rounded-md shadow-sm">
                        Send
                    </button>
                </div>
            </form>
        </div>

        <!-- Delegate to Pool Form -->
        <div class="mt-16 md:mt-0 bg-gray-800 text-white p-6 rounded-lg form-background form-border shadow-md  w-[90%] m-auto md:w-1/2" v-if="isUser">
            <h2 class="text-xl font-semibold mb-4 text-primary">Delegate to Pool</h2>

            <form @submit.prevent="submitDelegateForm">
                <div class="mb-4">

                    <label for="pool_id" class="block text-sm font-medium">Pool ID:</label>
                    <small class="text-tertiary">Enter actual stake pool id, not alias/ticker)</small>
                    <input id="pool_id" v-model="delegateForm.pool_id" placeholder="Enter pool ID" autocomplete="off"
                           :disabled="!isUser"
                           class="mt-1 p-2 block w-full bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"/>
                </div>
                <div class="mb-4">
                    <label for="delegation_amount" class="block text-sm font-medium">Delegation Amount:</label>
                    <select id="delegation_amount" v-model="delegateForm.delegation_amount" :disabled="!isUser"
                            class="mt-1 p-2 block w-full bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="2000000">Saturated (2 mil)</option>
                        <option value="1000000">Half Saturated (1 mil)</option>
                        <option value="200000" selected>Minimal (200k)</option>
                    </select>
                </div>
                <div class="flex justify-center items-center mt-6">
                    <button type="submit"
                            class="px-4 py-2 bg-primary hover:bg-blue-700 text-white font-medium rounded-md shadow-sm">
                        Delegate
                    </button>
                </div>
            </form>
        </div>
    </div>

</template>
