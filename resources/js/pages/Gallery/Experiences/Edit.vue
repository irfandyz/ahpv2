<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head title="Edit Experience" />

    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Edit Experience</h1>
          <p class="text-muted-foreground">Update your experience details</p>
        </div>
        <Link
          :href="route('experiences.index')"
          class="inline-flex items-center px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
        >
          <ArrowLeft class="w-5 h-5 mr-2" />
          Back to Gallery
        </Link>
      </div>

      <!-- Form -->
      <form @submit.prevent="submitForm" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Experience Details</CardTitle>
            <CardDescription>
              Update the details below for your experience
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Month -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  Month <span class="text-red-500">*</span>
                </label>
                <select
                  v-model.number="form.month"
                  :class="[
                    'w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500',
                    errors.month ? 'border-red-300' : 'border-gray-300'
                  ]"
                >
                  <option value="">Select Month</option>
                  <option v-for="(month, index) in months" :key="index" :value="index + 1">
                    {{ month }}
                  </option>
                </select>
                <p v-if="errors.month" class="mt-1 text-sm text-red-600">{{ errors.month }}</p>
              </div>

              <!-- Year -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  Year <span class="text-red-500">*</span>
                </label>
                <input
                  v-model.number="form.year"
                  type="number"
                  min="2000"
                  max="2100"
                  :class="[
                    'w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500',
                    errors.year ? 'border-red-300' : 'border-gray-300'
                  ]"
                  placeholder="e.g., 2024"
                />
                <p v-if="errors.year" class="mt-1 text-sm text-red-600">{{ errors.year }}</p>
              </div>
            </div>

            <!-- Date Range -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
              <!-- Date Start -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  Start Date <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.date_start"
                  type="date"
                  @change="handleDateStartChange"
                  :class="[
                    'w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500',
                    errors.date_start ? 'border-red-300' : 'border-gray-300'
                  ]"
                />
                <p v-if="errors.date_start" class="mt-1 text-sm text-red-600">{{ errors.date_start }}</p>
              </div>

              <!-- Date End -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  End Date <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.date_end"
                  type="date"
                  :class="[
                    'w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500',
                    errors.date_end ? 'border-red-300' : 'border-gray-300'
                  ]"
                />
                <p v-if="errors.date_end" class="mt-1 text-sm text-red-600">{{ errors.date_end }}</p>
              </div>
            </div>

            <!-- Title -->
            <div class="mt-6">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Title <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.title"
                type="text"
                :class="[
                  'w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500',
                  errors.title ? 'border-red-300' : 'border-gray-300'
                ]"
                placeholder="Enter experience title"
              />
              <p v-if="errors.title" class="mt-1 text-sm text-red-600">{{ errors.title }}</p>
            </div>

            <!-- Description -->
            <div class="mt-6">
              <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
              <textarea
                v-model="form.description"
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder="Enter experience description"
              ></textarea>
            </div>
          </CardContent>
        </Card>

        <!-- Existing Files Section -->
        <Card v-if="experience.files && experience.files.length > 0">
          <CardHeader>
            <CardTitle>Current Files</CardTitle>
            <CardDescription>
              Check the files you want to keep. Unchecked files will be deleted.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
              <div
                v-for="file in experience.files"
                :key="file.id"
                class="relative group"
              >
                <!-- Image Preview -->
                <img
                v-if="file.type === 'image'"
                :src="getMediaUrl(file)"
                  :alt="experience.title"
                  class="w-full h-32 object-cover rounded-lg"
                  @error="handleImageError($event, file.id)"
                  @load="handleImageLoad($event, file.id)"
                />
                <!-- Video Preview -->
                <video
                v-else-if="file.type === 'video'"
                :src="getMediaUrl(file)"
                  class="w-full h-32 object-cover rounded-lg"
                  controls
                  preload="metadata"
                  @error="handleVideoError($event, file.id)"
                  @loadedmetadata="handleVideoLoad($event, file.id)"
                />
                <div class="absolute inset-0 bg-transparent group-hover:bg-black/20 transition-all rounded-lg flex items-center justify-center pointer-events-none">
                  <div class="opacity-0 group-hover:opacity-100 transition-opacity flex space-x-2 pointer-events-auto">
                    <button
                      type="button"
                      @click="confirmDeleteFile(file)"
                      class="w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600 transition-colors"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
                <input
                  v-model="form.existing_files"
                  :value="file.id"
                  type="checkbox"
                  class="absolute top-2 left-2 w-4 h-4 text-blue-600 rounded"
                />
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- New Files Section -->
        <Card>
          <CardHeader>
            <CardTitle>Add New Files</CardTitle>
            <CardDescription>
              Upload additional images and videos for your experience
            </CardDescription>
          </CardHeader>
          <CardContent>
            <!-- Image Upload Area -->
            <div
              @drop="handleDrop"
              @dragover.prevent
              @dragenter="handleDragEnter"
              @dragleave="handleDragLeave"
              class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors"
              :class="{ 'border-blue-400 bg-blue-50': isDragOver }"
            >
          <input
            ref="fileInput"
            type="file"
            multiple
            accept="image/*"
            @change="handleFileSelect"
            class="hidden"
          />
          
          <div v-if="selectedFiles.length === 0">
            <Upload class="w-12 h-12 text-gray-400 mx-auto mb-4" />
            <p class="text-lg font-medium text-gray-900 mb-2">Upload New Images</p>
            <p class="text-gray-600 mb-4">Drag and drop images here, or click to select</p>
            <button
              type="button"
              @click="$refs.fileInput.click()"
              class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
            >
              <Plus class="w-5 h-5 mr-2" />
              Select Images
            </button>
          </div>
          
          <div v-else>
            <p class="text-lg font-medium text-gray-900 mb-2">
              {{ selectedFiles.length }} new image(s) selected
            </p>
            <button
              type="button"
              @click="$refs.fileInput.click()"
              class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors"
            >
              <Plus class="w-5 h-5 mr-2" />
              Add More Images
            </button>
          </div>
        </div>

        <!-- New Image Preview Grid -->
        <div v-if="selectedFiles.length > 0" class="mt-6">
          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div
              v-for="(file, index) in selectedFiles"
              :key="index"
              class="relative group"
            >
              <img
                :src="file.preview"
                :alt="file.name"
                class="w-full h-32 object-cover rounded-lg"
                @error="handleImageError($event, index)"
              />
              <button
                type="button"
                @click="removeFile(index)"
                class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600 transition-colors"
              >
                <X class="w-4 h-4" />
              </button>
              <div class="absolute inset-0 bg-transparent group-hover:bg-black/20 transition-all rounded-lg flex items-center justify-center pointer-events-none">
                <p class="text-white text-sm font-medium opacity-0 group-hover:opacity-100 transition-opacity pointer-events-auto">
                  {{ file.name }}
                </p>
              </div>
            </div>
          </div>
        </div>

            <p v-if="errors.images" class="mt-2 text-sm text-red-600">{{ errors.images }}</p>
          </CardContent>
        </Card>

        <!-- Form Actions -->
        <div class="flex items-center justify-end space-x-4">
          <Link
            :href="route('experiences.index')"
            class="px-6 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
          >
            Cancel
          </Link>
          <Button
            type="submit"
            :disabled="isSubmitting"
            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            <span v-if="isSubmitting">Updating...</span>
            <span v-else>Update Experience</span>
          </Button>
        </div>
      </form>
    </div>

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete File</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete "{{ fileToDelete?.original_name || 'this file' }}"? This action cannot be undone.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button @click="showDeleteModal = false" variant="outline">
            Cancel
          </Button>
        <Button @click="deleteFile" :disabled="isDeleting" variant="destructive">
          <div v-if="isDeleting" class="h-4 w-4 mr-2 border-2 border-white border-t-transparent rounded-full animate-spin" />
          <Trash2 v-else class="h-4 w-4 mr-2" />
          {{ isDeleting ? 'Deleting...' : 'Delete' }}
        </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { ArrowLeft, Upload, Plus, X, Trash2 } from 'lucide-vue-next'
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
    title: 'Edit',
    href: '#',
  },
]

