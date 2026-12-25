<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('products/list/list');
    }

    public function info ()
    {
        return Inertia::render('products/item/item');
    }
}
