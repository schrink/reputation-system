<script setup>
// import { ref } from 'vue';
import {useForm} from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
// import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import CheckboxInput from '@/Components/CheckboxInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    builder: Boolean(props.user.profile?.builder),
    spo: Boolean(props.user.profile?.spo),
    developer: Boolean(props.user.profile?.developer),
    community: Boolean(props.user.profile?.community),
    testnet_ticker: props.user.profile?.testnet_ticker,
    mainnet_address: props.user.profile?.mainnet_address,
    mainnet_ticker: props.user.profile?.mainnet_ticker
});

const updateProfileInformation = () => {
    if (!form.spo) form.testnet_ticker = '' // to visually match what is submitted in the database for testnet_ticker when spo is deselected

    form.put(route('user-profile-information.update'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
    });
};
</script>

<template>
    <FormSection @submitted="updateProfileInformation">
        <template #title>
            Profile Information
        </template>

        <template #description>
            Update your account's profile information and email address.
        </template>

        <template #form>
            <!-- Name -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="name" value="Name"/>
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocomplete="name"
                />
                <InputError :message="form.errors.name" class="mt-2"/>
            </div>

            <!-- Email -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="email" value="Email"/>
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autocomplete="username"
                />
                <InputError :message="form.errors.email" class="mt-2"/>
            </div>

            <!-- Roles (builder, spo, developer, and community) -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel value="Your roles"/>
                <div class="mt-3">
                    <div class="mt-2.5 flex items-center">
                        <CheckboxInput id="builder" v-model="form.builder"/>
                        <InputLabel for="builder" value="Builder" :inline="true" class="ml-2 hover:cursor-pointer"/>
                    </div>

                    <div class="mt-2.5 flex items-center">
                        <CheckboxInput id="spo" v-model="form.spo"/>
                        <InputLabel for="spo" value="SPO" :inline="true" class="ml-2 hover:cursor-pointer"/>
                    </div>

                    <div class="mt-2.5 flex items-center">
                        <CheckboxInput id="developer" v-model="form.developer"/>
                        <InputLabel for="developer" value="Developer" :inline="true" class="ml-2 hover:cursor-pointer"/>
                    </div>

                    <div class="mt-2.5 flex items-center">
                        <CheckboxInput id="community" v-model="form.community"/>
                        <InputLabel for="community" value="Community" :inline="true" class="ml-2 hover:cursor-pointer"/>
                    </div>
                </div>


                <!-- <InputError :message="form.errors.role" class="mt-2" /> -->
            </div>
            <!-- testnet ticker -->
            <div v-if="form.spo" class="col-span-6 sm:col-span-4">
                <InputLabel for="testnet_ticker" value="Testnet Ticker"/>
                <TextInput id="testnet_ticker" v-model="form.testnet_ticker" type="text" required
                           class="mt-1 block w-full"/>
                <InputError :message="form.errors.testnet_ticker" class="mt-2"/>
            </div>

            <div v-if="form.spo" class="col-span-6 sm:col-span-4">
                <InputLabel for="mainnet_address" value="Mainnet Address"/>
                <TextInput id="mainnet_address" v-model="form.mainnet_address" type="text"
                           class="mt-1 block w-full"/>
                <InputError :message="form.errors.mainnet_address" class="mt-2"/>
            </div>

            <div v-if="form.spo" class="col-span-6 sm:col-span-4">
                <InputLabel for="mainnet_ticker" value="Mainnet Ticker"/>
                <TextInput id="mainnet_ticker" v-model="form.mainnet_ticker" type="text"
                           class="mt-1 block w-full"/>
                <InputError :message="form.errors.mainnet_ticker" class="mt-2"/>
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
