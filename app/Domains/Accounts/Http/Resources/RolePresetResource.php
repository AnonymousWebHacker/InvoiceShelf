<?php

namespace App\Domains\Accounts\Http\Resources;

use App\Domains\Accounts\Contracts\AbilityCatalog;
use App\Domains\Accounts\Models\RolePreset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A role preset for the super administrator's editor.
 *
 * @mixin RolePreset
 */
class RolePresetResource extends JsonResource
{
    /**
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        /** @var RolePreset $preset */
        $preset = $this->resource;

        return [
            'id' => $preset->id,
            'key' => $preset->key,
            'title' => $preset->title,
            'is_owner' => $preset->isOwner(),
            'role_name' => $preset->roleName(),
            'settings_menu' => $preset->settingsMenu(),
            'abilities' => $preset->isOwner() && $preset->abilities === null
                ? array_column(app(AbilityCatalog::class)->all(), 'ability')
                : ($preset->abilities ?? []),
        ];
    }
}
