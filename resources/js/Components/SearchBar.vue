<script setup>
import { ref,onMounted, nextTick} from 'vue';

defineProps({
    setShowSearchBox: Function,
});

onMounted(async()=>{
    nextTick()
    document.querySelector('#documentation-search-input').focus()
})

const query = ref('')
const abortController = ref(null) // used to reference fetch requests in case we need to cancel them later (if user types new letter while waiting)
const awaitingSearchRequest = ref(false) // is there a pending search request
const results = ref([])

async function handleType(){
    // Abort the previous request if it exists
    if (abortController.value !== null) {
        abortController.value.abort();
        abortController.value = null;
        awaitingSearchRequest.value = false;
    }
    
    results.value = []
    if(query.value === ''){;
        return // no query entered, nothing to search for
    }
        
    
    try {
        awaitingSearchRequest.value = true;
        
        abortController.value = new AbortController()
        
        const res = await fetch('/api/documentation/search?query=' + query.value,{
          signal: abortController.value.signal
        })

        const data = await res.json()
        results.value = data;
        awaitingSearchRequest.value = false;
    } catch(e){
        // Only log error if it is not an abort error
        if (e.name !== 'AbortError') {
            console.log('Fetch request failed:', e);
            awaitingSearchRequest.value = false;
        }
        results.value = []
    }
}

function focusFirst(e){
    e.preventDefault()
    const el = document.querySelector('#documentation-search-input')
    if(el){
        el.focus();
    }
}

function focusLast(e){
    e.preventDefault()
    const el = document.querySelector('#search-results-list > li:last-child > a')
    if(el){
        el.focus();
    }
}

</script>

