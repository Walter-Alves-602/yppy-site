<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

/*
 * Aprovar / recusar um item da curadoria.
 * - Recusar exige observação (o autor lê para ajustar).
 * - Com ageRatings, aprovar exige a classificação indicativa (obras).
 */
const props = defineProps<{
    approve: { action: string; method: 'post' };
    reject: { action: string; method: 'post' };
    idPrefix: string;
    ageRatings?: { value: string; label: string }[];
    currentAgeRating?: string | null;
}>();

const rejecting = ref(false);
</script>

<template>
    <div class="space-y-3">
        <Form
            v-if="!rejecting"
            v-bind="props.approve"
            class="flex flex-wrap items-end gap-3"
            #default="{ errors, processing }"
        >
            <div v-if="ageRatings" class="grid gap-1.5">
                <Label :for="`${idPrefix}-rating`"
                    >Classificação indicativa</Label
                >
                <select
                    :id="`${idPrefix}-rating`"
                    name="age_rating"
                    required
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="" :selected="!currentAgeRating">
                        Escolha...
                    </option>
                    <option
                        v-for="r in ageRatings"
                        :key="r.value"
                        :value="r.value"
                        :selected="currentAgeRating === r.value"
                    >
                        {{ r.label }}
                    </option>
                </select>
                <InputError :message="errors.age_rating" />
            </div>
            <Button :disabled="processing">Aprovar</Button>
            <Button type="button" variant="outline" @click="rejecting = true">
                Recusar...
            </Button>
        </Form>

        <Form
            v-else
            v-bind="props.reject"
            class="grid gap-2"
            #default="{ errors, processing }"
        >
            <Label :for="`${idPrefix}-notes`">
                Motivo da recusa (o autor vai ler)
            </Label>
            <textarea
                :id="`${idPrefix}-notes`"
                name="notes"
                rows="3"
                required
                maxlength="2000"
                class="rounded-md border bg-background px-3 py-2 text-sm"
            />
            <InputError :message="errors.notes" />
            <div class="flex gap-2">
                <Button variant="destructive" :disabled="processing">
                    Confirmar recusa
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    @click="rejecting = false"
                >
                    Cancelar
                </Button>
            </div>
        </Form>
    </div>
</template>
