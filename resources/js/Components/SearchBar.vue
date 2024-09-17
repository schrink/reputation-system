<script setup>
import { ref } from 'vue';

const query = ref('')

const results = ref([])
const isTyping = ref(false)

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
    <div class='text-black w-full relative'>
        <div class='pl-2 pr-2 pt-2'>
            <input @input="handleType" v-model="query" class="inline-block border-box w-full" type="text" name="query" placeholder="Search documentation">
        </div>

        <div class="absolute w-full pr-2 pl-2 z-[50]">
            <ul v-if="results.length > 0" class="w-[100%] border-box border border-slate-500">
                <li v-for="(item,index) in results" :key="index" class="py-1 px-2 bg-white hover:bg-gray-200 transition">
                    <a :href="'/documentation/' + item.slug">
                        <div class="flex justify-between">
                            <span class="font-semibold text-lg">{{ item.title }}</span>
                            <span class='text-gray-500 text-xs'>{{'/' + item.slug }}</span>
                        </div>
                        <div class='text-gray-500 text-sm'>{{ item.content }}</div>
                        <!-- <div class='text-gray-500 text-sm'>Article on how to do something</div> -->
                    </a>
                </li>
            </ul>
        </div>

    </div>
</template>