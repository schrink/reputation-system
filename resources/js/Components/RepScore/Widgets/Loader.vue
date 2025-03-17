
<script setup>
/**
* This is a navigation loader
* It will show a loader when the screen is loaded longer than 400ms. 
* If shown, the navigation loader will be shown for at least 400ms, no shorter.
* 
* Important: This component is loaded globally
*/

import { router } from '@inertiajs/vue3';
import { watch, ref } from 'vue';

function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms < 0 ? 0 : ms));
}

const timerRef = ref(undefined);
const timePassed = ref(0);
const loaderShown = ref(false)

const ms_before_showing_loader = 400 // "grace period" where we will not show the user a loading screen as there is no need
const ms_minimum_time_to_show_loader  = 300 // if loader is shown, this is minimum time in ms it will be shown for


watch(loaderShown, (newValue) => {
    if(newValue === true) {
        return document.body.style.overflow = 'hidden'
    } 
    return document.body.style.overflow = ''
})

const showLoader = () =>{
    return setInterval(function(){
        // console.log(timePassed)
        timePassed.value += 50
        
        if(timePassed.value >= ms_before_showing_loader && !loaderShown.value){
            loaderShown.value = true
        }
    },50)
}

const hideLoader = () => {
    clearInterval(timerRef.value)
    timerRef.value = undefined
    timePassed.value = 0
}

// when user starts re-navigating to another screen
router.on('start',()=> {
    if(!timerRef.value) timerRef.value = showLoader()
})

// when navigating to another screen ends
router.on('finish',async ()=> {
    if(timePassed.value >= ms_before_showing_loader){ // if the loader was shown
        const ms_time_loader_was_shown = timePassed.value - ms_before_showing_loader;
        
        if(ms_time_loader_was_shown  <  ms_minimum_time_to_show_loader){ // if the loader was shown for less than the minimum duration...
            await sleep(ms_minimum_time_to_show_loader - ms_time_loader_was_shown)
        }
    }
    if(loaderShown.value) loaderShown.value = false
    if(timerRef.value) hideLoader()
})
</script>

<template>
    <Transition name="loader">
        <div v-if="loaderShown" 
            class="flex items-center justify-center fixed w-full h-full inset-0 bg-[#161616]" style="z-index:1000000000000">
            <div>
                <div 
                class="animate-repsys-loader"
                >
                    <svg width="171" height="171" viewBox="0 0 171 171" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <g clip-path="url(#paint0_angular_3262_4224_clip_path)" data-figma-skip-parse="true"><g transform="matrix(0 0.085254 -0.085254 0 85.7461 85.254)"><foreignObject x="-1020" y="-1020" width="2040" height="2040"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(242, 80, 65, 1) 0deg,rgba(242, 80, 65, 1) 63.243deg,rgba(255, 255, 255, 0) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path d="M171 85.254C171 132.338 132.831 170.508 85.7461 170.508C38.6617 170.508 0.492188 132.338 0.492188 85.254C0.492188 38.1695 38.6617 0 85.7461 0C132.831 0 171 38.1695 171 85.254ZM17.543 85.254C17.543 122.922 48.0786 153.457 85.7461 153.457C123.414 153.457 153.949 122.922 153.949 85.254C153.949 47.5864 123.414 17.0508 85.7461 17.0508C48.0786 17.0508 17.543 47.5864 17.543 85.254Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.17567500472068787},{&#34;color&#34;:{&#34;r&#34;:1.0,&#34;g&#34;:1.0,&#34;b&#34;:1.0,&#34;a&#34;:0.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.31372550129890442,&#34;b&#34;:0.25490197539329529,&#34;a&#34;:1.0},&#34;position&#34;:0.17567500472068787},{&#34;color&#34;:{&#34;r&#34;:1.0,&#34;g&#34;:1.0,&#34;b&#34;:1.0,&#34;a&#34;:0.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:1.0440599258624075e-14,&#34;m01&#34;:-170.50791931152344,&#34;m02&#34;:171.00010681152344,&#34;m10&#34;:170.50791931152344,&#34;m11&#34;:1.0440599258624075e-14,&#34;m12&#34;:-1.0440599258624075e-14},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
                        <circle cx="84.3639" cy="161.945" r="8.57987" fill="#F25041"/>
                        <defs>
                        <clipPath id="paint0_angular_3262_4224_clip_path"><path d="M171 85.254C171 132.338 132.831 170.508 85.7461 170.508C38.6617 170.508 0.492188 132.338 0.492188 85.254C0.492188 38.1695 38.6617 0 85.7461 0C132.831 0 171 38.1695 171 85.254ZM17.543 85.254C17.543 122.922 48.0786 153.457 85.7461 153.457C123.414 153.457 153.949 122.922 153.949 85.254C153.949 47.5864 123.414 17.0508 85.7461 17.0508C48.0786 17.0508 17.543 47.5864 17.543 85.254Z"/></clipPath></defs>
                    </svg>
                </div>
                        
                <div class='text-center text-xl font-medium mt-5'>Loading...</div>
            </div>
        </div>
    </Transition>
</template>

<style>
    /* we will explain what these classes do next! */
    .loader-enter-active,
    .loader-leave-active {
    transition: opacity 0.4s ease;
    }

    .loader-enter-from,
    .loader-leave-to {
    opacity: 0;
    }
</style>