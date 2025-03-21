
<script setup>
import { router } from '@inertiajs/vue3';
import { ref, onUnmounted } from 'vue';

const loaderShown = ref(false)
const timeout = ref(undefined)

const LOADER_DELAY_MS = 600 // delay before loader is shown

// showing loader right after the redirect to the dashboard page is initiated after login with a delay of 400ms
router.on('start',()=> {
    if(!timeout.value){
        timeout.value = setTimeout(()=> {
            loaderShown.value = true;
            timeout.value = undefined
        }, LOADER_DELAY_MS)
    }
});

onUnmounted(()=>{
    if(timeout) clearTimeout(timeout)
})
</script>

<template>
    <Transition name="loader">
        <div v-if="loaderShown" class="flex items-center justify-center fixed w-full h-full inset-0 bg-[#161616]" style="z-index:1000000000000">
            <div class="animate-repsys-loader">
                <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#paint0_angular_3536_166_clip_path)" data-figma-skip-parse="true"><g transform="matrix(0 0.02 -0.02 0 20 20)"><foreignObject x="-1023.25" y="-1023.25" width="2046.51" height="2046.51"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(242, 80, 65, 1) 0deg,rgba(242, 80, 65, 1) 63.243deg,rgba(255, 255, 255, 0) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path d="M40 20C40 31.0457 31.0457 40 20 40C8.9543 40 0 31.0457 0 20C0 8.9543 8.9543 0 20 0C31.0457 0 40 8.9543 40 20ZM4 20C4 28.8366 11.1634 36 20 36C28.8366 36 36 28.8366 36 20C36 11.1634 28.8366 4 20 4C11.1634 4 4 11.1634 4 20Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.17567500472068787},{&#34;color&#34;:{&#34;r&#34;:1.0,&#34;g&#34;:1.0,&#34;b&#34;:1.0,&#34;a&#34;:0.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.17567500472068787},{&#34;color&#34;:{&#34;r&#34;:1.0,&#34;g&#34;:1.0,&#34;b&#34;:1.0,&#34;a&#34;:0.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:2.4492935992912173e-15,&#34;m01&#34;:-40.0,&#34;m02&#34;:40.0,&#34;m10&#34;:40.0,&#34;m11&#34;:2.4492935992912173e-15,&#34;m12&#34;:-2.4492935992912173e-15},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
                    <circle cx="19.6757" cy="37.9912" r="2.01278" fill="#F25041"/>
                    <defs>
                        <clipPath id="paint0_angular_3536_166_clip_path"><path d="M40 20C40 31.0457 31.0457 40 20 40C8.9543 40 0 31.0457 0 20C0 8.9543 8.9543 0 20 0C31.0457 0 40 8.9543 40 20ZM4 20C4 28.8366 11.1634 36 20 36C28.8366 36 36 28.8366 36 20C36 11.1634 28.8366 4 20 4C11.1634 4 4 11.1634 4 20Z"/></clipPath></defs>
                </svg>
            </div>
        </div>
    </Transition>
</template>

<style>
/* we will explain what these classes do next! */
.loader-enter-active,
.loader-leave-active {
    transition: opacity 0.5s ease;
}

.loader-enter-from,
.loader-leave-to {
    opacity: 0;
}
</style>