const props = defineProps({
  experience: Object
})

// Debug: Log the experience data to see what we're getting
console.log('Experience data from controller:', props.experience)

const months = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]

const selectedFiles = ref([])
const isDragOver = ref(false)
const fileInput = ref(null)

// Get current date in YYYY-MM-DD format
const getCurrentDate = () => {
  const now = new Date()
  return now.toISOString().split('T')[0]
}

// Helper function to check if date is valid and not empty
const isValidDate = (date) => {
  return date && date !== '' && date !== null && date !== undefined
}

// Get default values with proper fallbacks
const getDefaultDateStart = () => {
  if (isValidDate(props.experience.date_start)) {
    // Ensure the date is in YYYY-MM-DD format
    const date = new Date(props.experience.date_start)
    return date.toISOString().split('T')[0]
  }
  return getCurrentDate()
}

const getDefaultDateEnd = () => {
  if (isValidDate(props.experience.date_end)) {
    // Ensure the date is in YYYY-MM-DD format
    const date = new Date(props.experience.date_end)
    return date.toISOString().split('T')[0]
  }
  return getCurrentDate()
}

const form = useForm({
  month: props.experience.month || new Date().getMonth() + 1,
  year: props.experience.year || new Date().getFullYear(),
  date_start: getDefaultDateStart(),
  date_end: getDefaultDateEnd(),
  title: props.experience.title,
  description: props.experience.description || '',
  files: [],
  existing_files: props.experience.files?.map(file => file.id) || []
})

