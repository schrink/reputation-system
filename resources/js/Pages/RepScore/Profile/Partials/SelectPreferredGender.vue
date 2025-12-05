<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Pages/RepScore/Profile/Partials/FormSection.vue';
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import GenderBox from '@/Components/RepScore/RepGenderBox.vue';

const props = defineProps({
    preferredGender: String,
    reputationScoreCategory: Object,
});

const genders = [
    {
        value:'masculine',
        title:'Masculine'
    },
    {
        value:'feminine',
        title:'Feminine'
    },
];

const hasChanges = ref(false)

// used once on pageload
const initialLoadedData = {
    selectedGender: props.preferredGender,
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

    form.put(route('rep.profile.updatePreferredGender'), {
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

const updateGender = (newGenderValue) => {
    form.selectedGender = newGenderValue; // Update selected gender
};
</script>

<template>
    <FormSection @submitted="updateProfileInformation">
        <template #title>
            Choose Avatar Style
        </template>

        <template #description>
            <p class="mb-4">
                You can select the avatar style you prefer to use.
            </p>
        </template>

        <template #form>
            <div class="col-span-12 grid grid-cols-12 gap-3">
                <GenderBox
                    v-for="(gender, index) in genders"
                    :key="index"
                    :preferredGender="gender"
                    :category="props.reputationScoreCategory"
                    :isSelected="form.selectedGender === gender.value"
                    @update:selectedGender="updateGender"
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
