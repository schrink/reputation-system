<script setup>
import { onMounted, onBeforeUnmount, useTemplateRef, watch, ref } from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';

const props = defineProps({
    sortOptions: Array,
    categoryColor: String,
    selectedSort: String
})

const emit = defineEmits([
    'closeSortByOptionsMobile',
    'updateSelectedSort'
]);

const internalSelectedSort = ref(props.selectedSort) // necessary, as v-model on props.selectedSort is not correct (props are read-only)

const sortByContent = useTemplateRef('sort-by-content') // content within the div overlaying the page

/** Click handler added to the body on mount of this component.
 * Used to close hide this component, when clicking outside of box with content (overlay shadow) */
const handleBodyClick = (event) => {
  if (sortByContent.value && !sortByContent.value.contains(event.target)) {
    emit('closeSortByOptionsMobile')
  }
};

// prevent body scroll, and add click event listener on mount
onMounted(() => {
    document.body.classList.add('overflow-hidden')
    setTimeout(() => {
        document.addEventListener('click', handleBodyClick);
    }, 100)
    
});

// re-enable body scroll, and remove click event listener
onBeforeUnmount(() => {
    document.body.classList.remove('overflow-hidden')
    document.removeEventListener('click', handleBodyClick);
});
</script>

<template>
    <div class="fixed bottom-0 left-0 w-full h-screen bg-black z-[998] bg-opacity-40">
        <div ref="sort-by-content" class=" w-full fixed left-0 bottom-0 mt-0 text-white z-50">
            
            <!-- content in here -->
            <div class="bg-[#1B1B1B] p-6 rounded-lg border-[#353535] border shadow-lg z-50 pb-[80px]">
                <div class="text-white font-geist text-20 font-medium leading-7 mb-[30px]">Sort By</div>
                <div v-for="option in props.sortOptions" :key="option.value" class="flex items-center space-x-[12px] my-[20px]">
                    <input 
                        type="radio" 
                        :value="option.value" 
                        :id="option.value" 
                        name="sortOptions" 
                        v-model="internalSelectedSort" 
                        @change="()=> emit('updateSelectedSort',option.value)"
                    />
                    <label :for="option.value" class="text-[14px] cursor-pointer">{{ option.label }}</label>
                </div>

                <RepPrimaryButton
                    class="w-full justify-center mt-[38px]"
                    :color="categoryColor"
                    @click="()=>emit('closeSortByOptionsMobile')"
                >
                    Close
                </RepPrimaryButton>

            </div>

        </div>
    </div>
</template>
<style scoped>
input[type="radio"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    width: 20px;
    height: 20px;
    border-radius: 100px;
    outline: none;
    transition: background-color 0.2s;
    cursor: pointer;
    --tw-ring-color: none !important;
    border: 1px solid #353535;
    background-color: transparent;
}
input[type="radio"]:checked {
    background-color: #22c55e;
    border-color: #22c55e;
}
</style>