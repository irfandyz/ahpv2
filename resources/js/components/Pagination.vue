<template>
  <nav v-if="links && links.length > 3" class="flex items-center justify-between">
    <div class="flex items-center space-x-2">
      <!-- Previous Button -->
      <Link
        v-if="links[0].url"
        :href="links[0].url"
        class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 hover:text-gray-700 transition-colors"
        :class="{ 'opacity-50 cursor-not-allowed': !links[0].url }"
      >
        <ChevronLeft class="w-4 h-4" />
      </Link>
      <span
        v-else
        class="px-3 py-2 text-sm font-medium text-gray-400 bg-gray-100 border border-gray-300 rounded-md cursor-not-allowed"
      >
        <ChevronLeft class="w-4 h-4" />
      </span>

      <!-- Page Numbers -->
      <template v-for="(link, index) in links" :key="index">
        <template v-if="index > 0 && index < links.length - 1">
          <!-- Current Page -->
          <span
            v-if="link.active"
            class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-blue-600 rounded-md"
          >
            {{ link.label }}
          </span>
          <!-- Regular Page -->
          <Link
            v-else-if="link.url"
            :href="link.url"
            class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 hover:text-gray-900 transition-colors"
          >
            {{ link.label }}
          </Link>
          <!-- Dots -->
          <span
            v-else
            class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md"
          >
            {{ link.label }}
          </span>
        </template>
      </template>

      <!-- Next Button -->
      <Link
        v-if="links[links.length - 1].url"
        :href="links[links.length - 1].url"
        class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 hover:text-gray-700 transition-colors"
        :class="{ 'opacity-50 cursor-not-allowed': !links[links.length - 1].url }"
      >
        <ChevronRight class="w-4 h-4" />
      </Link>
      <span
        v-else
        class="px-3 py-2 text-sm font-medium text-gray-400 bg-gray-100 border border-gray-300 rounded-md cursor-not-allowed"
      >
        <ChevronRight class="w-4 h-4" />
      </span>
    </div>

    <!-- Page Info -->
    <div class="text-sm text-gray-700">
      <span v-if="meta">
        Showing {{ meta.from || 0 }} to {{ meta.to || 0 }} of {{ meta.total || 0 }} results
      </span>
    </div>
  </nav>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

defineProps({
  links: {
    type: Array,
    required: true
  },
  meta: {
    type: Object,
    default: null
  }
})
</script>
