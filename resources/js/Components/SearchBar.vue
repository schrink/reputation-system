<script setup>
import { ref } from 'vue';

defineProps({
    setShowSearchBox: Function,
});

const query = ref('')
const results = ref([])

async function handleType(){
    
    if(query.value === ''){
        results.value = []
    } else {
        
        // some search should happen here, we fetch the results and package like this array:
        try {
            const res = await fetch('/api/documentation/search?query=' + query.value)
        const data = await res.json()
        results.value = data;
        } catch(e){
            console.log(e)
            results.value = []
        }
    }
}
</script>

<template>
    <div @click="setShowSearchBox(false)"
        class='text-black w-full fixed top-0 left-0 w-full h-full bg-black bg-opacity-35 z-[500] flex items-center justify-center'>

        <div class="w-[600px] bg-white rounded-xl overflow-hidden h-[80vh] border-box py-4">
            <div class="ml-4 mr-5">
                <input 
                    @input="handleType"
                    @click="(e)=>e.stopPropagation()" 
                    v-model="query" 
                    type="text" name="query" placeholder="Search documentation"
                    class="inline-block w-full pl-3 pr-3 py-2">
            </div>

            <!-- TODO - fix this height setting. 
                Also, if there is no overflow, we should add padding of scrollbar to be there anyway
            -->
            <ul v-if="results.length > 0" class="overflow-y-auto max-h-[70vh] pt-1 ml-4">
                <li v-for="(item,index) in results" :key="index" class="py-1 px-2 bg-white hover:bg-gray-200 transition">
                    <a :href="'/documentation/' + item.slug" @click="(e)=>e.stopPropagation()">
                        <div class="flex justify-between">
                            <span class="font-semibold text-lg">{{ item.title }}</span>
                            <span class='text-gray-500 text-xs'>{{'/' + item.slug }}</span>
                        </div>
                        <div class='text-gray-500 text-sm' v-html="item.content"></div>
                        <!-- <div class='text-gray-500 text-sm'>Article on how to do something</div> -->
                    </a>
                </li>
            </ul>

            <div v-if="results.length <= 0 && query !== ''">
                <p class="text-center mt-8">No results for "<span class="italic">{{ query }}</span>"</p>
            </div>
        </div>
        
    </div>
</template>