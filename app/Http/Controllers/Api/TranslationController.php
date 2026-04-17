<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\TranslationIndexRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class TranslationController extends Controller
{
    public function index(TranslationIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $translations = Translation::query()
            ->with(['tags', 'texts.locale'])
            ->when(
                filled($filters['key'] ?? null),
                fn (Builder $query) => $query->where('key', 'like', '%'.$filters['key'].'%')
            )
            ->when(
                filled($filters['tags'] ?? []),
                function (Builder $query) use ($filters): void {
                    $tags = $filters['tags'];

                    $query->whereHas('tags', function (Builder $builder) use ($tags): void {
                        $builder->whereIn('name', $tags);
                    }, '=', count($tags));
                }
            )
            ->when(
                filled($filters['content'] ?? null),
                function (Builder $query) use ($filters): void {
                    $query->whereHas('texts', function (Builder $builder) use ($filters): void {
                        $builder->where('content', 'like', '%'.$filters['content'].'%');

                        if (filled($filters['locale'] ?? null)) {
                            $builder->whereHas('locale', function (Builder $localeQuery) use ($filters): void {
                                $localeQuery->where('code', $filters['locale']);
                            });
                        }
                    });
                }
            )
            ->latest()
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return TranslationResource::collection($translations);
    }

    public function store(StoreTranslationRequest $request): TranslationResource
    {
        $translation = Translation::query()->create([
            'key' => $request->validated('key'),
        ]);

        $this->syncRelations($translation, $request->validated('translations'), $request->validated('tags', []));

        return new TranslationResource($translation->load(['tags', 'texts.locale']));
    }

    public function show(Translation $translation): TranslationResource
    {
        return new TranslationResource($translation->load(['tags', 'texts.locale']));
    }

    public function update(UpdateTranslationRequest $request, Translation $translation): TranslationResource
    {
        $translation->fill($request->safe()->only('key'))->save();

        $this->syncRelations(
            $translation,
            $request->validated('translations', []),
            $request->validated('tags', [])
        );

        return new TranslationResource($translation->load(['tags', 'texts.locale']));
    }

    public function export(TranslationIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $localeCode = $filters['locale'] ?? null;

        abort_if($localeCode === null, JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'The locale field is required for export.');

        $translations = Translation::query()
            ->select('translations.id', 'translations.key')
            ->with([
                'texts' => function ($query) use ($localeCode): void {
                    $query->select('id', 'translation_id', 'locale_id', 'content')
                        ->whereHas('locale', fn (Builder $builder) => $builder->where('code', $localeCode));
                },
            ])
            ->when(
                filled($filters['tags'] ?? []),
                fn (Builder $query) => $query->whereHas('tags', fn (Builder $builder) => $builder->whereIn('name', $filters['tags']))
            )
            ->orderBy('key')
            ->get();

        return response()->json(
            $translations
                ->mapWithKeys(function (Translation $translation): array {
                    $content = $translation->texts->first()?->content;

                    return $content === null ? [] : [$translation->key => $content];
                })
                ->all()
        );
    }

    /**
     * @param  array<string, string>  $translations
     * @param  array<int, string>  $tags
     */
    private function syncRelations(Translation $translation, array $translations, array $tags): void
    {
        $localeMap = Collection::make($translations)
            ->keys()
            ->mapWithKeys(function (string $code): array {
                $locale = Locale::query()->firstOrCreate(
                    ['code' => $code],
                    ['name' => strtoupper($code)]
                );

                return [$code => $locale->id];
            });

        foreach ($translations as $localeCode => $content) {
            $translation->texts()->updateOrCreate(
                ['locale_id' => $localeMap[$localeCode]],
                ['content' => $content]
            );
        }

        $tagIds = Collection::make($tags)
            ->map(fn (string $name) => Tag::query()->firstOrCreate(['name' => $name])->id)
            ->all();

        $translation->tags()->sync($tagIds);
    }
}
