<script setup>
const props = defineProps({
    modelValue: { type: Object, required: true },
    categories: { type: Array, required: true },
});
const emit = defineEmits(['update:modelValue']);

function update(field, value) {
    emit('update:modelValue', { ...props.modelValue, [field]: value, page: 1 });
}
</script>

<template>
    <form class="row g-2 align-items-center" role="search" @submit.prevent>
        <div class="col-sm-6">
            <label for="vue-q" class="visually-hidden">Search events</label>
            <input id="vue-q" type="search" class="form-control" placeholder="Search by title"
                   :value="modelValue.q" @input="update('q', $event.target.value)">
        </div>
        <div class="col-sm-3">
            <label for="vue-category" class="visually-hidden">Category</label>
            <select id="vue-category" class="form-select" :value="modelValue.category" @change="update('category', $event.target.value)">
                <option value="">All categories</option>
                <option v-for="category in categories" :key="category" :value="category">
                    {{ category.charAt(0).toUpperCase() + category.slice(1) }}
                </option>
            </select>
        </div>
        <div class="col-sm-3">
            <div class="form-check">
                <input id="vue-available" class="form-check-input" type="checkbox"
                       :checked="modelValue.available" @change="update('available', $event.target.checked)">
                <label class="form-check-label" for="vue-available">Seats available</label>
            </div>
        </div>
    </form>
</template>
