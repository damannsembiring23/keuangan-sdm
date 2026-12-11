<?php

namespace App\Support;

class PublicNav
{
    public static function items(): array
    {
        return [
            ['label' => 'Lowongan kerja', 'href' => route('public.jobs'), 'active' => request()->routeIs('public.jobs', 'public.job', 'public.apply')],
            ['label' => 'Biaya kuliah', 'href' => route('public.home').'#biaya', 'active' => false],
            ['label' => 'Pengumuman', 'href' => route('public.announcements'), 'active' => request()->routeIs('public.announcements', 'public.announcement')],
        ];
    }

    public static function sitemap(): array
    {
        return array_merge([route('public.jobs')], \App\Models\JobOpening::visible()->pluck('slug')->map(fn ($s) => route('public.job', $s))->all());
    }

    public static function cta(): array
    {
        return [['Lihat lowongan', route('public.jobs')], ['Masuk', route('login')]];
    }
}
