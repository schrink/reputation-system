<template>
  <div class="intergalactic-feed-widget">
    <!-- Hardware frame with bolts and metallic texture -->
    <div class="hardware-frame">
      <div class="bolt top-left"></div>
      <div class="bolt top-right"></div>
      <div class="bolt bottom-left"></div>
      <div class="bolt bottom-right"></div>

      <!-- Status lights -->
      <div class="status-lights">
        <div class="status-light blink-slow"></div>
        <div class="status-light blink-medium"></div>
        <div class="status-light blink-fast"></div>
      </div>

      <!-- Screen bezel with power indicator -->
      <div class="screen-bezel">
        <div class="power-indicator active"></div>
        <div class="model-number">FEED-1701-D</div>
      </div>

      <!-- Screen with glare effect -->
      <div class="screen">
        <div class="screen-glare"></div>

        <!-- Widget header -->
        <div class="widget-header">
          <div class="title-section">
            <h2 class="widget-title">GALACTIC INTEL FEED</h2>
            <div class="stardate">STARDATE <span class="glow-text">{{ stardate }}</span></div>
          </div>
          <div class="status-indicator" :class="'green'">
            <span v-if="isLoading" class="loading-indicator"></span>
            <span v-else>ACTIVE</span>
          </div>
        </div>

        <!-- Feed content -->
        <div class="feed-content">
          <div
            v-for="(feed, index) in feeds"
            :key="index"
            class="feed-item"
            :class="{ 'new': feed.isNew }"
          >
            <div class="feed-icon">
              <component :is="feed.icon" :class="feed.iconColor" />
            </div>
            <div class="feed-details">
              <div class="feed-message">
                <span class="officer">{{ feed.officer }}</span>
                <span class="action">{{ feed.action }}</span>
              </div>
              <div class="feed-time">{{ feed.time }}</div>
            </div>
          </div>
        </div>

        <!-- Status bar -->
        <div class="status-bar">
          <div class="status-item">
            <Radio class="status-icon pulse" />
            <span class="status-text">LIVE FEED</span>
          </div>
          <div class="status-item">
            <Shield class="status-icon" />
            <span class="status-text">ENCRYPTED</span>
          </div>
        </div>

        <!-- Interface scanlines effect -->
        <div class="scanlines"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import {
  Zap,
  LifeBuoy,
  Users,
  Award,
  AlertCircle,
  Radio,
  Shield,
  Orbit
} from 'lucide-vue-next';
import useEpoch from '../../../Composables/useEpoch';

// Use the epoch composable to get the stardate
const { stardate, isLoading, error } = useEpoch();

const feeds = ref([
  {
    icon: Orbit,
    iconColor: 'text-[#e63946]',
    officer: "Cmdr. Aya",
    action: "Finished 'Data Relay Quest'",
    time: "12:42",
    isNew: true
  },
  {
    icon: Zap,
    iconColor: 'text-[#f4a261]',
    officer: "Capt. Orion",
    action: "Transmitted 2 log entries",
    time: "12:38",
    isNew: true
  },
  {
    icon: LifeBuoy,
    iconColor: 'text-[#e63946]',
    officer: "Lt. Nova",
    action: "Received 3 Hails",
    time: "12:35",
    isNew: true
  },
  {
    icon: Users,
    iconColor: 'text-[#35c2d3]',
    officer: "USS Vega <> Starcruiser Kilo",
    action: "Hail acknowledged",
    time: "12:30",
    isNew: false
  },
  {
    icon: Award,
    iconColor: 'text-[#f4a261]',
    officer: "Cmdr. Lyra",
    action: "received badge from Capt. Elan",
    time: "12:22",
    isNew: false
  },
  {
    icon: AlertCircle,
    iconColor: 'text-[#2a9d8f]',
    officer: "Science Officer T'Lar",
    action: "Anomaly analysis complete",
    time: "12:15",
    isNew: false
  }
]);
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&display=swap');

.intergalactic-feed-widget {
  width: 100%;
  height: 419px;
  margin: 0 auto;
  font-family: 'Arial', sans-serif;
}

.hardware-frame {
  background: linear-gradient(145deg, #2a2a2a, #1a1a1a);
  border-radius: 8px;
  padding: 12px;
  /* box-shadow: 0 10px 20px rgba(0, 0, 0, 0.5), 0 0 30px rgba(230, 57, 70, 0.2); */
  position: relative;
  border: 1px solid #333;
  height: 100%;
}

/* Bolts in corners */
.bolt {
  position: absolute;
  width: 12px;
  height: 12px;
  background: radial-gradient(circle at center, #666, #444);
  border-radius: 50%;
  box-shadow: inset 0 0 2px rgba(0, 0, 0, 0.8);
  z-index: 10;
}

.bolt::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 6px;
  height: 1px;
  background-color: #222;
  box-shadow: 0 0 1px rgba(255, 255, 255, 0.3);
}

.top-left {
  top: 6px;
  left: 6px;
}

.top-right {
  top: 6px;
  right: 6px;
}

.bottom-left {
  bottom: 6px;
  left: 6px;
}

.bottom-right {
  bottom: 6px;
  right: 6px;
}

/* Status lights */
.status-lights {
  position: absolute;
  top: 12px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 8px;
}

.status-light {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background-color: #333;
  box-shadow: 0 0 2px rgba(0, 0, 0, 0.5);
}

.status-light.blink-slow {
  background-color: #2a9d8f;
  box-shadow: 0 0 8px #2a9d8f;
  animation: blink 3s infinite;
}

.status-light.blink-medium {
  background-color: #f4a261;
  box-shadow: 0 0 8px #f4a261;
  animation: blink 1.5s infinite;
}

.status-light.blink-fast {
  background-color: #e63946;
  box-shadow: 0 0 8px #e63946;
  animation: blink 0.7s infinite;
}

@keyframes blink {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.3; }
}

