<template>
    <div :class="['badge-container', sizeClass]" ref="badgeContainer">
        <!-- Background SVG -->
        <div v-if="backgroundSvg" class="badge-background" v-html="backgroundSvg"></div>

        <!-- Figure SVG -->
        <div
            v-if="figureSvg"
            class="badge-figure"
            :style="figureStyle"
            v-html="figureSvg"
        ></div>

        <!-- Text Overlay -->
        <div class="badge-text" v-if="text" :style="textStyle">
            {{ text }}
        </div>
    </div>
</template>

<script>
import {usePage} from '@inertiajs/vue3';

const page = usePage();
export default {
    props: {
        backgroundId: [String, Number],
        figureId: [String, Number],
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
    data() {
        return {
            backgroundSvg: null,
            figureSvg: null,
        };
    },
    computed: {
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
                transform: `translate(-50%, -50%) scale(${this.figureScale / 100})`,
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
    mounted() {
        // Load SVG content with viewBox injection
        this.loadSvg(this.background, 'backgroundSvg', true); // Set width/height for background
        this.loadSvg(this.figure, 'figureSvg', false); // Do not set width/height for figure
    },
    methods: {
        async loadSvg(url, target, setWidthHeight = true) {
            try {
                const encodedUrl = encodeURIComponent(url);
                const secureUrl = `${page.props.domain}/fetch-svg?url=${encodedUrl}`;
                const response = await fetch(secureUrl);
                if (response.ok) {
                    let svgContent = await response.text();

                    // Remove existing width and height attributes
                    svgContent = svgContent.replace(/<svg[^>]*>/, (match) => {
                        return match
                            .replace(/width="[^"]*"/g, '')
                            .replace(/height="[^"]*"/g, '');
                    });

                    // Ensure viewBox is present
                    if (!svgContent.includes('viewBox')) {
                        // Inject a default viewBox if missing (adjust values as needed)
                        svgContent = svgContent.replace(
                            /<svg([^>]*?)>/,
                            '<svg$1 viewBox="0 0 100 100">'
                        );
                    }

                    if (setWidthHeight) {
                        // Add width and height attributes set to 100%
                        svgContent = svgContent.replace(
                            /<svg([^>]*)>/,
                            '<svg$1 width="100%" height="100%">'
                        );
                    }

                    this[target] = svgContent;
                } else {
                    console.error(`Failed to load SVG from ${secureUrl}`);
                }
            } catch (error) {
                console.error(`Error loading SVG: ${error}`);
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
    -webkit-width: -webkit-fill-available;
    width: 100%;
}

.badge-figure svg {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    display: block;
}

.badge-text {
    position: absolute;
}
</style>
