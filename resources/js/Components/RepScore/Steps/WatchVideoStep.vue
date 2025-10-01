<template>
    <div class="modal-content">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-md mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <!--        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{props.step?.script_params?.[0]?.attributes?.description ? props.step.script_params[0].attributes.description : ''}}</div>-->
        <div class="video-container">
            <video
                id="videoPlayer"
                class="video-js vjs-default-skin"
                controls
                preload="auto"
            >
                <!-- Video source here -->
            </video>
        </div>

        <div class="flex mt-4 justify-center">
            <RepPrimaryButton
                @click="submitVideoWatched"
                :disabled="!videoWatched"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Continue
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, onMounted, onBeforeUnmount} from 'vue';
import videojs from 'video.js';
import 'video.js/dist/video-js.css';
import 'videojs-youtube';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage} from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue3-toastify';
import useCategoryColors from '@/Composables/useCategoryColors';
const { getCategoryColors } = useCategoryColors();

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const scriptParams = props.step.script_params[0];
const videoPlayer = ref(null);
const videoWatched = ref(false);
const videoSource = ref({src: '', type: ''});

onMounted(() => {
    if (props.step?.script_params?.[0]?.attributes?.video_url) {
        const url = props.step.script_params[0].attributes.video_url;

        if (url.includes('youtube.com') || url.includes('youtu.be')) {
            videoSource.value = {src: `${url}?enablejsapi=1`, type: 'video/youtube'};
        } else {
            videoSource.value = {src: url, type: 'video/mp4'};
        }
    }
    ;

    // Initialize Video.js player with only YouTube and HTML5 techs
    videoPlayer.value = videojs('videoPlayer', {
        techOrder: ['youtube', 'html5'],
        sources: [videoSource.value],
    });

    // Listen for the 'ended' event
    videoPlayer.value.on('ended', () => {
        videoWatched.value = true;
    });
});

onBeforeUnmount(() => {
    if (videoPlayer.value) {
        videoPlayer.value.dispose();
    }
});

const submitVideoWatched = async () => {
    try {
        const response = await axios.post('/api/quests/verify', {
            verifier_type: scriptParams.layout,
            script_path: props.step.script_path,
            step_id: props.step.step_id,
        });

        if (response.data.status === 'completed') {
            emit('stepCompleted');
        } else {
            console.log('Video step not completed:', response.data);
            toast.info('Video verification failed. Please ensure you watched the video completely.', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    } catch (error) {
        console.error('Error submitting video watched status:', error);
    }
};
</script>

<style scoped>
.video-container {
    display: flex;
    justify-content: center;

}

.video-js {
    height: 370px;
    width: 655px;
}
</style>
