import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export default function useCategoryColors() {
    const page = usePage();

    // Reference the shared `repScoreCategories` from Inertia shared data
    const repScoreCategories = computed(() => page.props.repScoreCategories);

    // Function to fetch color details by categoryId
    const getCategoryColors = (categoryId) => {
        // Convert categoryId to a number
        const numericCategoryId = Number(categoryId);
        const category = repScoreCategories.value.find(cat => cat.id === numericCategoryId);

        // Return default color if category not found or if `color`/`color_rgb` are missing
        return {
            color: category?.color || '#000000',       // Default to black if undefined
            color_rgb: category?.color_rgb || '0,0,0'  // Default to black RGB if undefined
        };
    };

    return {
        getCategoryColors
    };
}
