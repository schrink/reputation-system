<!-- resources/js/components/FormField.vue -->
<template>
  <DefaultField :field="field" :errors="errors">
    <template #field>
      <!-- Background Selection -->
      <div class="form-group">
        <label class="form-label">{{ __('Select Background') }}:</label>
        <div class="thumbnail-grid">
          <div
            v-for="(bg, index) in paginatedBackgrounds"
            :key="bg.id"
            :class="['thumbnail', { selected: selectedBackground === bg.id }]"
            @click="selectBackground(bg.id)"
          >
            <img :src="bg.url" :alt="bg.name" />
          </div>
        </div>
        <div class="pagination-controls" v-if="backgrounds.length > itemsPerPage">
          <button @click="prevBackgroundPage" :disabled="backgroundPage === 1">Prev</button>
          <span>{{ backgroundPage }} / {{ totalBackgroundPages }}</span>
          <button @click="nextBackgroundPage" :disabled="backgroundPage === totalBackgroundPages">Next</button>
        </div>
      </div>

      <!-- Figure Selection -->
      <div class="form-group">
        <label class="form-label">{{ __('Select Figure') }}:</label>
        <div class="thumbnail-grid">
          <div
            v-for="(fig, index) in paginatedFigures"
            :key="fig.id"
            :class="['thumbnail', { selected: selectedFigure === fig.id }]"
            @click="selectFigure(fig.id)"
          >
            <img :src="fig.url" :alt="fig.name" />
          </div>
        </div>
        <div class="pagination-controls" v-if="figures.length > itemsPerPage">
          <button @click="prevFigurePage" :disabled="figurePage === 1">Prev</button>
          <span>{{ figurePage }} / {{ totalFigurePages }}</span>
          <button @click="nextFigurePage" :disabled="figurePage === totalFigurePages">Next</button>
        </div>
      </div>

      <!-- Text Input -->
      <div class="form-group">
        <label class="form-label">{{ __('Text/Number') }}:</label>
        <input
          type="text"
          v-model="badgeText"
          maxlength="5"
          class="w-full form-control form-input"
          :class="errorClasses"
          @input="updateValue"
        />

        <!-- Display validation errors -->
        <p v-if="hasError" class="my-2 text-danger">
          {{ firstError }}
        </p>
      </div>

        <!-- Text Style Controls -->
      <div class="form-group flex flex-col">
        <label class="form-label">{{ __('Text Color') }}:</label>
        <input type="color" v-model="textColor" @input="updateValue" />

        <label class="form-label">{{ __('Text Glow Color') }}:</label>
        <input type="color" v-model="textGlowColor" @input="updateValue" />

        <label class="form-label">{{ __('Text Glow Amount') }}:</label>
        <input
          type="range"
          v-model="textGlowAmount"
          min="0"
          max="20"
          @input="updateValue"
        />

        <label class="form-label">{{ __('Text Scale') }} (%):</label>
        <input
          type="range"
          v-model="textScale"
          min="50"
          max="200"
          @input="updateValue"
        />
      </div>

      <!-- Text Position Sliders -->
      <div class="form-group space-x-4 mt-4">
        <label class="form-label">{{ __('Text Horizontal Position') }}:</label>
        <input
          type="range"
          v-model="textPosition.x"
          min="0"
          max="100"
          @input="updateValue"
        />

        <label class="form-label">{{ __('Text Vertical Position') }}:</label>
        <input
          type="range"
          v-model="textPosition.y"
          min="0"
          max="100"
          @input="updateValue"
        />
      </div>

      <!-- Figure Controls -->
      <div class="form-group space-x-4">
        <label class="form-label">{{ __('Figure Vertical Position') }}:</label>
        <input
          type="range"
          v-model="figurePosition"
          min="0"
          max="100"
          @input="updateValue"
        />

        <label class="form-label">{{ __('Figure Scale') }} (%):</label>
        <input
          type="range"
          v-model="figureScale"
          min="10"
          max="200"
          @input="updateValue"
        />
      </div>

      <!-- Badge Preview -->
      <div class="badge-preview mt-4">
        <BadgePreview
          ref="badgePreview"
          :background-id="selectedBackground"
          :figure-id="selectedFigure"
          :text="badgeText"
          :backgrounds="backgrounds"
          :figures="figures"
          :text-position="textPosition"
          :figure-position="figurePosition"
          :figure-scale="figureScale"
          :text-color="textColor"
          :text-glow-color="textGlowColor"
          :text-glow-amount="textGlowAmount"
          :text-scale="textScale"
          size="large"
        />

           <BadgePreview
          ref="badgePreview"
          :background-id="selectedBackground"
          :figure-id="selectedFigure"
          :text="badgeText"
          :backgrounds="backgrounds"
          :figures="figures"
          :text-position="textPosition"
          :figure-position="figurePosition"
          :figure-scale="figureScale"
          :text-color="textColor"
          :text-glow-color="textGlowColor"
          :text-glow-amount="textGlowAmount"
          :text-scale="textScale"
          size="medium"
        />
      </div>
    </template>
  </DefaultField>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova';
