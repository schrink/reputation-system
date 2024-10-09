<!-- resources/js/components/BadgePreview.vue -->
<template>
  <div :class="['badge-container', sizeClass]" ref="badgeContainer">
    <!-- Background Image -->
    <div class="badge-background">
      <img v-if="computedBackgroundUrl" :src="computedBackgroundUrl" alt="Background" />
    </div>

    <!-- Figure Image -->
    <div class="badge-figure">
      <img v-if="computedFigureUrl" :src="computedFigureUrl" alt="Figure" />
    </div>

    <!-- Text Overlay -->
    <div
      class="badge-text"
      v-if="text"
      :style="textStyle"
      @mousedown="isTextDraggable ? startDrag : null"
      @touchstart="isTextDraggable ? startDrag : null"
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
      default: () => ({ x: 50, y: 50 }),
    },
    isTextDraggable: {
      type: Boolean,
      default: false,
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
      return {
        position: 'absolute',
        left: `${this.textPosition.x}%`,
        top: `${this.textPosition.y}%`,
        transform: 'translate(-50%, -50%)',
        cursor: this.isTextDraggable ? 'move' : 'default',
      };
    },
  },

  methods: {
    startDrag(event) {
      if (this.isTextDraggable) {
        event.preventDefault();
        this.isDragging = true;
        this.initDrag(event);
        document.addEventListener('mousemove', this.onDrag);
        document.addEventListener('mouseup', this.stopDrag);
        document.addEventListener('touchmove', this.onDrag);
        document.addEventListener('touchend', this.stopDrag);
      }
    },
    initDrag(event) {
      const rect = this.$refs.badgeContainer.getBoundingClientRect();
      if (event.touches) {
        this.startX = event.touches[0].clientX - rect.left;
        this.startY = event.touches[0].clientY - rect.top;
      } else {
        this.startX = event.clientX - rect.left;
        this.startY = event.clientY - rect.top;
      }
      this.containerWidth = rect.width;
      this.containerHeight = rect.height;
    },
    onDrag(event) {
      if (!this.isDragging) return;
      const rect = this.$refs.badgeContainer.getBoundingClientRect();
      let clientX, clientY;
      if (event.touches) {
        clientX = event.touches[0].clientX;
        clientY = event.touches[0].clientY;
      } else {
        clientX = event.clientX;
        clientY = event.clientY;
      }
      const deltaX = clientX - rect.left;
      const deltaY = clientY - rect.top;
      let xPercent = (deltaX / this.containerWidth) * 100;
      let yPercent = (deltaY / this.containerHeight) * 100;
      xPercent = Math.max(0, Math.min(100, xPercent));
      yPercent = Math.max(0, Math.min(100, yPercent));
      this.$emit('update-text-position', { x: xPercent, y: yPercent });
    },
    stopDrag() {
      this.isDragging = false;
      document.removeEventListener('mousemove', this.onDrag);
      document.removeEventListener('mouseup', this.stopDrag);
      document.removeEventListener('touchmove', this.onDrag);
      document.removeEventListener('touchend', this.stopDrag);
    },
  },

  data() {
    return {
      isDragging: false,
      startX: 0,
      startY: 0,
      containerWidth: 0,
      containerHeight: 0,
    };
  },
};
</script>

<style scoped>
.badge-container {
  position: relative;
  user-select: none;
}

.badge-small {
  width: 40px;
  height: 40px;
}

.badge-medium {
  width: 100px;
  height: 100px;
}

.badge-large {
  width: 200px;
  height: 200px;
}

.badge-background img,
.badge-figure img {
  position: absolute;
  width: 100%;
  height: 100%;
}

.badge-figure img {
  width: 50%;
  height: 50%;
  left: 25%;
  top: 25%;
  position: absolute;
}

.badge-text {
  position: absolute;
  font-size: 1em;
  color: #fff;
  text-align: center;
}
</style>
