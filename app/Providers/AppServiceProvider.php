<?php

namespace App\Providers;

use App\View\Composers\NavigasiComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // View composer: setiap kali view 'layouts.app' dirender, Laravel
        // memanggil NavigasiComposer lebih dulu dan menitipkan hasilnya ke
        // view itu. Karena sidebar & topbar di-@include dari layout ini,
        // keduanya ikut menerima data tersebut — jadi badge menu dan isi
        // lonceng tersedia di semua halaman tanpa mengubah satu controller pun.
        View::composer('layouts.app', NavigasiComposer::class);
    }
}
