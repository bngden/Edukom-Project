<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Admin\AdminMenu;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman kerangka untuk menu Admin yang modulnya belum dibangun: menampilkan judul kebutuhan SRS
 * dan modul yang ditunggu, tanpa data tiruan. Diganti controller sendiri saat modulnya dikerjakan.
 */
class PlaceholderController extends Controller
{
    public function __invoke(string $slug): View
    {
        $item = AdminMenu::items()[$slug] ?? abort(404);

        return view('admin.placeholder', ['item' => $item]);
    }
}
