<template>
    <div class="badge-container">
        <BadgePreview
            :background="badgeData.background_url"
            :figure="badgeData.figure_url"
            :text="badgeData.text"
            :text-position="computedTextPosition"
            :figure-position="computedFigurePosition"
            :figure-scale="computedFigureScale"
            :text-color="badgeData.text_color"
            :text-glow-color="badgeData.text_glow_color"
            :text-glow-amount="computedTextGlowAmount"
            :text-scale="computedTextScale"
            size="large"
        />
    </div>
</template>

<script>
import BadgePreview from '@/Components/BadgePreview.vue';

export default {
    props: {
        badgeData: {
            type: Object,
            required: true
        },
        backgrounds: Array, // Pass available background URLs if needed
        figures: Array // Pass available figure URLs if needed
    },
    mounted() {
        console.log(this.badgeData);
    },
    components: {
        BadgePreview,
    },
    computed: {
        computedBackgroundUrl() {
            // Assuming backgrounds array is passed in and contains accessible URLs
            const background = this.backgrounds.find(item => item.id == this.badgeData.background_id);
            return background ? background.url : '';
        },
        computedFigureUrl() {
            const figure = this.figures.find(item => item.id == this.badgeData.figure_id);
            return figure ? figure.url : '';
        },
        computedTextPosition() {
            return {
                x: parseInt(this.badgeData.text_position.x, 10),
                y: parseInt(this.badgeData.text_position.y, 10)
            };
        },
        computedFigurePosition() {
            return parseInt(this.badgeData.figure_position, 10);
        },
        computedFigureScale() {
            return parseInt(this.badgeData.figure_scale, 10);
        },
        computedTextGlowAmount() {
            return parseInt(this.badgeData.text_glow_amount, 10);
        },
        computedTextScale() {
            return parseInt(this.badgeData.text_scale, 10);
        },
    }
};
</script>

<style scoped>
.badge-container {
    background: transparent;
    position: relative;
    user-select: none;
}
</style>
