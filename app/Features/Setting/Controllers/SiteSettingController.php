<?php

namespace App\Features\Setting\Controllers;

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Requests\UpdateSiteSettingsRequest;
use App\Features\Setting\Resources\SiteSettingResource;
use App\Features\Setting\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SiteSettingController
{
    public function __construct(
        private readonly SiteSettingService $siteSettingService
    ) {}

    /**
     * Index
     *
     * List public site settings, optionally filtered by group.
     *
     * @param  Request  $request
     * @return AnonymousResourceCollection
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'group' => ['sometimes', Rule::enum(SettingGroup::class)],
        ]);

        $group = isset($validated['group'])
            ? SettingGroup::from($validated['group'])
            : null;

        $settings = $this->siteSettingService->getPublic($group);

        return SiteSettingResource::collection($settings);
    }

    /**
     * Show
     *
     * Get a single public site setting by key.
     *
     * @param  string  $key
     * @return SiteSettingResource
     */
    public function show(string $key): SiteSettingResource
    {
        $setting = $this->siteSettingService->getPublicByKey($key);

        abort_if($setting === null, 404, 'Site setting not found.');

        return new SiteSettingResource($setting);
    }

    /**
     * Update
     *
     * Create or update site settings.
     *
     * @param  UpdateSiteSettingsRequest  $request
     * @return JsonResponse
     */
    public function update(UpdateSiteSettingsRequest $request): JsonResponse
    {
        $updated = $this->siteSettingService->upsertMany(
            $request->validated('settings')
        );

        return response()->json([
            'message' => 'Site settings updated successfully.',
            'settings' => SiteSettingResource::collection($updated),
        ]);
    }
}
