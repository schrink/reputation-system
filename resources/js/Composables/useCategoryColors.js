import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export default function useCategoryColors() {
    const page = usePage();

    // Reference the shared `repScoreCategories` from Inertia shared data with null-safe access
    const repScoreCategories = computed(() => {
        const categories = page.props?.repScoreCategories;
        // Ensure we always return an array, even if data is missing
        return Array.isArray(categories) ? categories : [];
    });

    // Function to fetch color details by categoryId
    const getCategoryColors = (categoryId) => {
        // Handle null/undefined categoryId
        if (categoryId === null || categoryId === undefined || categoryId === '') {
            return {
                color: '#6366f1', // Default indigo color
                color_rgb: '99, 102, 241', // Default indigo RGB
                name: 'Default'
            };
        }
        
        // Convert categoryId to a number
        const numericCategoryId = Number(categoryId);
        
        // Handle invalid number conversion
        if (isNaN(numericCategoryId) || numericCategoryId <= 0) {
            return {
                color: '#6366f1', // Default indigo color
                color_rgb: '99, 102, 241', // Default indigo RGB
                name: 'Default'
            };
        }
        
        // Null-safe access to categories array
        const categories = repScoreCategories.value;
        if (!categories || categories.length === 0) {
            // Return default values if no categories are available
            return {
                color: '#6366f1', // Default indigo color
                color_rgb: '99, 102, 241', // Default indigo RGB
                name: 'Default'
            };
        }
        
        const category = categories.find(cat => cat?.id === numericCategoryId);

        return {
            color: category?.color || '#6366f1',
            color_rgb: category?.color_rgb || '99, 102, 241',
            name: category?.name || 'Default'
        };
    };

    return {
        getCategoryColors
    };
}
