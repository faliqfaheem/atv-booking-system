<?php

namespace App\Http\Controllers;

use App\Models\Package;

class HomeController extends Controller
{
    public function index()
    {
        $packages = Package::active()->orderBy('price')->get();

        return view('home', compact('packages'));
    }
}
