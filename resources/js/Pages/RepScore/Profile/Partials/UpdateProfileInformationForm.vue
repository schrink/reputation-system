<script setup>
// import { ref } from 'vue';
import {useForm} from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Pages/RepScore/Profile/Partials/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
// import SecondaryButton from '@/Components/SecondaryButton.vue';
import RepTextInput from '@/Components/RepTextInput.vue';
import CheckboxInput from '@/Components/CheckboxInput.vue';
import Toggle from '@vueform/toggle'
import Multiselect from '@vueform/multiselect'
import RepButton from "@/Components/RepButton.vue";
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";

const props = defineProps({
    user: Object,
    reputationScoreCategory: Object,
});

const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    country: props.user.country,
    show_on_profile_name: Boolean(props.user.show_on_profile_name),
    show_on_profile_email: Boolean(props.user.show_on_profile_email),
    show_on_profile_country: Boolean(props.user.show_on_profile_country),
});

const options = [
    {value: 'AF', label: 'Afghanistan'},
    {value: 'AX', label: 'Åland Islands'},
    {value: 'AL', label: 'Albania'},
    {value: 'DZ', label: 'Algeria'},
    {value: 'AS', label: 'American Samoa'},
    {value: 'AD', label: 'Andorra'},
    {value: 'AO', label: 'Angola'},
    {value: 'AI', label: 'Anguilla'},
    {value: 'AQ', label: 'Antarctica'},
    {value: 'AG', label: 'Antigua and Barbuda'},
    {value: 'AR', label: 'Argentina'},
    {value: 'AM', label: 'Armenia'},
    {value: 'AW', label: 'Aruba'},
    {value: 'AU', label: 'Australia'},
    {value: 'AT', label: 'Austria'},
    {value: 'AZ', label: 'Azerbaijan'},
    {value: 'BS', label: 'Bahamas'},
    {value: 'BH', label: 'Bahrain'},
    {value: 'BD', label: 'Bangladesh'},
    {value: 'BB', label: 'Barbados'},
    {value: 'BY', label: 'Belarus'},
    {value: 'BE', label: 'Belgium'},
    {value: 'BZ', label: 'Belize'},
    {value: 'BJ', label: 'Benin'},
    {value: 'BM', label: 'Bermuda'},
    {value: 'BT', label: 'Bhutan'},
    {value: 'BO', label: 'Bolivia'},
    {value: 'BA', label: 'Bosnia and Herzegovina'},
    {value: 'BW', label: 'Botswana'},
    {value: 'BV', label: 'Bouvet Island'},
    {value: 'BR', label: 'Brazil'},
    {value: 'IO', label: 'British Indian Ocean Territory'},
    {value: 'BN', label: 'Brunei Darussalam'}
];

