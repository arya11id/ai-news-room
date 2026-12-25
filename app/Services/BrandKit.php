<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class BrandKit
{
    public const CHANNELS = [
        'instagram' => 'Instagram', 'threads' => 'Threads', 'facebook_page' => 'Facebook Pages', 'tiktok' => 'TikTok',
    ];

    public static function defaults(): array
    {
        return ['palette' => [], 'rules' => '', 'blocked' => '', 'cta' => array_fill_keys(array_keys(self::CHANNELS), '')];
    }

    public static function rules(): array
    {
        $keys = implode(',', array_keys(self::CHANNELS));
        return [
            'kit' => 'sometimes|array:palette,rules,blocked,cta|required_array_keys:palette,rules,blocked,cta',
            'kit.palette' => 'sometimes|array|list|max:6',
            'kit.palette.*' => ['required', 'string', 'distinct:ignore_case', 'regex:/^#[a-fA-F0-9]{6}$/D'],
            'kit.rules' => 'nullable|string|max:2000',
            'kit.blocked' => 'nullable|string|max:3000',
            'kit.cta' => 'required_with:kit|array:'.$keys.'|required_array_keys:'.$keys,
            'kit.cta.*' => ['nullable','string','max:240','not_regex:/[\p{Cf}\x00]/u'],
        ];
    }

    public static function normalize(array $kit): array
    {
        $words = [];
        foreach (preg_split('/\R/u', $kit['blocked'] ?? '') as $line) {
            $term = trim(preg_replace('/\s+/u', ' ', $line));
            if ($term === '') {
                continue;
            }
            if (mb_strlen($term) > 80) {
                throw ValidationException::withMessages(['kit.blocked' => 'Batasi setiap frasa hingga 80 karakter.']);
            }
            $words[mb_strtolower($term)] ??= $term;
        }
        if (count($words) > 100) {
            throw ValidationException::withMessages(['kit.blocked' => 'Gunakan maksimal 100 kata atau frasa.']);
        }
        $cta = $errors = [];
        foreach (self::CHANNELS as $key => $label) {
            $cta[$key] = trim($kit['cta'][$key] ?? '');
            $text = preg_replace('/\s+/u', ' ', $cta[$key]);
            foreach ($words as $term) {
                if (preg_match('~(?<![\pL\pM\pN_])'.preg_quote($term, '~').'(?![\pL\pM\pN_])~iu', $text)) {
                    $errors['kit.cta.'.$key] = "Ganti frasa terlarang “{$term}” pada ajakan {$label}.";
                    break;
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        return [
            'palette' => array_map('strtoupper', $kit['palette'] ?? []), 'rules' => trim($kit['rules'] ?? ''),
            'blocked' => implode("\n", $words), 'cta' => $cta,
        ];
    }
}
