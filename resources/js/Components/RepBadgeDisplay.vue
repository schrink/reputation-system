<!-- resources/js/components/BadgeDisplay.vue -->
<template>
  <div
    class="badge-display"
    @mouseenter="highlightBadge"
    @mouseleave="resetBadge"
    @click="animateBadge"
    ref="badgeElement"
  >
    <BadgePreview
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
      size="medium"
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
      required: true,
    },
  },
  components: {
    BadgePreview,
  },
  methods: {
    highlightBadge() {
      anime({
        targets: this.$refs.badgeElement,
        scale: 1.05,
        duration: 300,
        easing: 'easeInOutQuad',
      });
    },
    resetBadge() {
      anime({
        targets: this.$refs.badgeElement,
        scale: 1,
        duration: 300,
        easing: 'easeInOutQuad',
      });
    },
    animateBadge() {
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
      // Example using canvas-confetti
      import('canvas-confetti').then((confetti) => {
        confetti.default({
          particleCount: 100,
          spread: 70,
          origin: { y: 0.6 },
        });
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