// Debug: Log the form values
console.log('Form initial values:', {
  date_start: form.date_start,
  date_end: form.date_end,
  month: form.month,
  year: form.year
})

// Debug: Log the experience data
console.log('Experience data:', {
  date_start: props.experience.date_start,
  date_end: props.experience.date_end,
  month: props.experience.month,
  year: props.experience.year
})

// Watch for changes in experience data and update form accordingly
watch(() => props.experience, (newExperience) => {
  if (newExperience) {
    form.month = newExperience.month || new Date().getMonth() + 1
    form.year = newExperience.year || new Date().getFullYear()
    form.date_start = getDefaultDateStart()
    form.date_end = getDefaultDateEnd()
    form.title = newExperience.title
    form.description = newExperience.description || ''
    form.existing_files = newExperience.files?.map(file => file.id) || []
  }
}, { immediate: true })

const errors = computed(() => form.errors)
const isSubmitting = computed(() => form.processing)

// Build media URL with fallback if file_url is absent
const getMediaUrl = (file) => {
  if (!file) return ''
  return file.file_url || (file.file ? `/storage/${file.file}` : '')
}

const handleFileSelect = (event) => {
  const files = Array.from(event.target.files)
  addFiles(files)
}

const handleDrop = (event) => {
  event.preventDefault()
  isDragOver.value = false
  const files = Array.from(event.dataTransfer.files)
  addFiles(files)
}

const addFiles = (files) => {
  files.forEach(file => {
    if (file.type.startsWith('image/')) {
      const reader = new FileReader()
      reader.onload = (e) => {
        selectedFiles.value.push({
          file,
          name: file.name,
          preview: e.target.result
        })
      }
      reader.readAsDataURL(file)
    }
  })
}

const removeFile = (index) => {
  selectedFiles.value.splice(index, 1)
}

const handleImageError = (event, fileId) => {
  console.error('Image load error:', event.target.src)
  // Replace with placeholder
  event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2Y3ZjdmNyIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjEyIiBmaWxsPSIjOTk5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBkeT0iLjNlbSI+RXJyb3I8L3RleHQ+PC9zdmc+'
}

const handleImageLoad = (event, fileId) => {
  console.log('Image loaded successfully:', fileId)
}

