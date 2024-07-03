<script setup>
// import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
// import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    builder: props.user.builder ? 1 : 0,
    spo: props.user.spo ? 1 : 0,
    developer: props.user.developer ? 1 : 0,
    community: props.user.community ? 1 : 0,
});

const updateProfileInformation = () => {
    form.put(route('user-profile-information.update'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        onSuccess: () => console.log('success'),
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
                <InputLabel for="name" value="Name" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocomplete="name"
                />
                <InputError :message="form.errors.name" class="mt-2" />
            </div>

            <!-- Email -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="email" value="Email" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autocomplete="username"
                />
                <InputError :message="form.errors.email" class="mt-2" />
            </div>

            <!-- Roles (builder, spo, developer, and community) -->
            <div class="col-span-6 sm:col-span-4 grid grid-cols-2">
                <div>
                    <label class="mr-2" for="builder">Builder</label>
                    <input id="builder" type="checkbox" v-model="form.builder" :true-value="1" :false-value="0" />
                </div>
                <div>
                    <label class="mr-2" for="spo">SPO</label>
                    <input id="spo" type="checkbox" v-model="form.spo" :true-value="1" :false-value="0" />
                </div>
                <div>
                    <label class="mr-2" for="developer">Developer</label>
                    <input id="developer" type="checkbox" v-model="form.developer" :true-value="1" :false-value="0" />
                </div>
                <div>
                    <label class="mr-2" for="community">Community</label>
                    <input id="community" type="checkbox" v-model="form.community" :true-value="1" :false-value="0" />
                </div>
                
                <!-- <InputError :message="form.errors.role" class="mt-2" /> -->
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
