<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Pages/RepScore/Profile/Partials/FormSection.vue';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import CategoryBox from '@/Components/RepScore/RepCategoryBox.vue';

const props = defineProps({
    categories: Array,
    preferredGender: String,
    reputationScoreCategory: Object,
});

const hasChanges = ref(false)

// used once on pageload
const initialLoadedData = {
    selectedCategory: props.reputationScoreCategory.id,
}

// keeping record of data which has been submitted to the database. Updated after successfull form submission.
const valuesInDatabase = ref({...initialLoadedData})

const form = useForm({
    ...initialLoadedData,
    _method: 'PUT'
});

// watching for changes in form value and valuesInDatabase value
watch([form, valuesInDatabase],()=>{
    for (const key in valuesInDatabase.value){
        if(form[key] === valuesInDatabase.value[key]) continue;
        if (form[key] !== valuesInDatabase.value[key]) {
            hasChanges.value = true
            return;
        }
    }
    hasChanges.value = false
})


const updateProfileInformation = () => {
    if(!hasChanges.value) return; // prevent submission if no updates or form processing

    form.put(route('rep.profile.updateRole'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        onSuccess:()=>{
            hasChanges.value = false
            const updatedDbValues = {}
            for (const key in valuesInDatabase.value){
                updatedDbValues[key] = form[key]
            }
            valuesInDatabase.value = {...updatedDbValues}
        }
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
                    :preferredGender="preferredGender"
                    :isSelected="form.selectedCategory === category.id"
                    :index="index"
                    @update:selectedCategory="updateCategory"
                />
            </div>
        </template>

        <template #actions>
            <div class="md:mr-5 mb-4 w-full">
                <ActionMessage :on="form.recentlySuccessful" class="me-3">
                    Saved.
                </ActionMessage>

                <RepPrimaryButton
                    class="w-full md:w-auto"
                    :class="{ 'opacity-25': form.processing || !hasChanges },'justify-center'"
                    :color="props.reputationScoreCategory?.color"
                >
                    Save Changes
                </RepPrimaryButton>
            </div>
        </template>
    </FormSection>
</template>
