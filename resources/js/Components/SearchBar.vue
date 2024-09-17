<script setup>
import { ref } from 'vue';

const query = ref('')

const results = ref([])

function handleType(){
    if(query.value === ''){
        results.value = []
    } else {
        
        // some search should happen here, we fetch the results and package like this array:

        results.value = [
            {
                title: "some page",
                content: "this is some content where...",
                slug: "/stake-pool-operators"
            },
            {
                title: "some page 2",
                content: "this is some content where 2...",
                slug: "/stake-pool-operators"
            },
            {
                title: "some page 3",
                content: "this is some content where 3...",
                slug: "/stake-pool-operators"
            },
        ]
    }
}
</script>

<template>
    <div class='text-black w-full relative'>
        <div class='pl-2 pr-2 pt-2'>
            <input @input="handleType" v-model="query" class="inline-block border-box w-full" type="text" name="query" placeholder="Search documentation">
        </div>
        
        <div class="absolute w-full pr-2 pl-2">
            <ul v-if="results.length > 0" class="w-[100%] border-box border border-red-500 bg-white">
                <li v-for="(item,index) in results" :key="index" class="py-1 px-2">
                    <a :href="'/documentation' + item.slug">
                        <div class="flex justify-between">
                            <span class="font-semibold text-lg">{{ item.title }}</span>
                            <span class='text-gray-500 text-xs'>{{ item.slug }}</span>
                        </div>
                        <div class='text-gray-500 text-sm'>{{ item.content }}</div>
                    </a>
                </li>
            </ul>
        </div>

    </div>
</template>