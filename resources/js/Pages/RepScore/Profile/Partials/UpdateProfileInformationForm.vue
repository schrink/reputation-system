<script setup>
import { ref, watch } from 'vue';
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
import response from 'http-browserify/lib/response';

const props = defineProps({
    user: Object,
    reputationScoreCategory: Object,
});

const hasChanges = ref(false)

// used once on pageload
const initialLoadedData = {
    name: props.user.name,
    email: props.user.email,
    country: props.user.profile?.country || '',
    show_on_profile_name: Boolean(props.user.profile?.show_on_profile_name),
    show_on_profile_email: Boolean(props.user.profile?.show_on_profile_email),
    show_on_profile_country: Boolean(props.user.profile?.show_on_profile_country),
}

// keeping record of data which has been submitted to the database. Updated after successfull form submission.
const valuesInDatabase = ref({...initialLoadedData})

const form = useForm({
    ...initialLoadedData,
    _method: 'PUT'
});


// watching for changes in form value and valuesInDatabase value
watch([form, valuesInDatabase],()=>{
    console.log('udpated form')
    for (const key in valuesInDatabase.value){
        if(form[key] === valuesInDatabase.value[key]) continue;
        if (form[key] !== valuesInDatabase.value[key]) {
            hasChanges.value = true
            return;
        }
    }
    hasChanges.value = false
})

