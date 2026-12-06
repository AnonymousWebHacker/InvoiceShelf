<?php

namespace App\Platform\Operations\Http\Requests;

use App\Platform\Operations\Models\Setting;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Payload for a bulk write to the settings store.
 */
class SettingRequest extends FormRequest
{
    /**
     * Access is decided by the `manage settings` ability in the controller,
     * so the request itself lets everything through.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A map of options to write, every one of them a shell setting. Anything
     * else in the store has an endpoint of its own, or is not for writing.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'settings' => [
                'bail',
                'required_without_all:service_logo,logo_light,logo_dark,logo_sidebar',
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $refused = array_diff(array_keys($value), Setting::SHELL_SETTINGS);

                    if ($refused !== []) {
                        $fail('These settings cannot be changed here: '.implode(', ', $refused).'.');
                    }
                },
            ],
            'settings.admin_page_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'settings.admin_portal_logo' => ['sometimes', 'nullable', 'string', 'max:255'],
            'settings.login_page_logo' => ['sometimes', 'nullable', 'string', 'max:255'],
            'settings.service_logo_light' => ['sometimes', 'nullable', Rule::in([null])],
            'logo_light' => ['sometimes', 'file', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=2048,max_height=2048', 'max:1024'],
            'settings.service_logo_dark' => ['sometimes', 'nullable', Rule::in([null])],
            'logo_dark' => ['sometimes', 'file', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=2048,max_height=2048', 'max:1024'],
            'settings.service_logo_sidebar' => ['sometimes', 'nullable', Rule::in([null])],
            'logo_sidebar' => ['sometimes', 'file', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=2048,max_height=2048', 'max:1024'],
            'settings.install_icon_background' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'service_logo' => ['sometimes', 'file', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=2048,max_height=2048', 'max:1024'],
        ];
    }
}
