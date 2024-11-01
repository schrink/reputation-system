<template>
    <div>
        <input type="file" @change="handleFileChange" class="w-full p-2" />
        <div v-if="imageUrl" class="mt-2">
            <img :src="imageUrl" alt="Preview" class="max-w-full h-auto rounded" />
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const emit = defineEmits(['update:modelValue']);
const imageUrl = ref(null);

const handleFileChange = (event) => {
    const file = event.target.files[0];
    emit('update:modelValue', file);

    if (file) {
        imageUrl.value = URL.createObjectURL(file);
    }
};

// Clean up URL object when component is unmounted
onUnmounted(() => {
    if (imageUrl.value) URL.revokeObjectURL(imageUrl.value);
});
</script>
