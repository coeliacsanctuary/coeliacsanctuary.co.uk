<template>
  <DefaultField
    :field="field"
    :errors="errors"
    :show-help-text="showHelpText"
    :full-width-content="fullWidthContent"
  >
    <template #field>
      <div>
        <Button
          :loading="isLoading"
          @click="openPreview"
        >
          {{ isLoading ? 'Generating Preview...' : 'Preview' }}
        </Button>

        <ul
          v-if="previewErrors.length"
          class="mt-2 space-y-1 text-sm text-red-500"
        >
          <li
            v-for="error in previewErrors"
            :key="error"
          >
            {{ error }}
          </li>
        </ul>
      </div>

      <Teleport to="body">
        <div
          v-if="showModal"
          class="fixed inset-0 z-50 flex items-center justify-center bg-black/60"
          @click.self="closeModal"
        >
          <div
            class="relative flex flex-col rounded-lg shadow-2xl"
            style="width: 95vw; height: 95vh; background: white"
          >
            <div
              class="flex items-center justify-between rounded-t-lg bg-gray-100 px-4 py-2"
            >
              <span class="text-sm font-semibold text-gray-700">
                Blog Preview
              </span>

              <button
                type="button"
                class="text-gray-500 hover:text-gray-800 focus:outline-none"
                @click="closeModal"
              >
                ✕ Close
              </button>
            </div>

            <iframe
              :src="previewUrl"
              class="flex-1 rounded-b-lg border-0"
              style="width: 100%"
            />
          </div>
        </div>
      </Teleport>
    </template>
  </DefaultField>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova';
import { Button } from 'laravel-nova-ui';

export default {
  components: { Button },

  mixins: [FormField, HandlesValidationErrors],

  props: ['resourceName', 'resourceId', 'field'],

  data() {
    return {
      isLoading: false,
      showModal: false,
      previewUrl: null,
      previewErrors: [],
    };
  },

  methods: {
    setInitialValue() {
      this.value = null;
    },

    fill() {
      // No value to persist
    },

    getGalleryFirstImageUrl(collection) {
      const input = document.getElementById(`__media__${collection}`);

      if (!input) {
        return null;
      }

      let el = input.parentElement;

      while (el && el !== document.body) {
        const img = el.querySelector('img.gallery-image');

        if (img?.src) {
          return img.src;
        }

        el = el.parentElement;
      }

      return null;
    },

    getBodyImages() {
      const savedImages = this.field.body_images ?? [];
      const input = document.getElementById('__media__body');

      let el = input?.parentElement;

      while (el && el !== document.body) {
        const images = Array.from(el.querySelectorAll('img.gallery-image'));

        if (images.length > 0) {
          const unsavedImages = images
            .filter((img) => img.src.startsWith('data:'))
            .map((img) => ({ file_name: img.alt, url: img.src }));

          const unsavedFileNames = unsavedImages.map((image) => image.file_name);

          return [
            ...savedImages.filter(
              (image) => !unsavedFileNames.includes(image.file_name),
            ),
            ...unsavedImages,
          ];
        }

        el = el.parentElement;
      }

      return savedImages;
    },

    getFieldValue(attribute) {
      const el =
        document.querySelector(`[dusk="${attribute}"]`) ||
        document.getElementById(attribute);

      if (!el) {
        return null;
      }

      if (el.type === 'checkbox') {
        return el.checked;
      }

      return el.value || null;
    },

    /**
     * The BlogTag Nova resource titles itself "Tag Name - (12 blogs)", so both
     * the tag list and the primary tag select carry the count suffix.
     */
    stripTagCount(tag) {
      const index = tag.lastIndexOf(' - (');

      return index === -1 ? tag : tag.substring(0, index);
    },

    getTags() {
      const container = document.querySelector('[dusk="tags-selected-tags"]');

      if (!container) {
        return [];
      }

      return Array.from(container.querySelectorAll('p.font-semibold')).map(
        (el) => this.stripTagCount(el.textContent.trim()),
      );
    },

    getPrimaryTag() {
      const value = this.getFieldValue('primary_tag_id');

      return value ? this.stripTagCount(value) : null;
    },

    getFaqs() {
      const container = document.querySelector('[dusk="faqs"]');

      if (!container) {
        return [];
      }

      return Array.from(
        container.querySelectorAll('[dusk$="-repeater-row"]'),
      ).reduce((faqs, row) => {
        const question = row.querySelector('[dusk="question"]');
        const answer = row.querySelector('[dusk="answer"]');

        if (question?.value) {
          faqs.push({
            question: question.value,
            answer: answer?.value ?? null,
          });
        }

        return faqs;
      }, []);
    },

    async openPreview() {
      this.isLoading = true;
      this.previewErrors = [];

      const payload = {
        model: this.field.model,
        title: this.getFieldValue('title'),
        short_title: this.getFieldValue('short_title'),
        description: this.getFieldValue('description'),
        body: this.getFieldValue('body'),
        primary_image_url:
          this.getGalleryFirstImageUrl('primary') ??
          this.field.primary_image_url ??
          null,
        social_image_url:
          this.getGalleryFirstImageUrl('social') ??
          this.field.social_image_url ??
          null,
        header_image_alt_text: this.getFieldValue('header_image_alt_text'),
        show_author: this.getFieldValue('show_author') ?? true,
        tags: this.getTags(),
        primary_tag_id: this.getPrimaryTag(),
        faqs: this.getFaqs(),
        faq_display: this.getFieldValue('faq_display'),
        body_images: this.getBodyImages(),
      };

      try {
        const response = await Nova.request().post(
          '/nova-vendor/preview-button/store',
          payload,
        );

        if (!response.data?.url) {
          this.previewErrors = [
            'Preview could not be generated. Please try again.',
          ];

          return;
        }

        this.previewUrl = response.data.url;
        this.showModal = true;
      } catch (error) {
        if (error.response?.status === 422) {
          const errors = error.response.data.errors;
          this.previewErrors = Object.values(errors).flat();
        } else {
          this.previewErrors = [
            'An unexpected error occurred. Please try again.',
          ];
        }
      } finally {
        this.isLoading = false;
      }
    },

    closeModal() {
      this.showModal = false;
      this.previewUrl = null;
    },
  },
};
</script>
