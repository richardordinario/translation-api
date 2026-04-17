<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocaleRequest;
use App\Http\Requests\UpdateLocaleRequest;
use App\Http\Resources\LocaleResource;
use App\Models\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocaleController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return LocaleResource::collection(Locale::query()->orderBy('code')->paginate(25));
    }

    public function store(StoreLocaleRequest $request): JsonResponse
    {
        $locale = Locale::query()->create($request->validated());

        return (new LocaleResource($locale))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Locale $locale): LocaleResource
    {
        return new LocaleResource($locale);
    }

    public function update(UpdateLocaleRequest $request, Locale $locale): LocaleResource
    {
        $locale->fill($request->validated())->save();

        return new LocaleResource($locale);
    }

    public function destroy(Locale $locale): JsonResponse
    {
        abort_if(
            $locale->texts()->exists(),
            JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
            'Cannot delete a locale that is used by translations.'
        );

        $locale->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
