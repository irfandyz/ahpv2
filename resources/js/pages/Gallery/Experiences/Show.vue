<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="experience.title" />

    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">{{ experience.title }}</h1>
          <p class="text-muted-foreground">{{ experience.formatted_date }}</p>
          <p class="text-sm text-gray-600">
            {{ formatDate(experience.date_start) }} - {{ formatDate(experience.date_end) }}
          </p>
        </div>
        <div class="flex items-center space-x-3">
          <Link
            v-if="canManageContent()"
            :href="route('experiences.edit', experience.id)"
            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
          >
            <Pencil class="w-5 h-5 mr-2" />
            Edit
          </Link>
          <Link
            :href="route('experiences.index')"
            class="inline-flex items-center px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
          >
            <ArrowLeft class="w-5 h-5 mr-2" />
            Back to Gallery
          </Link>
        </div>
      </div>

      <!-- Description -->
      <Card v-if="experience.description">
        <CardHeader>
          <CardTitle>Description</CardTitle>
        </CardHeader>
        <CardContent>
          <p class="text-gray-700 whitespace-pre-wrap">{{ experience.description }}</p>
        </CardContent>
      </Card>

      <!-- Files Gallery -->
      <Card v-if="experience.files && experience.files.length > 0">
        <CardHeader>
          <CardTitle>Files ({{ experience.files.length }})</CardTitle>
          <CardDescription>
            Click on files to view in full screen
          </CardDescription>
        </CardHeader>
        <CardContent>
          <!-- Main File Display -->
          <div class="mb-6">
            <div class="relative aspect-video bg-gray-100 rounded-lg overflow-hidden group">
              <!-- Image Display -->
              <img
                v-if="selectedFile && selectedFile.type === 'image'"
                :key="selectedFile.id + '-img'"
                :src="getMediaUrl(selectedFile)"
                :alt="experience.title"
                class="w-full h-full object-cover"
              />
              <!-- Video Display -->
              <video
                v-else-if="selectedFile && selectedFile.type === 'video'"
                :key="selectedFile.id + '-vid'"
                :src="getMediaUrl(selectedFile)"
                class="w-full h-full object-cover"
                controls
                preload="metadata"
              />
              <div class="absolute inset-0 flex items-center justify-center">
                <button
                  @click="openLightbox"
                  class="opacity-0 group-hover:opacity-100 transition-opacity p-3 bg-white/90 rounded-full"
                >
                  <Maximize class="w-6 h-6 text-gray-700" />
                </button>
              </div>
            </div>
          </div>

          <!-- Thumbnail Grid -->
          <div v-if="experience.files.length > 1" class="grid grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-2">
            <button
              v-for="(file, index) in experience.files"
              :key="file.id"
              @click="selectFile(file)"
              :class="[
                'aspect-square rounded-lg overflow-hidden border-2 transition-all',
                selectedFile.id === file.id 
                  ? 'border-blue-500 ring-2 ring-blue-200' 
                  : 'border-gray-200 hover:border-gray-300'
              ]"
            >
              <!-- Image Thumbnail -->
              <img
                v-if="file.type === 'image'"
                :src="getMediaUrl(file)"
                :alt="experience.title"
                class="w-full h-full object-cover"
              />
              <!-- Video Thumbnail -->
              <video
                v-else-if="file.type === 'video'"
                :src="getMediaUrl(file)"
                class="w-full h-full object-cover"
                preload="metadata"
              />
            </button>
          </div>

          <!-- File Navigation -->
          <div v-if="experience.files.length > 1" class="flex items-center justify-between mt-4">
            <button
              @click="previousFile"
              :disabled="selectedFileIndex === 0"
              class="inline-flex items-center px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
              <ChevronLeft class="w-5 h-5 mr-2" />
              Previous
            </button>
            
            <span class="text-sm text-gray-600">
              {{ selectedFileIndex + 1 }} of {{ experience.files.length }}
            </span>
            
            <button
              @click="nextFile"
              :disabled="selectedFileIndex === experience.files.length - 1"
              class="inline-flex items-center px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
              Next
              <ChevronRight class="w-5 h-5 ml-2" />
            </button>
          </div>
        </CardContent>
      </Card>

      <!-- No Images State -->
      <Card v-else>
        <CardContent class="p-12 text-center">
          <Images class="w-16 h-16 text-gray-300 mx-auto mb-4" />
          <h3 class="text-lg font-medium text-gray-900 mb-2">No Images</h3>
          <p class="text-gray-600 mb-6">This experience doesn't have any images yet.</p>
          <Link
            :href="route('experiences.edit', experience.id)"
            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
          >
            <Plus class="w-5 h-5 mr-2" />
            Add Images
          </Link>
        </CardContent>
      </Card>

    <!-- Lightbox Modal -->
    <div
      v-if="showLightbox"
      class="fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center p-4"
      @click="closeLightbox"
    >
      <div class="relative max-w-4xl max-h-full">
        <button
          @click="closeLightbox"
          class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors"
        >
          <X class="w-8 h-8" />
        </button>
        
        <!-- Image in Lightbox -->
        <img
          v-if="selectedFile.type === 'image'"
          :src="selectedFile.file_url"
          :alt="experience.title"
          class="max-w-full max-h-full object-contain rounded-lg"
          @click.stop
        />
        <!-- Video in Lightbox -->
        <video
          v-else-if="selectedFile.type === 'video'"
          :src="selectedFile.file_url"
          class="max-w-full max-h-full object-contain rounded-lg"
          controls
          preload="metadata"
          @click.stop
        />
        
        <!-- Lightbox Navigation -->
        <div v-if="experience.files.length > 1" class="absolute inset-y-0 -left-12 flex items-center">
          <button
            @click.stop="previousFile"
            :disabled="selectedFileIndex === 0"
            class="p-2 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            <ChevronLeft class="w-8 h-8" />
          </button>
        </div>
        
        <div v-if="experience.files.length > 1" class="absolute inset-y-0 -right-12 flex items-center">
          <button
            @click.stop="nextFile"
            :disabled="selectedFileIndex === experience.files.length - 1"
            class="p-2 text-white hover:text-gray-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            <ChevronRight class="w-8 h-8" />
          </button>
        </div>
      </div>
    </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { ArrowLeft, Pencil, Maximize, ChevronLeft, ChevronRight, X, Images, Plus } from 'lucide-vue-next'
