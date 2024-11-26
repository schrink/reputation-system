<!-- resources/js/components/BadgePreview.vue -->
<template>
    <div :class="['badge-container', sizeClass]" ref="badgeContainer">
        <!-- Background Image -->
        <div class="badge-background">
            <img v-if="computedBackgroundUrl" :src="computedBackgroundUrl" alt="Background"/>
        </div>

        <!-- Figure Image -->
        <div
            class="badge-figure"
            :style="figureStyle"
        >
            <img v-if="computedFigureUrl" :src="computedFigureUrl" alt="Figure"/>
        </div>

        <!-- Text Overlay -->
        <div
            class="badge-text"
            v-if="text"
            :style="textStyle"
        >
            {{ text }}
        </div>
    </div>
</template>

<script>
export default {
    props: {
        backgroundId: [String, Number],
        figureId: [String, Number],
        backgrounds: Array,
        figures: Array,
        background: String,
        figure: String,
        text: String,
        size: {
            type: String,
            default: 'medium',
        },
        textPosition: {
            type: Object,
            default: () => ({x: 50, y: 50}),
        },
        figurePosition: {
            type: Number,
            default: 50,
        },
        figureScale: {
            type: Number,
            default: 100,
        },
        textColor: {
            type: String,
            default: '#FFFFFF', // Default white
        },
        textGlowColor: {
            type: String,
            default: '#FF0000', // Default red
        },
        textGlowAmount: {
            type: Number,
            default: 0,
        },
        textScale: {
            type: Number,
            default: 100,
        },
    },

    computed: {
        computedBackgroundUrl() {
            if (this.background) {
                return this.background;
            } else if (this.backgroundId && this.backgrounds) {
                const bg = this.backgrounds.find((item) => item.id == this.backgroundId);
                return bg ? bg.url : '';
            } else {
                return '';
            }
        },
        computedFigureUrl() {
            if (this.figure) {
                return this.figure;
            } else if (this.figureId && this.figures) {
                const fig = this.figures.find((item) => item.id == this.figureId);
                return fig ? fig.url : '';
            } else {
                return '';
            }
        },
        sizeClass() {
            return `badge-${this.size}`;
        },
        textStyle() {
            const scale = (this.textScale / 100) * this.baseFontSize;
            return {
                position: 'absolute',
                left: `${this.textPosition.x}%`,
                top: `${this.textPosition.y}%`,
                transform: `translate(-50%, -50%) scale(${this.textScale / 100})`,
                color: this.textColor,
                textAlign: 'center',
                textShadow: this.textGlowAmount
                    ? `0 0 ${this.textGlowAmount}px ${this.textGlowColor}`
                    : 'none',
                fontSize: `${scale}px`,
            };
        },
        figureStyle() {
            return {
                position: 'absolute',
                top: `${this.figurePosition}%`,
                left: '50%',
                transform: `translate(-50%, -50%)`, // Remove the scale from here
                width: '100%',
                height: '100%',
            };
        },
        baseFontSize() {
            switch (this.size) {
                case 'small':
                    return 8;
                case 'medium':
                    return 16;
                case 'large':
                    return 32;
                default:
                    return 16;
            }
        },
    },
};
</script>

<style scoped>
.badge-container {
    position: relative;
    user-select: none;
}

.badge-small {
    width: 50px;
    height: 50px;
}

.badge-medium {
    width: 120px;
    height: 120px;
}

.badge-large {
    width: 200px;
    height: 200px;
}

.badge-background {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
}

.badge-background svg {
    width: 100%;
    height: 100%;
}

.badge-figure {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 100%;
    height: 100%;
}

.badge-figure svg {
    width: 100%;
    height: 100%;
    display: block;
}

.badge-text {
    position: absolute;
}
</style>
