<script setup>
import { ref } from 'vue';

defineProps({
    setShowSearchBox: Function,
});

const query = ref('')
const awaitingSearchRequest = ref(false) // is there a pending search request
const results = ref([])

async function handleType(){
    
    results.value = []
    if(query.value === '') return // no query entered, nothing to search for
        
    
    try {
        awaitingSearchRequest.value = true;
        
        const res = await fetch('/api/documentation/search?query=' + query.value)
        const data = await res.json()
        results.value = data;
    } catch(e){
        console.log(e)
        results.value = []
    }
    finally{
        awaitingSearchRequest.value = false;
    }
}
</script>

<template>
    <div @click="setShowSearchBox(false)"
        class='text-black w-full fixed top-0 left-0 w-full h-full bg-black bg-opacity-35 z-[500] flex items-center justify-center xl:pt-40 xl:pb-32 xl:px-40 pt-20 pb-20'>

        <div class="w-[600px] bg-white rounded-xl h-[80vh] flex flex-col px-4 pt-5 pb-3" @click="(e)=>e.stopPropagation()">
            <div class="">
                <input 
                    @input="handleType"
                    v-model="query" 
                    type="text" name="query" placeholder="Search documentation"
                    class="inline-block w-full pl-3 pr-3 py-2">
            </div>

            <div class="relative flex-grow overflow-y-auto">
                <!-- if there are matches for the search query -->
                <ul v-if="results.length > 0" class="">
                    <li v-for="(item,index) in results" :key="index" class="bg-white hover:bg-gray-200 transition pl-2 pr-2 py-1">
                        <a :href="'/documentation/' + item.slug">
                            <div class="flex justify-between">
                                <span class="font-semibold text-lg">{{ item.title }}</span>
                                <span class='text-gray-500 text-xs'>{{'/' + item.slug }}</span>
                            </div>
                            <div class='text-gray-500 text-sm' v-html="item.content"></div>
                        </a>
                    </li>
                </ul>

                <!-- if there are no results (empty array) -->
                <div v-if="results.length <= 0 && query !== ''">
                    <p class="text-center mt-8">
                        <!-- ...but we're waiting for the search results: -->
                        <span v-if="awaitingSearchRequest === true">
                            Searching for "<span class="italic">{{ query }}</span>"...
                        </span>

                        <!-- ...but we're not waiting for search results (loaded complete, no match): -->
                        <span v-else="awaitingSearchRequest === false">
                            No results for "<span class="italic">{{ query }}</span>"
                        </span>
                    </p>
                </div>
            </div>


            <div class="text-black pt-3 text-right">Search made by Algolia</div>
        </div>
        
    </div>
</template>