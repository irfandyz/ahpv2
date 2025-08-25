<template>
  <AppLayout title="Add New Term">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold">Add New Term</h1>
          <p class="text-muted-foreground">Add a new term to the terminology dictionary</p>
        </div>
        <div class="flex items-center space-x-3">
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
          <CardTitle>Term Information</CardTitle>
          <CardDescription>Enter the term name and its description</CardDescription>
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
                placeholder="Enter term name (e.g., CIF, FOB, LCL)"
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
                <Link :href="route('terminology.index')">
                  Cancel
                </Link>
              </Button>
              <Button 
                type="submit" 
                :disabled="form.processing"
                class="min-w-[100px]"
              >
                <Icon v-if="form.processing" name="loader-2" class="h-4 w-4 mr-2 animate-spin" />
                {{ form.processing ? 'Creating...' : 'Create Term' }}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Help Section -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center space-x-2">
            <Icon name="help-circle" class="h-5 w-5 text-blue-600" />
            <span>Tips for Adding Terms</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-3 text-sm text-gray-600">
            <div class="flex items-start space-x-2">
              <Icon name="check-circle" class="h-4 w-4 text-green-600 mt-0.5 flex-shrink-0" />
              <span>Use clear, concise term names that are commonly used in the industry</span>
            </div>
            <div class="flex items-start space-x-2">
              <Icon name="check-circle" class="h-4 w-4 text-green-600 mt-0.5 flex-shrink-0" />
              <span>Provide comprehensive descriptions that explain the term's meaning and usage</span>
            </div>
            <div class="flex items-start space-x-2">
              <Icon name="check-circle" class="h-4 w-4 text-green-600 mt-0.5 flex-shrink-0" />
              <span>Include examples or context where the term is typically used</span>
            </div>
            <div class="flex items-start space-x-2">
              <Icon name="check-circle" class="h-4 w-4 text-green-600 mt-0.5 flex-shrink-0" />
              <span>Consider adding abbreviations or alternative names if applicable</span>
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

const form = useForm({
  name: '',
  description: '',
})

const submit = () => {
  form.post(route('terminology.store'))
}
</script>