<!-- algolia logo styling -->
<style>
.cls-1,.cls-2{fill:#003dff;}.cls-2{fill-rule:evenodd;}

/* Smooth animations */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(10px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.search-modal {
    animation: slideUp 0.2s ease-out;
}

.search-result-item {
    animation: fadeIn 0.15s ease-out;
    animation-fill-mode: both;
}

/* Stagger animation for results */
.search-result-item:nth-child(1) { animation-delay: 0.02s; }
.search-result-item:nth-child(2) { animation-delay: 0.04s; }
.search-result-item:nth-child(3) { animation-delay: 0.06s; }
.search-result-item:nth-child(4) { animation-delay: 0.08s; }
.search-result-item:nth-child(5) { animation-delay: 0.10s; }
</style>

<template>
    <div @click="setShowSearchBox(false)"
        class='text-black w-full fixed top-0 left-0 w-full h-full bg-black/50 backdrop-blur-sm z-[500] flex items-center justify-center xl:pt-40 xl:pb-32 xl:px-40 pt-20 pb-20 px-3 transition-opacity duration-200'>

        <div class="search-modal w-full max-w-2xl bg-white rounded-2xl h-[85vh] max-h-[700px] flex flex-col shadow-2xl border border-gray-100 overflow-hidden" @click="(e)=>e.stopPropagation()">
            <div tabindex="0" @focus="focusLast" class="opacity-0"></div> <!-- Trap backward tabbing -->
            
            <!-- Search Input Section -->
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <div class="relative">
                    <div class="absolute z-[30] top-1/2 -translate-y-1/2 left-4 text-gray-400">
                        <svg v-if="awaitingSearchRequest === false" width="20" height="20" viewBox="0 0 20 20" class="transition-opacity">
                            <path d="M14.386 14.386l4.0877 4.0877-4.0877-4.0877c-2.9418 2.9419-7.7115 2.9419-10.6533 0-2.9419-2.9418-2.9419-7.7115 0-10.6533 2.9418-2.9419 7.7115-2.9419 10.6533 0 2.9419 2.9418 2.9419 7.7115 0 10.6533z" stroke="currentColor" fill="none" fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                        </svg>
                        <div v-if="awaitingSearchRequest === true" class="spinner-loader w-[20px] h-[20px]"></div>
                    </div>
                    <input 
                        @input="handleType"
                        v-model="query" 
                        type="text" 
                        name="query" 
                        placeholder="Search documentation..."
                        class="w-full pl-12 pr-4 py-3.5 text-base border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200 outline-none bg-gray-50 focus:bg-white placeholder:text-gray-400"
                        id="documentation-search-input">
                </div>
                
                <!-- Keyboard shortcut hint -->
                <div v-if="query === ''" class="mt-3 flex items-center gap-4 text-xs text-gray-400">
                    <!-- <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono">⌘</kbd>
                        <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono">K</kbd>
                        <span>to search</span>
                    </span> -->
                    <!-- <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono">↑</kbd>
                        <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono">↓</kbd>
                        <span>to navigate</span>
                    </span> -->
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono">Esc</kbd>
                        <span>to close</span>
                    </span>
                </div>
            </div>

            <!-- Results Section -->
            <div class="relative flex-grow overflow-y-auto">
                <!-- if there are matches for the search query -->
                <ul v-if="results.length > 0" id="search-results-list" class="px-2 py-3">
                    <li v-for="(item,index) in results" :key="index" class="search-result-item mb-1">
                        <a :href="'/documentation/' + item.slug" 
                           class="block px-4 py-3 rounded-lg hover:bg-gray-50 active:bg-gray-100 transition-colors duration-150 group border border-transparent hover:border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500">
                            <div class="flex justify-between items-start mb-1.5">
                                <span class="font-semibold text-base text-gray-900 group-hover:text-blue-600 transition-colors">{{ item.title }}</span>
                                <span class='text-gray-400 text-xs font-mono ml-3 flex-shrink-0'>{{'/' + item.slug }}</span>
                            </div>
                            <div class='text-gray-600 text-sm leading-relaxed line-clamp-2' v-html="item.content"></div>
                        </a>
                    </li>
                </ul>

                <div tabindex="0" @focus="focusFirst" class='opacity-0'></div> <!-- Trap forward tabbing -->

                <!-- Empty state when no query -->
                <div v-if="query === ''" class="flex flex-col items-center justify-center h-full px-6 py-12">
                    <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <p class="text-gray-400 text-sm text-center">Start typing to search documentation</p>
                </div>

                <!-- Loading state -->
                <div v-if="results.length <= 0 && query !== '' && awaitingSearchRequest === true" class="flex flex-col items-center justify-center h-full px-6 py-12">
                    <div class="w-12 h-12 border-4 border-blue-500/20 border-t-blue-500 rounded-full animate-spin mb-4"></div>
                    <p class="text-gray-500 text-sm">
                        Searching for "<span class="font-medium text-gray-700">{{ query }}</span>"...
                    </p>
                </div>

                <!-- No results state -->
                <div v-if="results.length <= 0 && query !== '' && awaitingSearchRequest === false" class="flex flex-col items-center justify-center h-full px-6 py-12">
                    <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <p class="text-gray-500 text-sm text-center">
                        No results found for "<span class="font-medium text-gray-700">{{ query }}</span>"
                    </p>
                    <p class="text-gray-400 text-xs mt-2">Try different keywords or check your spelling</p>
                </div>
            </div>

            <!-- Footer with Algolia branding -->
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                <div class="flex items-center justify-between">
                    <div class="text-xs text-gray-400">
                        <span v-if="results.length > 0">{{ results.length }} result{{ results.length !== 1 ? 's' : '' }} found</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">Search powered by</span>
                        <svg class="relative top-[1px]" width="77" height="19" aria-label="Algolia" role="img" id="Layer_1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2196.2 500"><defs></defs><path class="cls-2" d="M1070.38,275.3V5.91c0-3.63-3.24-6.39-6.82-5.83l-50.46,7.94c-2.87,.45-4.99,2.93-4.99,5.84l.17,273.22c0,12.92,0,92.7,95.97,95.49,3.33,.1,6.09-2.58,6.09-5.91v-40.78c0-2.96-2.19-5.51-5.12-5.84-34.85-4.01-34.85-47.57-34.85-54.72Z"></path><rect class="cls-1" x="1845.88" y="104.73" width="62.58" height="277.9" rx="5.9" ry="5.9"></rect><path class="cls-2" d="M1851.78,71.38h50.77c3.26,0,5.9-2.64,5.9-5.9V5.9c0-3.62-3.24-6.39-6.82-5.83l-50.77,7.95c-2.87,.45-4.99,2.92-4.99,5.83v51.62c0,3.26,2.64,5.9,5.9,5.9Z"></path><path class="cls-2" d="M1764.03,275.3V5.91c0-3.63-3.24-6.39-6.82-5.83l-50.46,7.94c-2.87,.45-4.99,2.93-4.99,5.84l.17,273.22c0,12.92,0,92.7,95.97,95.49,3.33,.1,6.09-2.58,6.09-5.91v-40.78c0-2.96-2.19-5.51-5.12-5.84-34.85-4.01-34.85-47.57-34.85-54.72Z"></path><path class="cls-2" d="M1631.95,142.72c-11.14-12.25-24.83-21.65-40.78-28.31-15.92-6.53-33.26-9.85-52.07-9.85-18.78,0-36.15,3.17-51.92,9.85-15.59,6.66-29.29,16.05-40.76,28.31-11.47,12.23-20.38,26.87-26.76,44.03-6.38,17.17-9.24,37.37-9.24,58.36,0,20.99,3.19,36.87,9.55,54.21,6.38,17.32,15.14,32.11,26.45,44.36,11.29,12.23,24.83,21.62,40.6,28.46,15.77,6.83,40.12,10.33,52.4,10.48,12.25,0,36.78-3.82,52.7-10.48,15.92-6.68,29.46-16.23,40.78-28.46,11.29-12.25,20.05-27.04,26.25-44.36,6.22-17.34,9.24-33.22,9.24-54.21,0-20.99-3.34-41.19-10.03-58.36-6.38-17.17-15.14-31.8-26.43-44.03Zm-44.43,163.75c-11.47,15.75-27.56,23.7-48.09,23.7-20.55,0-36.63-7.8-48.1-23.7-11.47-15.75-17.21-34.01-17.21-61.2,0-26.89,5.59-49.14,17.06-64.87,11.45-15.75,27.54-23.52,48.07-23.52,20.55,0,36.63,7.78,48.09,23.52,11.47,15.57,17.36,37.98,17.36,64.87,0,27.19-5.72,45.3-17.19,61.2Z"></path><path class="cls-2" d="M894.42,104.73h-49.33c-48.36,0-90.91,25.48-115.75,64.1-14.52,22.58-22.99,49.63-22.99,78.73,0,44.89,20.13,84.92,51.59,111.1,2.93,2.6,6.05,4.98,9.31,7.14,12.86,8.49,28.11,13.47,44.52,13.47,1.23,0,2.46-.03,3.68-.09,.36-.02,.71-.05,1.07-.07,.87-.05,1.75-.11,2.62-.2,.34-.03,.68-.08,1.02-.12,.91-.1,1.82-.21,2.73-.34,.21-.03,.42-.07,.63-.1,32.89-5.07,61.56-30.82,70.9-62.81v57.83c0,3.26,2.64,5.9,5.9,5.9h50.42c3.26,0,5.9-2.64,5.9-5.9V110.63c0-3.26-2.64-5.9-5.9-5.9h-56.32Zm0,206.92c-12.2,10.16-27.97,13.98-44.84,15.12-.16,.01-.33,.03-.49,.04-1.12,.07-2.24,.1-3.36,.1-42.24,0-77.12-35.89-77.12-79.37,0-10.25,1.96-20.01,5.42-28.98,11.22-29.12,38.77-49.74,71.06-49.74h49.33v142.83Z"></path><path class="cls-2" d="M2133.97,104.73h-49.33c-48.36,0-90.91,25.48-115.75,64.1-14.52,22.58-22.99,49.63-22.99,78.73,0,44.89,20.13,84.92,51.59,111.1,2.93,2.6,6.05,4.98,9.31,7.14,12.86,8.49,28.11,13.47,44.52,13.47,1.23,0,2.46-.03,3.68-.09,.36-.02,.71-.05,1.07-.07,.87-.05,1.75-.11,2.62-.2,.34-.03,.68-.08,1.02-.12,.91-.1,1.82-.21,2.73-.34,.21-.03,.42-.07,.63-.1,32.89-5.07,61.56-30.82,70.9-62.81v57.83c0,3.26,2.64,5.9,5.9,5.9h50.42c3.26,0,5.9-2.64,5.9-5.9V110.63c0-3.26-2.64-5.9-5.9-5.9h-56.32Zm0,206.92c-12.2,10.16-27.97,13.98-44.84,15.12-.16,.01-.33,.03-.49,.04-1.12,.07-2.24,.1-3.36,.1-42.24,0-77.12-35.89-77.12-79.37,0-10.25,1.96-20.01,5.42-28.98,11.22-29.12,38.77-49.74,71.06-49.74h49.33v142.83Z"></path><path class="cls-2" d="M1314.05,104.73h-49.33c-48.36,0-90.91,25.48-115.75,64.1-11.79,18.34-19.6,39.64-22.11,62.59-.58,5.3-.88,10.68-.88,16.14s.31,11.15,.93,16.59c4.28,38.09,23.14,71.61,50.66,94.52,2.93,2.6,6.05,4.98,9.31,7.14,12.86,8.49,28.11,13.47,44.52,13.47h0c17.99,0,34.61-5.93,48.16-15.97,16.29-11.58,28.88-28.54,34.48-47.75v50.26h-.11v11.08c0,21.84-5.71,38.27-17.34,49.36-11.61,11.08-31.04,16.63-58.25,16.63-11.12,0-28.79-.59-46.6-2.41-2.83-.29-5.46,1.5-6.27,4.22l-12.78,43.11c-1.02,3.46,1.27,7.02,4.83,7.53,21.52,3.08,42.52,4.68,54.65,4.68,48.91,0,85.16-10.75,108.89-32.21,21.48-19.41,33.15-48.89,35.2-88.52V110.63c0-3.26-2.64-5.9-5.9-5.9h-56.32Zm0,64.1s.65,139.13,0,143.36c-12.08,9.77-27.11,13.59-43.49,14.7-.16,.01-.33,.03-.49,.04-1.12,.07-2.24,.1-3.36,.1-1.32,0-2.63-.03-3.94-.1-40.41-2.11-74.52-37.26-74.52-79.38,0-10.25,1.96-20.01,5.42-28.98,11.22-29.12,38.77-49.74,71.06-49.74h49.33Z"></path><path class="cls-1" d="M249.83,0C113.3,0,2,110.09,.03,246.16c-2,138.19,110.12,252.7,248.33,253.5,42.68,.25,83.79-10.19,120.3-30.03,3.56-1.93,4.11-6.83,1.08-9.51l-23.38-20.72c-4.75-4.21-11.51-5.4-17.36-2.92-25.48,10.84-53.17,16.38-81.71,16.03-111.68-1.37-201.91-94.29-200.13-205.96,1.76-110.26,92-199.41,202.67-199.41h202.69V407.41l-115-102.18c-3.72-3.31-9.42-2.66-12.42,1.31-18.46,24.44-48.53,39.64-81.93,37.34-46.33-3.2-83.87-40.5-87.34-86.81-4.15-55.24,39.63-101.52,94-101.52,49.18,0,89.68,37.85,93.91,85.95,.38,4.28,2.31,8.27,5.52,11.12l29.95,26.55c3.4,3.01,8.79,1.17,9.63-3.3,2.16-11.55,2.92-23.58,2.07-35.92-4.82-70.34-61.8-126.93-132.17-131.26-80.68-4.97-148.13,58.14-150.27,137.25-2.09,77.1,61.08,143.56,138.19,145.26,32.19,.71,62.03-9.41,86.14-26.95l150.26,133.2c6.44,5.71,16.61,1.14,16.61-7.47V9.48C499.66,4.25,495.42,0,490.18,0H249.83Z"></path></svg>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</template>