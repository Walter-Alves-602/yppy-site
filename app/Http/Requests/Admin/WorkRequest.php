<?php

namespace App\Http\Requests\Admin;

use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Models\Creator;
use App\Models\Work;
use App\Support\Curation;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cadastro/edição de obra no painel. Os campos aceitos dependem do perfil:
 * - todos (autor incluso): dados da obra, gêneros, produtores, links, capa;
 * - equipe: endereço (slug), SEO e vínculo (licenciada x independente);
 * - curador/admin: classificação indicativa, justificativa, área infantil e destaque na home.
 * Campos sem permissão são descartados em validated(), mesmo se forem enviados.
 */
class WorkRequest extends FormRequest
{
    /** Limite de megapixels da capa (o servidor processa a imagem em memória). */
    public const MAX_MEGAPIXELS = 40;

    public function authorize(): bool
    {
        $work = $this->route('work');

        return $work instanceof Work
            ? $this->user()->can('update', $work)
            : $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $work = $this->route('work');

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'alternative_title' => ['nullable', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(WorkStatus::class)],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'is_adult' => ['boolean'],
            'style_id' => ['nullable', 'integer', 'exists:styles,id'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'genres' => ['array'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'creators' => ['array', 'max:20'],
            'creators.*.id' => ['required', 'integer', 'exists:creators,id'],
            'creators.*.role' => ['required', Rule::in(array_keys(Creator::ROLES))],
            'links' => ['array', 'max:10'],
            'links.*.label' => ['required', 'string', 'max:60'],
            'links.*.url' => ['required', 'url:http,https', 'max:2048'],
        ];

        if ($user->isStaff()) {
            $rules['slug'] = [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('works', 'slug')->ignore($work instanceof Work ? $work->id : null),
            ];
            $rules['seo_title'] = ['nullable', 'string', 'max:255'];
            $rules['seo_description'] = ['nullable', 'string', 'max:320'];
            // Obra publicada sempre mostra o vínculo: não pode voltar a ficar em branco.
            $rules['licensing'] = [$work instanceof Work && $work->isPublished() ? 'required' : 'nullable', Rule::enum(WorkLicensing::class)];
        }

        if ($user->isReviewer()) {
            // Obra já publicada não pode ficar sem classificação/justificativa.
            $published = $work instanceof Work && $work->isPublished();
            $rules = Curation::classificationRules($published, $this->input('age_rating')) + $rules;
            $rules['is_featured'] = ['boolean'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'alternative_title' => 'título alternativo',
            'synopsis' => 'sinopse',
            'release_year' => 'ano de lançamento',
            'cover' => 'capa',
            'slug' => 'endereço',
            'age_rating' => 'classificação indicativa',
            'age_rating_reason' => 'justificativa da classificação',
            'style_id' => 'estilo',
            'licensing' => 'vínculo',
            'creators.*.id' => 'produtor',
            'creators.*.role' => 'função',
            'links.*.label' => 'nome do link',
            'links.*.url' => 'endereço do link',
        ];
    }

    public function messages(): array
    {
        return Curation::CLASSIFICATION_MESSAGES;
    }

    /**
     * Créditos validados (produtor + função), sem repetição.
     *
     * @return list<array{id: int, role: string}>
     */
    public function credits(): array
    {
        $credits = [];
        foreach ((array) $this->validated('creators', []) as $credit) {
            if (is_array($credit)) {
                $credits[$credit['id'].'-'.$credit['role']] = ['id' => (int) $credit['id'], 'role' => (string) $credit['role']];
            }
        }

        return array_values($credits);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $file = $this->file('cover');
            if ($file && ($size = @getimagesize($file->getRealPath()))) {
                if (self::MAX_MEGAPIXELS * 1_000_000 < $size[0] * $size[1]) {
                    $v->errors()->add('cover', sprintf(
                        'A capa tem %s × %s pixels. Envie uma versão com até %d megapixels (ex.: 4000 × 6000).',
                        number_format($size[0], 0, ',', '.'),
                        number_format($size[1], 0, ',', '.'),
                        self::MAX_MEGAPIXELS,
                    ));
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_adult' => $this->boolean('is_adult'),
            'is_featured' => $this->boolean('is_featured'),
            'is_kids' => $this->boolean('is_kids'),
            'genres' => array_values(array_filter((array) $this->input('genres', []))),
            'tags' => array_values(array_filter((array) $this->input('tags', []))),
            'creators' => array_values((array) $this->input('creators', [])),
            'links' => array_values(array_filter((array) $this->input('links', []), fn ($l) => filled($l['url'] ?? null) || filled($l['label'] ?? null))),
        ]);
    }
}
