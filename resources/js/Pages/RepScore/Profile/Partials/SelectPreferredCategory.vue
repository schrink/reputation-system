<script setup>
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Pages/RepScore/Profile/Partials/FormSection.vue';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import CategoryBox from '@/Components/RepScore/RepCategoryBox.vue';

const props = defineProps({
    categories: Array,
    reputationScoreCategory: Object,
});

const form = useForm({
    _method: 'PUT',
    selectedCategory: props.reputationScoreCategory.id,
});

const updateProfileInformation = () => {
    form.put(route('rep.profile.updateRole'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        // onSuccess: () => {
        //     form.reset('selectedCategory'); // Reset form to avoid stale state
        // },
    });
};

const updateCategory = (newCategoryId) => {
    form.selectedCategory = newCategoryId; // Update selected category
};
</script>

<template>
    <FormSection @submitted="updateProfileInformation">
        <template #title>
            Choose Preferred Category
        </template>

        <template #description>
            <p class="mb-4">
                You can represent a different category, but please note that the maximum score allowed will be limited to this new category.
            </p>
        </template>

        <template #form>
            <div class="col-span-12 grid grid-cols-12 gap-3">
                <CategoryBox
                    v-for="(category, index) in categories"
                    :key="index"
                    :category="category"
                    :isSelected="form.selectedCategory === category.id"
                    :index="index"
                    @update:selectedCategory="updateCategory"
                />
            </div>
        </template>

        <template #actions>
            <div class="mr-5 mb-4">
                <ActionMessage :on="form.recentlySuccessful" class="me-3">
                    Saved.
                </ActionMessage>

                <RepPrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    :color="props.reputationScoreCategory?.color"
                >
                    Save Changes
                </RepPrimaryButton>
            </div>
        </template>
    </FormSection>
</template>
