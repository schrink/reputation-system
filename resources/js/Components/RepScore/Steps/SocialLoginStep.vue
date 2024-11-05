<template>
    <div class="min-h-60 pt-12 ">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 text-center w-3/4 m-auto">{{ step.description }}</div>
        <div class="flex flex-col justify-center items-center h-40">
            <div v-html="telegramWidgetHtml"></div>

            <div class="justify-center flex mt-8">
                <Toggle v-model="form.show_on_profile_name"
                        :style="{
                                  backgroundColor: form.show_on_profile_name ? reputationScoreCategory?.color : '#5F6368',
                                  borderColor: form.show_on_profile_name ? reputationScoreCategory?.color : '#5F6368'
                                }"
                        :classes="{
                          container: 'inline-block rounded-full outline-none ',
                          toggle: 'flex w-12 h-5 rounded-full relative cursor-pointer transition items-center box-content border-2 text-xs leading-none',
                          toggleOn: `bg-[#f27b50] border-[#f27b50] justify-start text-white border-transparent`,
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

                <label for="show_on_profile"
                       class="ml-2 text-sm mt-0.5">{{ form.show_on_profile_name ? 'Share your social handle with others' : 'Keep your social handle private' }}</label>
            </div>
        </div>
    </div>
</template>

<script setup>
import {ref, onMounted, reactive} from 'vue';
import Toggle from '@vueform/toggle'
import {usePage} from "@inertiajs/vue3";

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;
// Define props to accept the step data
const props = defineProps({
    step: Object
});

function onTelegramAuth(user) {
    alert('Logged in as ' + user.first_name + ' ' + user.last_name + ' (' + user.id + (user.username ? ', @' + user.username : '') + ')');
}

const form = reactive({
    show_on_profile_name: true,
});
// Reference to store the widget HTML
const telegramWidgetHtml = ref('');

onMounted(() => {
    // Retrieve the widget code from the step data
    if (props.step && props.step.script_params && props.step.script_params.length > 0) {
        const scriptParams = props.step.script_params[0];
        if (scriptParams.attributes && scriptParams.attributes.widget_code) {
            telegramWidgetHtml.value = scriptParams.attributes.widget_code;

            // Execute any script tags in the widget code
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = telegramWidgetHtml.value;

            const scriptTags = tempDiv.getElementsByTagName('script');
            for (let script of scriptTags) {
                const newScript = document.createElement('script');
                newScript.type = 'text/javascript';

                if (script.src) {
                    newScript.src = script.src;
                    newScript.async = script.async;
                } else {
                    newScript.textContent = script.innerHTML;
                }

                document.body.appendChild(newScript); // Append to body to execute
            }
        }
    }
});
</script>
