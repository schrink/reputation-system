<template>
    <div
        class="badge-display"
        ref="badgeElement"
        v-if="badgeData"
        v-on="boundEvents"
    >
        <BadgePreview
            ref="badgePreview"
            :background="computedBadgeData.background"
            :figure="computedBadgeData.figure"
            :text="computedBadgeData.text"
            :text-position="computedBadgeData.text_position"
            :figure-position="computedBadgeData.figure_position"
            :figure-scale="computedBadgeData.figure_scale"
            :text-color="computedBadgeData.text_color"
            :text-glow-color="computedBadgeData.text_glow_color"
            :text-glow-amount="computedBadgeData.text_glow_amount"
            :text-scale="computedBadgeData.text_scale"
            :size="size"
            :class="cssclass"
        />
    </div>
</template>

<script>
import {nextTick} from "vue";
import BadgePreview from './BadgePreview.vue';
import anime from 'animejs';

export default {
    props: {
        badgeData: {
            type: Object,
            required: false,
            default: () => ({}),
        },
        size: {
            type: String,
            required: false,
            default: 'large',
        },
        animations: {
            type: Object,
            required: false,
            default: () => ({}),
        },
        cssclass: {
            type: String,
            required: false,
            default: 'cursor-pointer',
        },
    },
    components: {
        BadgePreview,
    },
    data() {
        return {
            isAnimating: false,
        };
    },
    mounted() {
        setTimeout(() => {
            if (this.animations.mounted && typeof this[this.animations.mounted] === 'function') {
                this[this.animations.mounted]();
            }
        }, 200);
    },
    computed: {
        computedBadgeData() {
            return {
                background: this.badgeData.background || 'path/to/default/background.svg',
                figure: this.badgeData.figure || 'path/to/default/figure.svg',
                text: this.badgeData.text || '',
                text_position: this.badgeData.text_position || {x: 50, y: 50},
                figure_position: this.badgeData.figure_position || 50,
                figure_scale: this.badgeData.figure_scale || 100,
                text_color: this.badgeData.text_color || '#FFFFFF',
                text_glow_color: this.badgeData.text_glow_color || '#FF0000',
                text_glow_amount: this.badgeData.text_glow_amount || 10,
                text_scale: this.badgeData.text_scale || 100,
            };
        },
        boundEvents() {
            const events = {};
            for (const [event, method] of Object.entries(this.animations)) {
                events[event] = () => this.runAnimation(event);
            }
            return events;
        },
    },
    methods: {
        runAnimation(event) {
            if (this.isAnimating) return;
            const animationMethod = this.animations[event];
            if (animationMethod && typeof this[animationMethod] === 'function') {
                this[animationMethod]();
            }
        },
        highlightBadge() {
            if (this.isAnimating) return;
            this.isAnimating = true;
            anime({
                targets: this.$refs.badgeElement,
                rotateY: '360deg',
                duration: 300,
                easing: 'spring(1, 50, 100, 0)',
                complete: () => {
                    this.resetBadge();
                    this.isAnimating = false;
                },
            });
        },
        resetBadge() {
            anime({
                targets: this.$refs.badgeElement,
                scale: 1,
                rotateY: '0deg',
                duration: 1,
                easing: 'easeInOutExpo',
            });
        },
        animateBadge() {
            if (this.isAnimating) return;
            this.isAnimating = true;
            anime({
                targets: this.$refs.badgeElement,
                rotateY: '1turn',
                scale: [0.8, 1],
                duration: 1000,
                easing: 'easeInOutExpo',
                complete: () => {
                    this.launchConfetti();
                    this.isAnimating = false;
                },
            });
        },
        launchConfetti() {
            import('canvas-confetti').then((confetti) => {
                confetti.default({
                    particleCount: 100,
                    spread: 70,
                    origin: {y: 0.6},
                });
            });
        },
        drawAnimate() {
            if (this.isAnimating) return;
            this.isAnimating = true;
             console.log('Animation triggered');

            this.$refs.badgePreview.$nextTick(() => {
                const badgePreview = this.$refs.badgePreview;
                const svgElements = badgePreview.$el.querySelectorAll('svg');
                const textElement = badgePreview.$el.querySelector('.badge-text');
                if (textElement) {
                    textElement.style.opacity = '0';
                }
                let maxAnimationEndTime = 0;
                    this.launchConfetti();
                svgElements.forEach((svgElement) => {
                    const paths = svgElement.querySelectorAll('path');
                    paths.forEach((path) => {
                        path.setAttribute('data-original-fill', path.getAttribute('fill') || '');
                        path.setAttribute('data-original-stroke', path.getAttribute('stroke') || '');
                        path.setAttribute('fill', 'none');
                        path.setAttribute('stroke', path.getAttribute('stroke') || '#fff');
                        path.setAttribute('stroke-width', path.getAttribute('stroke-width') || '1');
                        path.style.opacity = '1';
                    });
                    const animationDuration = 1500;
                    const pathDelay = 200;
                    const svgAnimationTime = animationDuration + pathDelay * (paths.length - 1);
                    maxAnimationEndTime = Math.max(maxAnimationEndTime, svgAnimationTime);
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
                            anime({
                                targets: paths,
                                opacity: [1, 0],
                                duration: 500,
                                easing: 'linear',
                                complete: () => {
                                    paths.forEach((path) => {
                                        const originalFill = path.getAttribute('data-original-fill');
                                        const originalStroke = path.getAttribute('data-original-stroke');
                                        path.setAttribute('fill', originalFill);
                                        path.setAttribute('stroke', originalStroke);
                                        path.removeAttribute('data-original-fill');
                                        path.removeAttribute('data-original-stroke');
                                        path.style.strokeDasharray = '';
                                        path.style.strokeDashoffset = '';
                                        path.style.opacity = '';
                                    });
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
                const totalDelay = maxAnimationEndTime + 500;
                if (textElement) {
                    anime({
                        targets: textElement,
                        opacity: [0, 1],
                        duration: 500,
                        easing: 'linear',
                        delay: totalDelay,
                        complete: () => {
                            this.isAnimating = false;
                        },
                    });
                } else {
                    this.isAnimating = false;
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