const handleVideoError = (event, fileId) => {
  console.error('Video load error:', event.target.src)
  // Replace with placeholder
  event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2Y3ZjdmNyIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjEyIiBmaWxsPSIjOTk5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBkeT0iLjNlbSI+VmlkZW8gRXJyb3I8L3RleHQ+PC9zdmc+'
}

const handleVideoLoad = (event, fileId) => {
  console.log('Video loaded successfully:', fileId)
}

import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'

const showDeleteModal = ref(false)
const fileToDelete = ref(null)
const isDeleting = ref(false)

const confirmDeleteFile = (file) => {
  fileToDelete.value = file
  showDeleteModal.value = true
}

const deleteFile = async () => {
  if (!fileToDelete.value || isDeleting.value) return
  isDeleting.value = true
  const fileId = fileToDelete.value.id
  let url = ''
  try {
    // @ts-ignore Ziggy route helper if available
    url = route('experience-files.delete', fileId)
  } catch (e) {
    url = `/experience-files/${fileId}`
  }
  const tokenEl = document.querySelector('meta[name="csrf-token"]')
  const csrf = (tokenEl && tokenEl.getAttribute('content')) || (window.Laravel && window.Laravel.csrfToken) || ''
  try {
    const res = await fetch(url, {
      method: 'DELETE',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json'
      },
      credentials: 'same-origin'
    })
    if (res.ok) {
      const index = form.existing_files.indexOf(fileId)
      if (index > -1) {
        form.existing_files.splice(index, 1)
      }
      const inExp = props.experience.files?.findIndex(f => f.id === fileId)
      if (inExp > -1) props.experience.files.splice(inExp, 1)
      showDeleteModal.value = false
      fileToDelete.value = null
    }
  } finally {
    isDeleting.value = false
  }
}

const handleDragEnter = () => {
  isDragOver.value = true
}

const handleDragLeave = () => {
  isDragOver.value = false
}

const submitForm = () => {
  // Sync selected files into form state
  form.files = selectedFiles.value.map(fileObj => fileObj.file)

  // Manually build FormData to guarantee all keys/arrays/files are sent
  const fd = new FormData()
  fd.append('_method', 'PUT')
  fd.append('month', String(form.month ?? ''))
  fd.append('year', String(form.year ?? ''))
  fd.append('date_start', form.date_start ?? '')
  fd.append('date_end', form.date_end ?? '')
  fd.append('title', form.title ?? '')
  fd.append('description', form.description ?? '')

  // existing_files[]
  ;(form.existing_files ?? []).forEach((id) => {
    fd.append('existing_files[]', String(id))
  })

  // files[]
  ;(form.files ?? []).forEach((file) => {
    if (file) fd.append('files[]', file)
  })

  router.post(route('experiences.update', props.experience.id), fd, {
    onStart: () => form.clearErrors(),
    onSuccess: () => {},
  })
}

// Handle date start change - auto fill date end if empty
const handleDateStartChange = () => {
  if (form.date_start && !form.date_end) {
    form.date_end = form.date_start
  }
}

// Debug: Log values when component is mounted
onMounted(() => {
  // Clear previous validation errors when opening the edit form
  if (Object.keys(form.errors).length) {
    form.clearErrors()
  }
  console.log('Component mounted - Form values:', {
    date_start: form.date_start,
    date_end: form.date_end,
    month: form.month,
    year: form.year
  })
  
  console.log('Component mounted - Experience data:', {
    date_start: props.experience.date_start,
    date_end: props.experience.date_end,
    month: props.experience.month,
    year: props.experience.year
  })
})

// Clear specific field errors when the user updates values
watch(() => form.month, () => form.clearErrors('month'))
watch(() => form.year, () => form.clearErrors('year'))
watch(() => form.date_start, () => form.clearErrors('date_start'))
watch(() => form.date_end, () => form.clearErrors('date_end'))
watch(() => form.title, () => form.clearErrors('title'))
</script>