const options = [
    {value: 'AW', label: 'Aruba'},
    {value: 'AF', label: 'Afghanistan'},
    {value: 'AO', label: 'Angola'},
    {value: 'AI', label: 'Anguilla'},
    {value: 'AX', label: 'Åland Islands'},
    {value: 'AL', label: 'Albania'},
    {value: 'AD', label: 'Andorra'},
    {value: 'AE', label: 'United Arab Emirates'},
    {value: 'AR', label: 'Argentina'},
    {value: 'AM', label: 'Armenia'},
    {value: 'AS', label: 'American Samoa'},
    {value: 'AQ', label: 'Antarctica'},
    {value: 'TF', label: 'French Southern Territories'},
    {value: 'AG', label: 'Antigua and Barbuda'},
    {value: 'AU', label: 'Australia'},
    {value: 'AT', label: 'Austria'},
    {value: 'AZ', label: 'Azerbaijan'},
    {value: 'BI', label: 'Burundi'},
    {value: 'BE', label: 'Belgium'},
    {value: 'BJ', label: 'Benin'},
    {value: 'BQ', label: 'Bonaire, Sint Eustatius and Saba'},
    {value: 'BF', label: 'Burkina Faso'},
    {value: 'BD', label: 'Bangladesh'},
    {value: 'BG', label: 'Bulgaria'},
    {value: 'BH', label: 'Bahrain'},
    {value: 'BS', label: 'Bahamas'},
    {value: 'BA', label: 'Bosnia and Herzegovina'},
    {value: 'BL', label: 'Saint Barthélemy'},
    {value: 'BY', label: 'Belarus'},
    {value: 'BZ', label: 'Belize'},
    {value: 'BM', label: 'Bermuda'},
    {value: 'BO', label: 'Bolivia, Plurinational State of'},
    {value: 'BR', label: 'Brazil'},
    {value: 'BB', label: 'Barbados'},
    {value: 'BN', label: 'Brunei Darussalam'},
    {value: 'BT', label: 'Bhutan'},
    {value: 'BV', label: 'Bouvet Island'},
    {value: 'BW', label: 'Botswana'},
    {value: 'CF', label: 'Central African Republic'},
    {value: 'CA', label: 'Canada'},
    {value: 'CC', label: 'Cocos (Keeling) Islands'},
    {value: 'CH', label: 'Switzerland'},
    {value: 'CL', label: 'Chile'},
    {value: 'CN', label: 'China'},
    {value: 'CI', label: "Côte d'Ivoire"},
    {value: 'CM', label: 'Cameroon'},
    {value: 'CD', label: 'Congo, The Democratic Republic of the'},
    {value: 'CG', label: 'Congo'},
    {value: 'CK', label: 'Cook Islands'},
    {value: 'CO', label: 'Colombia'},
    {value: 'KM', label: 'Comoros'},
    {value: 'CV', label: 'Cabo Verde'},
    {value: 'CR', label: 'Costa Rica'},
    {value: 'CU', label: 'Cuba'},
    {value: 'CW', label: 'Curaçao'},
    {value: 'CX', label: 'Christmas Island'},
    {value: 'KY', label: 'Cayman Islands'},
    {value: 'CY', label: 'Cyprus'},
    {value: 'CZ', label: 'Czechia'},
    {value: 'DE', label: 'Germany'},
    {value: 'DJ', label: 'Djibouti'},
    {value: 'DM', label: 'Dominica'},
    {value: 'DK', label: 'Denmark'},
    {value: 'DO', label: 'Dominican Republic'},
    {value: 'DZ', label: 'Algeria'},
    {value: 'EC', label: 'Ecuador'},
    {value: 'EG', label: 'Egypt'},
    {value: 'ER', label: 'Eritrea'},
    {value: 'EH', label: 'Western Sahara'},
    {value: 'ES', label: 'Spain'},
    {value: 'EE', label: 'Estonia'},
    {value: 'ET', label: 'Ethiopia'},
    {value: 'FI', label: 'Finland'},
    {value: 'FJ', label: 'Fiji'},
    {value: 'FK', label: 'Falkland Islands (Malvinas)'},
    {value: 'FR', label: 'France'},
    {value: 'FO', label: 'Faroe Islands'},
    {value: 'FM', label: 'Micronesia, Federated States of'},
    {value: 'GA', label: 'Gabon'},
    {value: 'GB', label: 'United Kingdom'},
    {value: 'GE', label: 'Georgia'},
    {value: 'GG', label: 'Guernsey'},
    {value: 'GH', label: 'Ghana'},
    {value: 'GI', label: 'Gibraltar'},
    {value: 'GN', label: 'Guinea'},
    {value: 'GP', label: 'Guadeloupe'},
    {value: 'GM', label: 'Gambia'},
    {value: 'GW', label: 'Guinea-Bissau'},
    {value: 'GQ', label: 'Equatorial Guinea'},
    {value: 'GR', label: 'Greece'},
    {value: 'GD', label: 'Grenada'},
    {value: 'GL', label: 'Greenland'},
    {value: 'GT', label: 'Guatemala'},
    {value: 'GF', label: 'French Guiana'},
    {value: 'GU', label: 'Guam'},
    {value: 'GY', label: 'Guyana'},
    {value: 'HK', label: 'Hong Kong'},
    {value: 'HM', label: 'Heard Island and McDonald Islands'},
    {value: 'HN', label: 'Honduras'},
    {value: 'HR', label: 'Croatia'},
    {value: 'HT', label: 'Haiti'},
    {value: 'HU', label: 'Hungary'},
    {value: 'ID', label: 'Indonesia'},
    {value: 'IM', label: 'Isle of Man'},
    {value: 'IN', label: 'India'},
    {value: 'IO', label: 'British Indian Ocean Territory'},
    {value: 'IE', label: 'Ireland'},
    {value: 'IR', label: 'Iran, Islamic Republic of'},
    {value: 'IQ', label: 'Iraq'},
    {value: 'IS', label: 'Iceland'},
    {value: 'IL', label: 'Israel'},
    {value: 'IT', label: 'Italy'},
    {value: 'JM', label: 'Jamaica'},
    {value: 'JE', label: 'Jersey'},
    {value: 'JO', label: 'Jordan'},
    {value: 'JP', label: 'Japan'},
    {value: 'KZ', label: 'Kazakhstan'},
    {value: 'KE', label: 'Kenya'},
    {value: 'KG', label: 'Kyrgyzstan'},
    {value: 'KH', label: 'Cambodia'},
    {value: 'KI', label: 'Kiribati'},
    {value: 'KN', label: 'Saint Kitts and Nevis'},
    {value: 'KR', label: 'Korea, Republic of'},
    {value: 'KW', label: 'Kuwait'},
    {value: 'LA', label: "Lao People's Democratic Republic"},
    {value: 'LB', label: 'Lebanon'},
    {value: 'LR', label: 'Liberia'},
    {value: 'LY', label: 'Libya'},
    {value: 'LC', label: 'Saint Lucia'},
    {value: 'LI', label: 'Liechtenstein'},
    {value: 'LK', label: 'Sri Lanka'},
    {value: 'LS', label: 'Lesotho'},
    {value: 'LT', label: 'Lithuania'},
    {value: 'LU', label: 'Luxembourg'},
    {value: 'LV', label: 'Latvia'},
    {value: 'MO', label: 'Macao'},
    {value: 'MF', label: 'Saint Martin (French part)'},
    {value: 'MA', label: 'Morocco'},
    {value: 'MC', label: 'Monaco'},
    {value: 'MD', label: 'Moldova, Republic of'},
    {value: 'MG', label: 'Madagascar'},
    {value: 'MV', label: 'Maldives'},
    {value: 'MX', label: 'Mexico'},
    {value: 'MH', label: 'Marshall Islands'},
    {value: 'MK', label: 'North Macedonia'},
    {value: 'ML', label: 'Mali'},
    {value: 'MT', label: 'Malta'},
    {value: 'MM', label: 'Myanmar'},
    {value: 'ME', label: 'Montenegro'},
    {value: 'MN', label: 'Mongolia'},
    {value: 'MP', label: 'Northern Mariana Islands'},
    {value: 'MZ', label: 'Mozambique'},
    {value: 'MR', label: 'Mauritania'},
    {value: 'MS', label: 'Montserrat'},
    {value: 'MQ', label: 'Martinique'},
    {value: 'MU', label: 'Mauritius'},
    {value: 'MW', label: 'Malawi'},
    {value: 'MY', label: 'Malaysia'},
    {value: 'YT', label: 'Mayotte'},
    {value: 'NA', label: 'Namibia'},
    {value: 'NC', label: 'New Caledonia'},
    {value: 'NE', label: 'Niger'},
    {value: 'NF', label: 'Norfolk Island'},
    {value: 'NG', label: 'Nigeria'},
    {value: 'NI', label: 'Nicaragua'},
    {value: 'NU', label: 'Niue'},
    {value: 'NL', label: 'Netherlands'},
    {value: 'NO', label: 'Norway'},
    {value: 'NP', label: 'Nepal'},
    {value: 'NR', label: 'Nauru'},
    {value: 'NZ', label: 'New Zealand'},
    {value: 'OM', label: 'Oman'},
    {value: 'PK', label: 'Pakistan'},
    {value: 'PA', label: 'Panama'},
    {value: 'PN', label: 'Pitcairn'},
    {value: 'PE', label: 'Peru'},
    {value: 'PH', label: 'Philippines'},
    {value: 'PW', label: 'Palau'},
    {value: 'PG', label: 'Papua New Guinea'},
    {value: 'PL', label: 'Poland'},
    {value: 'PR', label: 'Puerto Rico'},
    {value: 'KP', label: "Korea, Democratic People's Republic of"},
    {value: 'PT', label: 'Portugal'},
    {value: 'PY', label: 'Paraguay'},
    {value: 'PS', label: 'Palestine, State of'},
    {value: 'PF', label: 'French Polynesia'},
    {value: 'QA', label: 'Qatar'},
    {value: 'RE', label: 'Réunion'},
    {value: 'RO', label: 'Romania'},
    {value: 'RU', label: 'Russian Federation'},
    {value: 'RW', label: 'Rwanda'},
    {value: 'SA', label: 'Saudi Arabia'},
    {value: 'SD', label: 'Sudan'},
    {value: 'SN', label: 'Senegal'},
    {value: 'SG', label: 'Singapore'},
    {value: 'GS', label: 'South Georgia and the South Sandwich Islands'},
    {value: 'SH', label: 'Saint Helena, Ascension and Tristan da Cunha'},
    {value: 'SJ', label: 'Svalbard and Jan Mayen'},
    {value: 'SB', label: 'Solomon Islands'},
    {value: 'SL', label: 'Sierra Leone'},
    {value: 'SV', label: 'El Salvador'},
    {value: 'SM', label: 'San Marino'},
    {value: 'SO', label: 'Somalia'},
    {value: 'PM', label: 'Saint Pierre and Miquelon'},
    {value: 'RS', label: 'Serbia'},
    {value: 'SS', label: 'South Sudan'},
    {value: 'ST', label: 'Sao Tome and Principe'},
    {value: 'SR', label: 'Suriname'},
    {value: 'SK', label: 'Slovakia'},
    {value: 'SI', label: 'Slovenia'},
    {value: 'SE', label: 'Sweden'},
    {value: 'SZ', label: 'Eswatini'},
    {value: 'SX', label: 'Sint Maarten (Dutch part)'},
    {value: 'SC', label: 'Seychelles'},
    {value: 'SY', label: 'Syrian Arab Republic'},
    {value: 'TC', label: 'Turks and Caicos Islands'},
    {value: 'TD', label: 'Chad'},
    {value: 'TG', label: 'Togo'},
    {value: 'TH', label: 'Thailand'},
    {value: 'TJ', label: 'Tajikistan'},
    {value: 'TK', label: 'Tokelau'},
    {value: 'TM', label: 'Turkmenistan'},
    {value: 'TL', label: 'Timor-Leste'},
    {value: 'TO', label: 'Tonga'},
    {value: 'TT', label: 'Trinidad and Tobago'},
    {value: 'TN', label: 'Tunisia'},
    {value: 'TR', label: 'Turkey'},
    {value: 'TV', label: 'Tuvalu'},
    {value: 'TW', label: 'Taiwan, Province of China'},
    {value: 'TZ', label: 'Tanzania, United Republic of'},
    {value: 'UG', label: 'Uganda'},
    {value: 'UA', label: 'Ukraine'},
    {value: 'UM', label: 'United States Minor Outlying Islands'},
    {value: 'UY', label: 'Uruguay'},
    {value: 'US', label: 'United States'},
    {value: 'UZ', label: 'Uzbekistan'},
    {value: 'VA', label: 'Holy See (Vatican City State)'},
    {value: 'VC', label: 'Saint Vincent and the Grenadines'},
    {value: 'VE', label: 'Venezuela, Bolivarian Republic of'},
    {value: 'VG', label: 'Virgin Islands, British'},
    {value: 'VI', label: 'Virgin Islands, U.S.'},
    {value: 'VN', label: 'Viet Nam'},
    {value: 'VU', label: 'Vanuatu'},
    {value: 'WF', label: 'Wallis and Futuna'},
    {value: 'WS', label: 'Samoa'},
    {value: 'YE', label: 'Yemen'},
    {value: 'ZA', label: 'South Africa'},
    {value: 'ZM', label: 'Zambia'},
    {value: 'ZW', label: 'Zimbabwe'}
];