import BadgePreview from './BadgePreview.vue';
import axios from 'axios';

export default {
  mixins: [FormField, HandlesValidationErrors],

  components: { BadgePreview },

  data() {
    return {
      backgrounds: [],
      figures: [],
      selectedBackground: this.field.value?.background_id || '',
      selectedFigure: this.field.value?.figure_id || '',
      badgeText: this.field.value?.text || '',
      textPosition: this.field.value?.text_position || { x: 50, y: 50 },
      figurePosition: this.field.value?.figure_position ?? 50,
      figureScale: this.field.value?.figure_scale ?? 100,
      textColor: this.field.value?.text_color || '#FFFFFF',
      textGlowColor: this.field.value?.text_glow_color || '#FF0000',
      textGlowAmount: this.field.value?.text_glow_amount ?? 0,
      textScale: this.field.value?.text_scale ?? 100,
      // Pagination data
      itemsPerPage: 20,
      backgroundPage: 1,
      figurePage: 1,
    };
  },

  mounted() {
    this.loadBadgeElements();
  },

  computed: {
    paginatedBackgrounds() {
      const start = (this.backgroundPage - 1) * this.itemsPerPage;
      return this.backgrounds.slice(start, start + this.itemsPerPage);
    },
    totalBackgroundPages() {
      return Math.ceil(this.backgrounds.length / this.itemsPerPage);
    },
    paginatedFigures() {
      const start = (this.figurePage - 1) * this.itemsPerPage;
      return this.figures.slice(start, start + this.itemsPerPage);
    },
    totalFigurePages() {
      return Math.ceil(this.figures.length / this.itemsPerPage);
    },
  },

  methods: {
    loadBadgeElements() {
      axios.get('/api/badge-elements').then((response) => {
        this.backgrounds = response.data.backgrounds;
        this.figures = response.data.figures;

        if (this.selectedBackground && !this.backgrounds.find(bg => bg.id == this.selectedBackground)) {
          this.selectedBackground = '';
        }
        if (this.selectedFigure && !this.figures.find(fig => fig.id == this.selectedFigure)) {
          this.selectedFigure = '';
        }
      });
    },

    selectBackground(id) {
      this.selectedBackground = id;
      this.updateValue();
    },

    selectFigure(id) {
      this.selectedFigure = id;
      this.updateValue();
    },

    prevBackgroundPage() {
      if (this.backgroundPage > 1) {
        this.backgroundPage--;
      }
    },

    nextBackgroundPage() {
      if (this.backgroundPage < this.totalBackgroundPages) {
        this.backgroundPage++;
      }
    },

    prevFigurePage() {
      if (this.figurePage > 1) {
        this.figurePage--;
      }
    },

    nextFigurePage() {
      if (this.figurePage < this.totalFigurePages) {
        this.figurePage++;
      }
    },

    updateValue() {
      const badgeData = {
        background_id: this.selectedBackground,
        figure_id: this.selectedFigure,
        text: this.badgeText,
        text_position: this.textPosition,
        figure_position: this.figurePosition,
        figure_scale: this.figureScale,
        text_color: this.textColor,
        text_glow_color: this.textGlowColor,
        text_glow_amount: this.textGlowAmount,
        text_scale: this.textScale,
      };
      this.value = badgeData;
    },

    fill(formData) {
      this.fillIfVisible(formData, this.field.attribute, JSON.stringify(this.value || {}));
    },
  },
};
</script>

<style scoped>
.form-group {
  margin-bottom: 1rem;
}

.badge-preview {
  text-align: center;
}

.thumbnail-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.thumbnail {
  width: 80px;
  height: 80px;
  border: 2px solid transparent;
  cursor: pointer;
}

.thumbnail img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.thumbnail.selected {
  border-color: #007bff;
}

.pagination-controls {
  margin-top: 10px;
}

.pagination-controls button {
  margin: 0 5px;
}
</style>
