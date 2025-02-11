<script setup>
import {ref} from 'vue';
import {Link, router, useForm} from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from "@/Components/Checkbox.vue";

const props = defineProps({
    spo: Object,
    errors: Object
});


const form = useForm({
    _method: 'PUT',
    id: props.spo.id ?? null,
    name: props.spo.name ?? '',
    description: props.spo.description ?? '',
    ticker: props.spo.ticker ?? '',
    homepage: props.spo.homepage ?? '',
    info: {
        url_png_icon_64x64: '',
        url_png_logo: '',
        location: props.spo.info?.location ?? '',
        social: {
            twitter_handle: props.spo.info?.social?.twitter_handle ?? '',
            telegram_handle: props.spo.info?.social?.telegram_handle ?? '',
            facebook_handle: props.spo.info?.social?.facebook_handle ?? '',
            youtube_handle: props.spo.info?.social?.youtube_handle ?? '',
            twitch_handle: props.spo.info?.social?.twitch_handle ?? '',
            discord_handle: props.spo.info?.social?.discord_handle ?? '',
            github_handle: props.spo.info?.social?.github_handle ?? ''
        },
        company: {
            name: props.spo.info?.company?.name ?? '',
            addr: props.spo.info?.company?.addr ?? '',
            city: props.spo.info?.company?.city ?? '',
            country: props.spo.info?.company?.country ?? '',
            company_id: props.spo.info?.company?.company_id ?? '',
            vat_id: props.spo.info?.company?.vat_id ?? ''
        },
        about: {
            me: props.spo.info?.about?.me ?? '',
            server: props.spo.info?.about?.server ?? '',
            company: props.spo.info?.about?.company ?? '',
            verification_code: props.spo.info?.about?.verification_code ?? ''
        }
    }
});

const advanced = ref(true);

const iconPreview = ref(null);
const iconInput = ref(null);
const logoPreview = ref(null);
const logoInput = ref(null);

const updateSpoInformation = () => {
    if (iconInput.value) {
        form.info.url_png_icon_64x64 = iconInput.value.files[0];
    }
    if (logoInput.value) {
        form.info.url_png_logo = logoInput.value.files[0];
    }

    form.post(route('spo.store'), {
        errorBag: 'updateSpoInformation',
        preserveScroll: true,
        onSuccess: () => {
            clearFileInput(iconInput);
            clearFileInput(logoInput);
        },
    });
};

const selectNewIcon = () => {
    iconInput.value.click();
};

const updateIconPreview = () => {
    const icon = iconInput.value.files[0];

    if (!icon) return;

    const reader = new FileReader();

    reader.onload = (e) => {
        iconPreview.value = e.target.result;
    };

    reader.readAsDataURL(icon);
};

const selectNewLogo = () => {
    logoInput.value.click();
};

const updateLogoPreview = () => {
    const logo = logoInput.value.files[0];

    if (!logo) return;

    const reader = new FileReader();

    reader.onload = (e) => {
        logoPreview.value = e.target.result;
    };

    reader.readAsDataURL(logo);
};

const deletePhoto = () => {
    router.delete(route('current-user-photo.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            iconPreview.value = null;
            logoPreview.value = null;
            clearFileInput(iconInput);
            clearFileInput(logoInput);
        },
    });
};

const clearFileInput = (input) => {
    if (input.value?.value) {
        input.value.value = null;
    }
};
</script>