import { useRole } from '@/composables/useRole'
const breadcrumbItems = [
  {
    title: 'Gallery',
    href: '#',
  },
  {
    title: 'Experiences',
    href: '/experiences',
  },
  {
    title: 'View',
    href: '#',
  },
]

const props = defineProps({
  experience: Object
})

const { canManageContent } = useRole()

// Helper functions to filter files by type
const getImageFiles = () => {
  return props.experience?.files?.filter(file => file.type === 'image') || []
}

const getVideoFiles = () => {
  return props.experience?.files?.filter(file => file.type === 'video') || []
}

const selectedFileIndex = ref(0)
const showLightbox = ref(false)

const selectedFile = computed(() => {
  const list = props.experience?.files || []
  if (list.length === 0) return null
  const index = Math.min(selectedFileIndex.value, list.length - 1)
  return list[index]
})

const selectFile = (file) => {
  const index = props.experience?.files?.findIndex(f => f.id === file.id)
  if (index !== -1) {
    selectedFileIndex.value = index
  }
}

const nextFile = () => {
  if (selectedFileIndex.value < (props.experience?.files?.length || 0) - 1) {
    selectedFileIndex.value++
  }
}

const previousFile = () => {
  if (selectedFileIndex.value > 0) {
    selectedFileIndex.value--
  }
}

// Build media URL with fallback if file_url is absent
const getMediaUrl = (file) => {
  if (!file) return ''
  return file.file_url || (file.file ? `/storage/${file.file}` : '')
}

const openLightbox = () => {
  showLightbox.value = true
}

const closeLightbox = () => {
  showLightbox.value = false
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

// Keyboard navigation
const handleKeydown = (event) => {
  if (!showLightbox.value) return
  
  switch (event.key) {
    case 'Escape':
      closeLightbox()
      break
    case 'ArrowLeft':
      previousFile()
      break
    case 'ArrowRight':
      nextFile()
      break
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>