const updateProfileInformation = () => {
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
            <p class="mb-4">Update your account's profile information and email address.</p>

            <p>Please note that your information will only be visible if you select the 'Show on Profile' option.</p>

        </template>

        <template #form>
            <!-- Name -->
            <div class="col-span-6">
                <InputLabel for="name" value="Name"/>
                <div class="flex items-center">
                    <RepTextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-2/3"
                        autocomplete="name"
                    />
                    <div class="w-1/3 justify-center flex">
                        <Toggle v-model="form.show_on_profile_name"
                                :style="{
                                  backgroundColor: form.show_on_profile_name ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_name ? props.reputationScoreCategory?.color : '#5F6368'
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none ',
                          toggle: 'flex w-12 h-5 rounded-full relative cursor-pointer transition items-center box-content border-2 text-xs leading-none',
                          toggleOn: `justify-start text-white border-transparent`,
                          toggleOff: 'bg-[#5F6368] border-[#5F6368] justify-end text-gray-700',
                          toggleOnDisabled: 'bg-gray-300 border-gray-300 justify-start text-gray-400 cursor-not-allowed',
                          toggleOffDisabled: 'bg-gray-200 border-gray-200 justify-end text-gray-400 cursor-not-allowed',
                          handle: 'inline-block bg-white w-5 h-5 top-0 rounded-full absolute transition-all',
                          handleOn: 'left-full transform -translate-x-full',
                          handleOff: 'left-0',
                          handleOnDisabled: 'bg-gray-100 left-full transform -translate-x-full',
                          handleOffDisabled: 'bg-gray-100 left-0',
                          label: 'text-center w-8 border-box whitespace-nowrap select-none',
                        }"/>

                        <label for="show_on_profile" class="ml-2 text-sm mt-0.5">Show on Profile</label>
                    </div>
                </div>
                <InputError :message="form.errors.name" class="mt-2"/>
            </div>


            <!-- Email -->
            <div class="col-span-6">
                <InputLabel for="email" value="Email"/>
                <div class="flex items-center">
                    <RepTextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block w-2/3"
                        autocomplete="username"
                    />
                    <div class="w-1/3 justify-center flex">
                        <Toggle v-model="form.show_on_profile_email"
                                :style="{
                                  backgroundColor: form.show_on_profile_email ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_email ? props.reputationScoreCategory?.color : '#5F6368'
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none ',
                          toggle: 'flex w-12 h-5 rounded-full relative cursor-pointer transition items-center box-content border-2 text-xs leading-none',
                          toggleOn: `justify-start text-white border-transparent`,
                          toggleOff: 'bg-[#5F6368] border-[#5F6368] justify-end text-gray-700',
                          toggleOnDisabled: 'bg-gray-300 border-gray-300 justify-start text-gray-400 cursor-not-allowed',
                          toggleOffDisabled: 'bg-gray-200 border-gray-200 justify-end text-gray-400 cursor-not-allowed',
                          handle: 'inline-block bg-white w-5 h-5 top-0 rounded-full absolute transition-all',
                          handleOn: 'left-full transform -translate-x-full',
                          handleOff: 'left-0',
                          handleOnDisabled: 'bg-gray-100 left-full transform -translate-x-full',
                          handleOffDisabled: 'bg-gray-100 left-0',
                          label: 'text-center w-8 border-box whitespace-nowrap select-none',
                        }"/>
                        <label for="show_on_profile_email" class="ml-2 text-sm mt-0.5">Show on Profile</label>
                    </div>
                </div>
                <InputError :message="form.errors.email" class="mt-2"/>
            </div>

            <!-- Country -->
            <div class="col-span-6">
                <InputLabel for="country" value="Country"/>
                <div class="flex items-center">
                    <Multiselect
                        v-model="form.country"
                        :options="options"
                        :style="{width: '66.66%'}"
                        class="w-1/3 text-black"
                        placeholder="Select a country"
                        :searchable="true"
                        :classes="{optionSelected: 'text-white bg-gray-500', optionSelectedPointed: 'text-white bg-gray-500 opacity-90'}"
                    />
                    <div class="w-1/3 justify-center flex">
                        <Toggle v-model="form.show_on_profile_country"
                                :style="{
                                  backgroundColor: form.show_on_profile_country ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_country ? props.reputationScoreCategory?.color : '#5F6368'
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none ',
                          toggle: 'flex w-12 h-5 rounded-full relative cursor-pointer transition items-center box-content border-2 text-xs leading-none',
                          toggleOn: `justify-start text-white border-transparent`,
                          toggleOff: 'bg-[#5F6368] border-[#5F6368] justify-end text-gray-700',
                          toggleOnDisabled: 'bg-gray-300 border-gray-300 justify-start text-gray-400 cursor-not-allowed',
                          toggleOffDisabled: 'bg-gray-200 border-gray-200 justify-end text-gray-400 cursor-not-allowed',
                          handle: 'inline-block bg-white w-5 h-5 top-0 rounded-full absolute transition-all',
                          handleOn: 'left-full transform -translate-x-full',
                          handleOff: 'left-0',
                          handleOnDisabled: 'bg-gray-100 left-full transform -translate-x-full',
                          handleOffDisabled: 'bg-gray-100 left-0',
                          label: 'text-center w-8 border-box whitespace-nowrap select-none',
                        }"/>
                        <label for="show_on_profile_country" class="ml-2 text-sm mt-0.5">Show on Profile</label>
                    </div>
                </div>
                <InputError :message="form.errors.country" class="mt-2"/>
            </div>


        </template>

        <template #actions>
            <div class="mr-5 mb-4">
                <ActionMessage :on="form.recentlySuccessful" class="me-3">
                    Saved.
                </ActionMessage>

                <RepPrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing"
                                  :color="props.reputationScoreCategory?.color">
                    Save Changes
                </RepPrimaryButton>
            </div>
        </template>
    </FormSection>
</template>

<style>
@import '@vueform/multiselect/themes/tailwind.css';

</style>