.screen-bezel {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 10px 5px;
  border-bottom: 2px solid #333;
  margin-bottom: 8px;
}

.power-indicator {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #333;
  box-shadow: 0 0 2px rgba(0, 0, 0, 0.5);
  transition: all 0.3s;
}

.power-indicator.active {
  background-color: #e63946;
  box-shadow: 0 0 8px #e63946;
}

.model-number {
  font-size: 10px;
  color: #666;
  font-family: 'Orbitron', monospace;
}

.screen {
  background-color: #121212;
  border-radius: 4px;
  padding: 15px;
  position: relative;
  overflow: hidden;
  border: 1px solid #333;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.8);
  height: calc(100% - 30px);
  display: flex;
  flex-direction: column;
}

.screen-glare {
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0) 70%);
  pointer-events: none;
  z-index: 5;
}

.widget-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
  border-bottom: 1px solid #333;
  padding-bottom: 10px;
}

.title-section {
  display: flex;
  flex-direction: column;
}

.widget-title {
  font-family: 'Orbitron', sans-serif;
  font-size: 16px;
  font-weight: 700;
  color: #e63946;
  margin: 0;
  text-shadow: 0 0 10px rgba(230, 57, 70, 0.7);
  letter-spacing: 1px;
}

.stardate {
  font-size: 12px;
  color: #999;
  margin-top: 2px;
  font-family: 'Orbitron', sans-serif;
  letter-spacing: 0.5px;
}

.glow-text {
  color: #f4a261;
  text-shadow: 0 0 5px rgba(244, 162, 97, 0.7);
}

.status-indicator {
  font-family: 'Orbitron', sans-serif;
  font-size: 12px;
  font-weight: bold;
  padding: 4px 8px;
  border-radius: 3px;
  background-color: #333;
  letter-spacing: 0.5px;
}

.status-indicator.green {
  background-color: #2a9d8f;
  color: #121212;
  box-shadow: 0 0 10px rgba(42, 157, 143, 0.7);
}

.loading-indicator {
  display: inline-block;
  width: 10px;
  height: 10px;
  border: 2px solid rgba(18, 18, 18, 0.3);
  border-radius: 50%;
  border-top-color: #121212;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Feed content */
.feed-content {
  flex: 1;
  overflow-y: auto;
  margin: -5px;
  padding: 5px;
}

.feed-content::-webkit-scrollbar {
  width: 4px;
}

.feed-content::-webkit-scrollbar-track {
  background: #1a1a1a;
}

.feed-content::-webkit-scrollbar-thumb {
  background: #333;
  border-radius: 2px;
}

.feed-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 8px;
  border-bottom: 1px solid #1a1a1a;
  transition: background-color 0.3s;
}

.feed-item.new {
  background-color: #1a1a1a;
}

.feed-icon {
  width: 16px;
  height: 16px;
  margin-top: 2px;
}

.feed-details {
  flex: 1;
}

.feed-message {
  font-family: 'Orbitron', sans-serif;
  font-size: 11px;
  color: #ccc;
  line-height: 1.4;
}

.officer {
  color: #666;
  margin-right: 4px;
}

.feed-time {
  font-family: 'Orbitron', sans-serif;
  font-size: 10px;
  color: #444;
  margin-top: 2px;
}

/* Status bar */
.status-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 10px;
  border-top: 1px solid #333;
  margin-top: 10px;
}

.status-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

.status-icon {
  width: 14px;
  height: 14px;
  color: #2a9d8f;
}

.status-icon.pulse {
  animation: pulse 2s infinite;
}

.status-text {
  font-family: 'Orbitron', sans-serif;
  font-size: 10px;
  color: #2a9d8f;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Scanlines effect */
.scanlines {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(
    to bottom,
    rgba(255, 255, 255, 0.03) 50%,
    rgba(0, 0, 0, 0.03) 50%
  );
  background-size: 100% 4px;
  pointer-events: none;
  z-index: 2;
  opacity: 0.3;
}

@keyframes flicker {
  0% { opacity: 0.97; }
  5% { opacity: 0.95; }
  10% { opacity: 0.97; }
  15% { opacity: 0.95; }
  20% { opacity: 0.97; }
  25% { opacity: 0.95; }
  30% { opacity: 0.97; }
  35% { opacity: 0.95; }
  40% { opacity: 0.97; }
  45% { opacity: 0.95; }
  50% { opacity: 0.97; }
  55% { opacity: 0.95; }
  60% { opacity: 0.97; }
  65% { opacity: 0.95; }
  70% { opacity: 0.97; }
  75% { opacity: 0.95; }
  80% { opacity: 0.97; }
  85% { opacity: 0.95; }
  90% { opacity: 0.97; }
  95% { opacity: 0.95; }
  100% { opacity: 0.97; }
}

.screen::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(18, 18, 18, 0.03);
  z-index: 3;
  pointer-events: none;
  animation: flicker 0.15s infinite;
}
</style>
