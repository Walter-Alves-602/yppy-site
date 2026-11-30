<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

/*
 * Aprovar / recusar um item da curadoria.
 * - Recusar: com reasons, marca motivos padronizados (+ observação opcional);
 *   sem reasons, exige observação. O autor recebe por e-mail.
 * - Com classification (obras), aprovar exige classificação indicativa,
 *   justificativa (exceto Livre) e vínculo; área infantil só com Livre.
 */
type Option = { value: string; label: string };

const props = defineProps<{
    approve: { action: string; method: 'post' };
    reject: { action: string; method: 'post' };
    idPrefix: string;
    classification?: {
        ageRatings: Option[];
        licensings: Option[];
        ageRating: string | null;
        reason: string | null;
        isKids: boolean;
        licensing: string | null;
    };
    // Motivos padronizados de recusa (vão no e-mail automático ao autor).
    reasons?: Option[];
}>();

const rejecting = ref(false);
const ageRating = ref(props.classification?.ageRating ?? '');
</script>

<template>
    <div class="space-y-3">
        <Form
            v-if="!rejecting"
            v-bind="props.approve"
            class="flex flex-wrap items-end gap-3"
            #default="{ errors, processing }"
        >
            <template v-if="classification">
                <div class="grid gap-1.5">
                    <Label :for="`${idPrefix}-rating`"
                        >Classificação indicativa</Label
                    >
                    <select
                        :id="`${idPrefix}-rating`"
                        v-model="ageRating"
                        name="age_rating"
                        required
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">Escolha...</option>
                        <option
                            v-for="r in classification.ageRatings"
                            :key="r.value"
                            :value="r.value"
                        >
                            {{ r.label }}
                        </option>
                    </select>
                    <InputError :message="errors.age_rating" />
                </div>
                <div class="grid gap-1.5">
                    <Label :for="`${idPrefix}-licensing`">Vínculo</Label>
                    <select
                        :id="`${idPrefix}-licensing`"
                        name="licensing"
                        required
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="" :selected="!classification.licensing">
                            Escolha...
                        </option>
                        <option
                            v-for="l in classification.licensings"
                            :key="l.value"
                            :value="l.value"
                            :selected="classification.licensing === l.value"
                        >
                            {{ l.label }}
                        </option>
                    </select>
                    <InputError :message="errors.licensing" />
                </div>
                <div class="grid w-full gap-1.5">
                    <Label :for="`${idPrefix}-reason`">
                        Justificativa da classificação
                        <span
                            v-if="ageRating === 'L'"
                            class="font-normal text-muted-foreground"
                            >(opcional em Livre)</span
                        >
                    </Label>
                    <textarea
                        :id="`${idPrefix}-reason`"
                        name="age_rating_reason"
                        rows="2"
                        maxlength="500"
                        :required="ageRating !== 'L'"
                        placeholder="Ex.: violência moderada e linguagem imprópria."
                        class="rounded-md border bg-background px-3 py-2 text-sm"
                        :value="classification.reason ?? ''"
                    />
                    <InputError :message="errors.age_rating_reason" />
                </div>
                <label class="flex w-full items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_kids"
                        value="1"
                        :checked="classification.isKids"
                        :disabled="ageRating !== 'L'"
                    />
                    Área infantil (só com classificação Livre)
                </label>
                <InputError :message="errors.is_kids" class="w-full" />
            </template>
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
            <fieldset v-if="reasons?.length" class="grid gap-1.5">
                <legend class="mb-1 text-sm font-medium">
                    Motivos (vão no e-mail para o autor)
                </legend>
                <label
                    v-for="r in reasons"
                    :key="r.value"
                    class="flex items-start gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        name="reasons[]"
                        :value="r.value"
                        class="mt-0.5"
                    />
                    {{ r.label }}
                </label>
            </fieldset>
            <Label :for="`${idPrefix}-notes`">
                {{
                    reasons?.length
                        ? 'Observação (opcional)'
                        : 'Motivo da recusa (o autor vai ler)'
                }}
            </Label>
            <textarea
                :id="`${idPrefix}-notes`"
                name="notes"
                rows="3"
                :required="!reasons?.length"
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