const updateProfileInformation = async () => {
    form.put(route('user-rep-score-profile.update'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        onSuccess:()=>{
            hasChanges.value = false
            const updatedDbValues = {}
            for (const key in valuesInDatabase.value){
                updatedDbValues[key] = form[key]
            }
            console.log(updatedDbValues)
            valuesInDatabase.value = {...updatedDbValues}
        }
    },)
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
                <div class="flex flex-col lg:flex-row lg:items-center">
                    <RepTextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block lg:w-2/3"
                        autocomplete="name"
                    />
                    <div class="lg:w-1/3 mt-3 lg:mt-0 lg:justify-center flex items-center">
                        <Toggle v-model="form.show_on_profile_name"
                                :style="{
                                  backgroundColor: form.show_on_profile_name ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_name ? props.reputationScoreCategory?.color : '#5F6368'
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none h-6',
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
                <div class="flex flex-col lg:flex-row lg:items-center">
                    <RepTextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block lg:w-2/3"
                        autocomplete="username"
                    />
                    <div class="lg:w-1/3 mt-3 lg:mt-0 lg:justify-center flex items-center">
                        <Toggle v-model="form.show_on_profile_email"
                                :style="{
                                  backgroundColor: form.show_on_profile_email ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_email ? props.reputationScoreCategory?.color : '#5F6368',
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none h-6',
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
                <div class="flex flex-col lg:flex-row lg:items-center">
                    <div class="lg:w-2/3">
                        <Multiselect
                        v-model="form.country"
                        :options="options"
                        class="w-full lg:w-1/3 text-black"
                        placeholder="Select a country"
                        :searchable="true"
                        :classes="{optionSelected: 'text-white bg-gray-500', optionSelectedPointed: 'text-white bg-gray-500 opacity-90'}"
                        />
                    </div>
                    <div class="lg:w-1/3 mt-3 lg:mt-0 lg:justify-center flex items-center">
                        <Toggle v-model="form.show_on_profile_country"
                                :style="{
                                  backgroundColor: form.show_on_profile_country ? props.reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_country ? props.reputationScoreCategory?.color : '#5F6368'
                                }"
                                :classes="{
                          container: 'inline-block rounded-full outline-none h-6',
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

                <RepPrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing || !hasChanges"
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

