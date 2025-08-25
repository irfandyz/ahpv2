<template>
  <AppLayout title="Edit Term">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold">Edit Term</h1>
          <p class="text-muted-foreground">Update the terminology information</p>
        </div>
        <div class="flex items-center space-x-3">
          <Button variant="outline" as-child>
            <Link :href="route('terminology.show', terminology.id)">
              <Icon name="eye" class="h-4 w-4 mr-2" />
              View Term
            </Link>
          </Button>
          <Button variant="outline" as-child>
            <Link :href="route('terminology.index')">
              <Icon name="arrow-left" class="h-4 w-4 mr-2" />
              Back to Dictionary
            </Link>
          </Button>
        </div>
      </div>

      <!-- Form -->
      <Card>
        <CardHeader>
          <CardTitle>Edit Term Information</CardTitle>
          <CardDescription>Update the term name and description</CardDescription>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <!-- Term Name -->
            <div>
              <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                Term Name *
              </label>
              <input
                id="name"
                v-model="form.name"
                type="text"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter term name"
              />
              <div v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                {{ form.errors.name }}
              </div>
            </div>

            <!-- Description -->
            <div>
              <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                Description *
              </label>
              <textarea
                id="description"
                v-model="form.description"
                required
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none"
                placeholder="Enter detailed description of the term..."
              ></textarea>
              <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">
                {{ form.errors.description }}
              </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-200">
              <Button variant="outline" as-child>
                <Link :href="route('terminology.show', terminology.id)">
                  Cancel
                </Link>
              </Button>
              <Button 
                type="submit" 
                :disabled="form.processing"
                class="min-w-[100px]"
              >
                <Icon v-if="form.processing" name="loader-2" class="h-4 w-4 mr-2 animate-spin" />
                {{ form.processing ? 'Updating...' : 'Update Term' }}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Current Information -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="info" class="h-5 w-5 text-blue-600" />
            <span>Current Information</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
              <span class="font-medium text-gray-700">Created:</span>
              <span class="ml-2 text-gray-600">{{ formatDate(terminology.created_at) }}</span>
            </div>
            <div>
              <span class="font-medium text-gray-700">Last Updated:</span>
              <span class="ml-2 text-gray-600">{{ formatDate(terminology.updated_at) }}</span>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Card from '@/components/ui/card/Card.vue'
import CardContent from '@/components/ui/card/CardContent.vue'
import CardDescription from '@/components/ui/card/CardDescription.vue'
import CardHeader from '@/components/ui/card/CardHeader.vue'
import CardTitle from '@/components/ui/card/CardTitle.vue'

interface Terminology {
  id: number
  name: string
  description: string
  created_at: string
  updated_at: string
}

interface Props {
  terminology: Terminology
}

const props = defineProps<Props>()

const form = useForm({
  name: props.terminology.name,
  description: props.terminology.description,
})

const submit = () => {
  form.put(route('terminology.update', props.terminology.id))
}

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>
