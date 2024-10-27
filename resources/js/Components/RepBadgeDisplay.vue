<template>
    <div
        class="badge-display"
        @mouseenter="badgeData ? highlightBadge : null"
        @mouseleave="badgeData ? resetBadge : null"
        @click="badgeData ? drawAnimate : null"
        @dblclick="badgeData ? drawAnimate : null"
        ref="badgeElement"
        v-if="badgeData"
    >
        <BadgePreview
            ref="badgePreview"
            v-if="badgeData"
            :background="badgeData.background"
            :figure="badgeData.figure"
            :text="badgeData.text"
            :text-position="badgeData.text_position"
            :figure-position="badgeData.figure_position"
            :figure-scale="badgeData.figure_scale"
            :text-color="badgeData.text_color"
            :text-glow-color="badgeData.text_glow_color"
            :text-glow-amount="badgeData.text_glow_amount"
            :text-scale="badgeData.text_scale"
            size="large"
        />
    </div>
</template>

<script>
import BadgePreview from './BadgePreview.vue';
import anime from 'animejs';

export default {
    props: {
        badgeData: {
            type: Object,
            required: false,
            default: null, // default to null to indicate no badgeData is available
        },
    },
    components: {
        BadgePreview,
    },
    methods: {
        highlightBadge() {
            if (!this.badgeData) return; // Guard clause to prevent errors if badgeData is missing
            anime({
                targets: this.$refs.badgeElement,
                scale: 1.05,
                duration: 300,
                easing: 'easeInOutQuad',
            });
        },
        resetBadge() {
            if (!this.badgeData) return; // Guard clause to prevent errors if badgeData is missing
            anime({
                targets: this.$refs.badgeElement,
                scale: 1,
                duration: 300,
                easing: 'easeInOutQuad',
            });
        },
        animateBadge() {
            if (!this.badgeData) return; // Guard clause to prevent errors if badgeData is missing
            anime({
                targets: this.$refs.badgeElement,
                rotateY: '1turn',
                scale: [0.8, 1],
                duration: 1000,
                easing: 'easeInOutExpo',
                complete: () => {
                    this.launchConfetti();
                },
            });
        },
        launchConfetti() {
            if (!this.badgeData) return; // Guard clause to prevent errors if badgeData is missing
            import('canvas-confetti').then((confetti) => {
                confetti.default({
                    particleCount: 100,
                    spread: 70,
                    origin: {y: 0.6},
                });
            });
        },
        drawAnimate() {
            if (!this.badgeData) return; // Guard clause to prevent errors if badgeData is missing

            // Ensure the SVGs have been loaded
            this.$refs.badgePreview.$nextTick(() => {
                const badgePreview = this.$refs.badgePreview;
                if (!badgePreview) return; // Guard in case badgePreview is not present

                const svgElements = badgePreview.$el.querySelectorAll('svg');

                if (svgElements.length === 0) {
                    console.error('SVG elements not found');
                    return;
                }

                // Hide the text initially
                const textElement = badgePreview.$el.querySelector('.badge-text');
                if (textElement) {
                    textElement.style.opacity = '0';
                }

                // Variables to calculate total animation duration
                let maxAnimationEndTime = 0;

                svgElements.forEach((svgElement) => {
                    const paths = svgElement.querySelectorAll('path');

                    if (paths.length === 0) {
                        console.error('No SVG paths found for animation');
                        return;
                    }

                    paths.forEach((path) => {
                        // Store original fill and stroke
                        path.setAttribute('data-original-fill', path.getAttribute('fill') || '');
                        path.setAttribute('data-original-stroke', path.getAttribute('stroke') || '');
                        // Set fill to none and stroke to white
                        path.setAttribute('fill', 'none');
                        path.setAttribute('stroke', path.getAttribute('stroke') || '#fff');
                        path.setAttribute('stroke-width', path.getAttribute('stroke-width') || '1');
                        // Ensure opacity is 1
                        path.style.opacity = '1';
                    });

                    const animationDuration = 1500;
                    const pathDelay = 200;

                    // Calculate total duration for this SVG's paths
                    const svgAnimationTime = animationDuration + pathDelay * (paths.length - 1);

                    // Update max animation end time
                    maxAnimationEndTime = Math.max(maxAnimationEndTime, svgAnimationTime);

                    // Animate the drawing of paths
                    anime({
                        targets: paths,
                        strokeDasharray: [anime.setDashoffset, 0],
                        strokeDashoffset: [anime.setDashoffset, 0],
                        easing: 'easeInOutSine',
                        duration: animationDuration,
                        delay: (el, i) => i * pathDelay,
                        direction: 'normal',
                        loop: false,
                        complete: () => {
                            // After drawing animation completes, fade out the strokes
                            anime({
                                targets: paths,
                                opacity: [1, 0],
                                duration: 500,
                                easing: 'linear',
                                complete: () => {
                                    paths.forEach((path) => {
                                        // Restore original fill and stroke
                                        const originalFill = path.getAttribute('data-original-fill');
                                        const originalStroke = path.getAttribute('data-original-stroke');
                                        path.setAttribute('fill', originalFill);
                                        path.setAttribute('stroke', originalStroke);
                                        // Clean up data attributes
                                        path.removeAttribute('data-original-fill');
                                        path.removeAttribute('data-original-stroke');
                                        // Remove strokeDasharray and strokeDashoffset
                                        path.style.strokeDasharray = '';
                                        path.style.strokeDashoffset = '';
                                        // Reset opacity
                                        path.style.opacity = '';
                                    });

                                    // Fade in the fills
                                    anime({
                                        targets: paths,
                                        opacity: [0, 1],
                                        duration: 500,
                                        easing: 'linear',
                                    });
                                },
                            });
                        },
                    });
                });

                // After all animations are complete, fade in the text
                // Delay is the maximum animation time plus the fade durations
                const totalDelay = maxAnimationEndTime + 500; // 500ms for strokes fade-out
                if (textElement) {
                    anime({
                        targets: textElement,
                        opacity: [0, 1],
                        duration: 500,
                        easing: 'linear',
                        delay: totalDelay,
                    });
                }
            });
        },
    },
};
</script>

<style scoped>
.badge-display {
    display: inline-block;
}
</style>
