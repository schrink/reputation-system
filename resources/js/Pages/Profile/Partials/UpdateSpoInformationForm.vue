<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    _method: 'PUT',
    testnet_ticker: props.user.testnet_ticker,
});

const updateStakePoolInformation = () => {
    form.post(route('user.testnet-ticker.update'), {
        errorBag: 'updateStakePoolInformation',
        preserveScroll: true,
    });
};

</script>

<template>
    <FormSection @submitted="updateStakePoolInformation">
        <template #title>
            Stake Pool information
        </template>

        <template #description>
            If you are a SPO (stake pool operator), please update your stake pool testnet ticker.
            <div>If you are NOT a stake pool operator, you may ignore this field.</div>
        </template>

        <template #form>

            <!-- Name -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="testnet_ticker" value="Testnet Ticker" />
                <TextInput id="testnet_ticker" v-model="form.testnet_ticker" type="text" class="mt-1 block w-full"
                    autocomplete="name" />
                <InputError :message="form.errors.testnet_ticker" class="mt-2" />
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3">
                Saved.
            </ActionMessage>

            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                Save
            </PrimaryButton>
        </template>
    </FormSection>
</template>
