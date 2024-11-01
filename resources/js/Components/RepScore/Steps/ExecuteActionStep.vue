<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <div class="flex flex-col items-center justify-center h-40">
            <RepPrimaryButton
                @click="executeAction"
                :disabled="actionExecuted"
                :color="reputationScoreCategory.color"
            >
                {{ actionExecuted ? 'Action Executed' : 'Execute Action' }}
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const actionExecuted = ref(false);

const executeAction = async () => {
    try {
        const response = await axios.post('/api/quests/execute-action', {
            script_path: props.step.script_path,
            step_id: props.step.step_id,
        });

        if (response.data.status === 'completed') {
            actionExecuted.value = true;
            emit('stepCompleted'); // Emit to notify parent
        } else {
            alert('Action was rejected.');
        }
    } catch (error) {
        console.error('Error executing action:', error);
    }
};
</script>
