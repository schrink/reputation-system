<script setup>
import {Head, Link, useForm} from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    affiliated_entity: '',
    discord_username: '',
    social_media_handles: '',
    builder: false,
    spo: false,
    developer: false,
    community: false,
    testnet_ticker: '',
    running_project: '',
    mainnet_address: '',
    mainnet_ticker: '',
    terms: false,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register"/>

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo/>
        </template>

        <form @submit.prevent="submit">
            <div class="flex flex-wrap md:flex-nowrap">
                <div class="w-full md:w-1/2 md:pr-2">
                    <div>
                        <InputLabel for="name" value="Name"/>
                        <TextInput
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="mt-1 block w-full"
                            required
                            autofocus
                            autocomplete="name"
                        />
                        <InputError class="mt-2" :message="form.errors.name"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="email" value="Email"/>
                        <TextInput
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="mt-1 block w-full"
                            required
                            autocomplete="username"
                        />
                        <InputError class="mt-2" :message="form.errors.email"/>
                    </div>
                    <div class="mt-4">
                        <InputLabel for="affiliated_entity" value="Affiliated Entity (if applicable)"/>
                        <TextInput
                            id="affiliated_entity"
                            v-model="form.affiliated_entity"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.affiliated_entity"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="password" value="Password"/>
                        <TextInput
                            id="password"
                            v-model="form.password"
                            type="password"
                            class="mt-1 block w-full"
                            required
                            autocomplete="new-password"
                        />
                        <InputError class="mt-2" :message="form.errors.password"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="password_confirmation" value="Confirm Password"/>
                        <TextInput
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            class="mt-1 block w-full"
                            required
                            autocomplete="new-password"
                        />
                        <InputError class="mt-2" :message="form.errors.password_confirmation"/>
                    </div>
                </div>
                <div class="w-full md:w-1/2 md:pl-2">

                    <div class="">
                        <InputLabel for="discord_username" value="Discord Username (recommended)"/>
                        <TextInput
                            id="discord_username"
                            v-model="form.discord_username"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.discord_username"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="social_media_handles"
                                    value="Other Social Media Handles (optional)"/>
                        <TextInput
                            id="social_media_handles"
                            v-model="form.social_media_handles"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.social_media_handles"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel value="Your role"/>
                        <div class="flex flex-wrap gap-4">
                            <div>
                                <Checkbox id="builder" v-model="form.builder"/>
                                <InputLabel for="builder" class="ml-2" value="Builder"/>
                            </div>
                            <div>
                                <Checkbox id="spo" v-model="form.spo"/>
                                <InputLabel for="spo" class="ml-2" value="SPO"/>
                            </div>
                            <div>
                                <Checkbox id="developer" v-model="form.developer"/>
                                <InputLabel for="developer" class="ml-2" value="Developer"/>
                            </div>
                            <div>
                                <Checkbox id="community" v-model="form.community"/>
                                <InputLabel for="community" class="ml-2" value="Community"/>
                            </div>
                        </div>
                    </div>

                    <!-- conditionaly show if user selects SPO role -->
                    <div v-if="form.spo" class="mt-4">
                        <InputLabel for="testnet_ticker" value="Testnet Ticker"/>
                        <TextInput
                            id="testnet_ticker"
                            v-model="form.testnet_ticker"
                            type="text"
                            required
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.testnet_ticker"/>
                    </div>

                    <!-- conditionaly show if user selects SPO role -->
                    <div v-if="form.spo" class="mt-4">
                        <InputLabel for="mainnet_address" value="Mainnet Address"/>
                        <TextInput
                            id="mainnet_address"
                            v-model="form.mainnet_address"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.mainnet_address"/>
                    </div>

                    <div v-if="form.spo" class="mt-4">
                        <InputLabel for="mainnet_ticker" value="Mainnet Ticker"/>
                        <TextInput
                            id="mainnet_ticker"
                            v-model="form.mainnet_ticker"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.mainnet_ticker"/>
                    </div>

                    <div class="mt-4">
                        <InputLabel for="running_project" value="Do you have any running project?"/>
                        <TextInput
                            id="running_project"
                            v-model="form.running_project"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="form.errors.running_project"/>
                    </div>
                </div>
            </div>
            <div class=" items-center justify-end mt-4 w-full">
                <div v-if="$page.props.jetstream.hasTermsAndPrivacyPolicyFeature" class="mt-4">
                    <InputLabel for="terms">
                        <div class="flex items-center">
                            <Checkbox id="terms" v-model:checked="form.terms" name="terms" required/>

                            <div class="ml-2">
                                I agree to the
                                <a target="_blank" :href="route('terms.show')"
                                   class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                                    Terms of Service
                                </a>
                                and
                                <a target="_blank" :href="route('policy.show')"
                                   class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                                    Privacy Policy
                                </a>
                            </div>
                        </div>
                        <InputError class="mt-2" :message="form.errors.terms"/>
                    </InputLabel>
                </div>

                <div class="flex items-center justify-end mt-4">
                    <Link :href="route('login')"
                          class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                        Already registered?
                    </Link>

                    <PrimaryButton class="ml-4" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Register
                    </PrimaryButton>
                </div>
            </div>
        </form>
    </AuthenticationCard>
</template>