<template>
    <FormSection @submitted="updateSpoInformation">
        <template #title>
            Stake Pool Metadata
        </template>

        <template #description>
            Update your stake pool information to generate metadata. <span class="text-tertiary">You will be able to choose if you want to download metadata and host it yourself, or to use our free hosting service.</span>
        </template>

        <template #form>
            <!-- Name -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="name" value="Stake Pool Name"/>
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

            <!-- Description -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="description" value="Description"/>
                <TextInput
                    id="description"
                    v-model="form.description"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocomplete="description"
                />
                <InputError :message="form.errors.description" class="mt-2"/>
            </div>

            <!-- Ticker -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="ticker" value="Ticker"/>
                <TextInput
                    id="ticker"
                    v-model="form.ticker"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocomplete="ticker"
                />
                <InputError :message="form.errors.ticker" class="mt-2"/>
            </div>

            <!-- Homepage -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="homepage" value="Homepage"/>
                <TextInput
                    id="homepage"
                    v-model="form.homepage"
                    type="url"
                    class="mt-1 block w-full"
                    required
                    autocomplete="homepage"
                />
                <InputError :message="form.errors.homepage" class="mt-2"/>
            </div>

            <!-- Advanced -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="advanced" value="Advanced Metadata (optional)"/>
                <Checkbox
                    id="advanced"
                    v-model="advanced"
                    :checked="advanced"
                    class="mt-1 block"
                />
            </div>

            <div v-if="advanced" class="col-span-6 sm:col-span-4 space-y-6">
                <!-- Icon URL -->
                <div>
                    <input
                        id="icon"
                        ref="iconInput"
                        type="file"
                        class="hidden"
                        @change="updateIconPreview"
                    >

                    <InputLabel for="icon" value="Icon (64x64 PNG, max 40kb)"/>
                    <div v-show="!iconPreview && props.spo.info?.url_png_icon_64x64" class="mt-2">
                        <img :src="'/storage/' + props.spo.info?.url_png_icon_64x64" alt="Current Icon"
                             class="rounded-full h-20 w-20 object-cover">
                    </div>
                    <div v-show="iconPreview" class="mt-2">
                        <span
                            class="block rounded-full w-20 h-20 bg-cover bg-no-repeat bg-center"
                            :style="'background-image: url(\'' + iconPreview + '\');'"
                        />
                    </div>
                    <SecondaryButton class="mt-2 me-2" type="button" @click.prevent="selectNewIcon">
                        Select A New Icon
                    </SecondaryButton>

                    <InputError v-if="$page.props.errorBags.default"
                                :message="$page.props.errorBags.default?.['info.url_png_icon_64x64']?.[0]" class="mt-2"/>
                </div>

                <!-- Logo URL -->
                <div>
                    <input
                        id="logo"
                        ref="logoInput"
                        type="file"
                        class="hidden"
                        @change="updateLogoPreview"
                    >

                    <InputLabel for="logo" value="Logo (PNG, max 50kb)"/>
                    <div v-show="!logoPreview && props.spo.info?.url_png_logo" class="mt-2">
                        <img :src="'/storage/' + props.spo.info?.url_png_logo" alt="Current Logo"
                             class="rounded-full h-20 w-20 object-cover">
                    </div>
                    <div v-show="logoPreview" class="mt-2">
                        <span
                            class="block rounded-full w-20 h-20 bg-cover bg-no-repeat bg-center"
                            :style="'background-image: url(\'' + logoPreview + '\');'"
                        />
                    </div>
                    <SecondaryButton class="mt-2 me-2" type="button" @click.prevent="selectNewLogo">
                        Select A New Logo
                    </SecondaryButton>
                    <InputError v-if="$page.props.errorBags.default"
                                :message="$page.props.errorBags.default?.['info.url_png_logo']?.[0]" class="mt-2"/>
                </div>

                <!-- Location -->
                <div>
                    <InputLabel for="location" value="Location"/>
                    <TextInput
                        id="location"
                        v-model="form.info.location"
                        type="text"
                        class="mt-1 block w-full"
                        autocomplete="location"
                    />
                    <InputError :message="form.errors['info.location']" class="mt-2"/>
                </div>

                <!-- Social Media -->
                <div>
                    <InputLabel value="Social Media Handles"/>
                    <div class="space-y-2">
                        <TextInput
                            id="twitter_handle"
                            v-model="form.info.social.twitter_handle"
                            type="text"
                            placeholder="Twitter Handle"
                            class="mt-1 block w-full"
                            autocomplete="twitter_handle"
                        />
                        <TextInput
                            id="telegram_handle"
                            v-model="form.info.social.telegram_handle"
                            type="text"
                            placeholder="Telegram Handle"
                            class="mt-1 block w-full"
                            autocomplete="telegram_handle"
                        />
                        <TextInput
                            id="facebook_handle"
                            v-model="form.info.social.facebook_handle"
                            type="text"
                            placeholder="Facebook Handle"
                            class="mt-1 block w-full"
                            autocomplete="facebook_handle"
                        />
                        <TextInput
                            id="youtube_handle"
                            v-model="form.info.social.youtube_handle"
                            type="text"
                            placeholder="YouTube Handle"
                            class="mt-1 block w-full"
                            autocomplete="youtube_handle"
                        />
                        <TextInput
                            id="twitch_handle"
                            v-model="form.info.social.twitch_handle"
                            type="text"
                            placeholder="Twitch Handle"
                            class="mt-1 block w-full"
                            autocomplete="twitch_handle"
                        />
                        <TextInput
                            id="discord_handle"
                            v-model="form.info.social.discord_handle"
                            type="text"
                            placeholder="Discord Handle"
                            class="mt-1 block w-full"
                            autocomplete="discord_handle"
                        />
                        <TextInput
                            id="github_handle"
                            v-model="form.info.social.github_handle"
                            type="text"
                            placeholder="GitHub Handle"
                            class="mt-1 block w-full"
                            autocomplete="github_handle"
                        />
                    </div>
                    <InputError :message="form.errors['info.social']" class="mt-2"/>
                </div>

                <!-- Company Information -->
                <div>
                    <InputLabel value="Company Information"/>
                    <div class="space-y-2">
                        <TextInput
                            id="company_name"
                            v-model="form.info.company.name"
                            type="text"
                            placeholder="Company Name"
                            class="mt-1 block w-full"
                            autocomplete="company_name"
                        />
                        <TextInput
                            id="company_addr"
                            v-model="form.info.company.addr"
                            type="text"
                            placeholder="Company Address"
                            class="mt-1 block w-full"
                            autocomplete="company_addr"
                        />
                        <TextInput
                            id="company_city"
                            v-model="form.info.company.city"
                            type="text"
                            placeholder="Company City"
                            class="mt-1 block w-full"
                            autocomplete="company_city"
                        />
                        <TextInput
                            id="company_country"
                            v-model="form.info.company.country"
                            type="text"
                            placeholder="Company Country"
                            class="mt-1 block w-full"
                            autocomplete="company_country"
                        />
                        <TextInput
                            id="company_id"
                            v-model="form.info.company.company_id"
                            type="text"
                            placeholder="Company ID"
                            class="mt-1 block w-full"
                            autocomplete="company_id"
                        />
                        <TextInput
                            id="vat_id"
                            v-model="form.info.company.vat_id"
                            type="text"
                            placeholder="VAT ID"
                            class="mt-1 block w-full"
                            autocomplete="vat_id"
                        />
                    </div>
                    <InputError :message="form.errors['info.company']" class="mt-2"/>
                </div>

                <!-- About Information -->
                <div>
                    <InputLabel value="About Information"/>
                    <div class="space-y-2">
                        <TextInput
                            id="about_me"
                            v-model="form.info.about.me"
                            type="text"
                            placeholder="About Me"
                            class="mt-1 block w-full"
                            autocomplete="about_me"
                        />
                        <TextInput
                            id="about_server"
                            v-model="form.info.about.server"
                            type="text"
                            placeholder="About Server"
                            class="mt-1 block w-full"
                            autocomplete="about_server"
                        />
                        <TextInput
                            id="about_company"
                            v-model="form.info.about.company"
                            type="text"
                            placeholder="About Company"
                            class="mt-1 block w-full"
                            autocomplete="about_company"
                        />

                        <TextInput
                            id="about_verification_code"
                            v-model="form.info.about.verification_code"
                            type="text"
                            placeholder="Reputation System Verification Code"
                            class="mt-1 block w-full"
                            autocomplete="about_verification_code"
                        />
                    </div>
                    <InputError :message="form.errors['info.about']" class="mt-2"/>
                </div>
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3">
                Saved.
            </ActionMessage>

            <Link :href="route('spo.index')" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-500 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-25 transition ease-in-out duration-150 mr-2">
                Cancel
            </Link>

            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                Save
            </PrimaryButton>
        </template>
    </FormSection>
</template>
