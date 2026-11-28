<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Style;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gêneros, tags e estilos (equipe). Mesma tela para os três.
 */
class TaxonomyController extends Controller
{
    private const MODELS = ['generos' => Genre::class, 'tags' => Tag::class, 'estilos' => Style::class];

    public function index(): Response
    {
        $list = fn (string $model) => $model::withCount('works')->orderBy('name')->get()
            ->map(fn (Genre|Tag|Style $m) => ['id' => $m->id, 'name' => $m->name, 'slug' => $m->slug, 'works' => $m->works_count]);

        return Inertia::render('admin/taxonomies/Index', [
            'genres' => $list(Genre::class),
            'tags' => $list(Tag::class),
            'styles' => $list(Style::class),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $model = $this->model($type);
        $name = $this->validName($request, $model);

        $item = new $model(['name' => $name, 'slug' => $this->uniqueSlug($model, $name)]);
        $item->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$name}\" adicionado."]);

        return back();
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $model = $this->model($type);
        $item = $model::findOrFail($id);
        // Só o nome muda: o endereço (slug) fica, para não quebrar links de filtro já compartilhados.
        $item->update(['name' => $this->validName($request, $model, $id)]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nome atualizado.']);

        return back();
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $item = $this->model($type)::findOrFail($id);
        // Estilo é uma coluna da obra (um por obra); gênero e tag são listas.
        $item instanceof Style
            ? $item->works()->withTrashed()->update(['style_id' => null])
            : $item->works()->detach();
        $item->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$item->name}\" removido das obras e apagado."]);

        return back();
    }

    /**
     * @return class-string<Genre|Tag|Style>
     */
    private function model(string $type): string
    {
        abort_unless(isset(self::MODELS[$type]), 404);

        return self::MODELS[$type];
    }

    /**
     * @param  class-string<Genre|Tag|Style>  $model
     */
    private function validName(Request $request, string $model, ?int $ignore = null): string
    {
        $table = (new $model)->getTable();

        return trim($request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique($table, 'name')->ignore($ignore)],
        ], [], ['name' => 'nome'])['name']);
    }

    private function uniqueSlug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
